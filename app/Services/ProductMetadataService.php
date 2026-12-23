<?php

namespace App\Services;

use DOMDocument;
use DOMXPath;

class ProductMetadataService
{
    public function extract(string $html, string $url): array
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        try {
            $document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
        $xpath = new DOMXPath($document);
        $meta = [];
        foreach ($xpath->query('//meta[@content]') as $node) {
            $key = strtolower($node->getAttribute('property') ?: $node->getAttribute('name'));
            if (trim($node->getAttribute('content')) !== '') {
                $meta[$key][] = $node->getAttribute('content');
            }
        }
        $products = [];
        $visited = 0;
        $walk = function ($data, $depth = 0) use (&$walk, &$products, &$visited) {
            if (! is_array($data) || $depth > 10 || ++$visited > 1000) {
                return;
            }
            foreach ((array) ($data['@type'] ?? []) as $type) {
                if (is_string($type) && in_array(basename(rtrim($type, '/')), ['Product', 'ProductGroup'], true)) {
                    $products[] = $data;
                    break;
                }
            }
            if (isset($data['mainEntity'])) {
                $walk($data['mainEntity'], $depth + 1);
            }
            foreach ($data as $key => $item) {
                if ($key !== 'mainEntity' && is_array($item)) {
                    $walk($item, $depth + 1);
                }
            }
        };
        foreach ($xpath->query('//script[@type="application/ld+json"]') as $node) {
            $walk(json_decode(trim($node->textContent), true, 32));
        }
        $path = parse_url($url, PHP_URL_PATH);
        usort($products, fn ($a, $b) => $this->score($b, $path) <=> $this->score($a, $path));
        $product = $products[0] ?? [];
        $read = function (string $query) use ($xpath): string {
            $node = $xpath->query($query)->item(0);

            return $node ? ($node->attributes?->getNamedItem('content')?->nodeValue ?: $node->textContent) : '';
        };
        $pageTitle = $read('//title');
        $headline = $read('//main//h1') ?: $read('//h1');
        $blocked = ! $products && empty($meta['og:title']) && preg_match('/just a moment|access denied|attention required|captcha|verifica.{0,30}(humano|persona)|robot|security check/i', $pageTitle.' '.$headline);
        if ($blocked) {
            return ['title' => '', 'description' => '', 'images' => [], 'blocked' => true];
        }
        $genericTitle = preg_match('/^\s*(mercado\s*libre|falabella|inicio|home|error)\s*$/i', $pageTitle);
        $interactive = ! $products && empty($meta['og:title']) && $headline === '' && $xpath->query('//script')->length > 0;
        $title = $this->first([$product['name'] ?? '', $read('//*[@itemscope and contains(@itemtype,"/Product")]//*[@itemprop="name"]'), $meta['og:title'][0] ?? '', $meta['twitter:title'][0] ?? '', $headline, $genericTitle ? '' : $pageTitle], 150);
        $description = $this->first([$product['description'] ?? '', $read('//*[@itemscope and contains(@itemtype,"/Product")]//*[@itemprop="description"]'), $meta['og:description'][0] ?? '', $meta['twitter:description'][0] ?? '', $meta['description'][0] ?? '',
            $read('//*[@id="product-description" or @id="productDescription" or contains(concat(" ",normalize-space(@class)," ")," product__description ")]')], 2000);
        $images = $this->images($product['image'] ?? []);
        $images = array_merge($images, $meta['og:image:secure_url'] ?? [], $meta['og:image'] ?? [], $meta['twitter:image'] ?? [], $meta['twitter:image:src'] ?? []);
        foreach ($xpath->query('//*[@itemscope and contains(@itemtype,"/Product")]//*[@itemprop="image"] | //main//img[contains(@class,"product") or contains(@class,"gallery")]') as $node) {
            $image = $node->getAttribute('content') ?: $node->getAttribute('data-src') ?: $node->getAttribute('src');
            if ($image) {
                $images[] = $image;
            }
            if (count($images) > 10) {
                break;
            }
        }

        return ['title' => $title, 'description' => $description, 'images' => array_values(array_unique($images)), 'blocked' => false, 'interactive' => $interactive];
    }

    private function score(array $product, ?string $path): int
    {
        $url = $product['url'] ?? $product['@id'] ?? '';

        return is_string($url) && $path && str_contains($url, $path) ? 10 : 0;
    }

    public function first(array $values, int $limit): string
    {
        foreach ($values as $value) {
            if (is_array($value)) {
                $value = $value['@value'] ?? '';
            }
            if (! is_string($value)) {
                continue;
            }
            $value = preg_replace('/<\/?(?:p|div|br|li|h[1-6])\b[^>]*>/i', ' ', $value);
            $value = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
            if ($value !== '') {
                return mb_substr($value, 0, $limit);
            }
        }

        return '';
    }

    public function images(mixed $value, int $depth = 0): array
    {
        if ($depth > 5) {
            return [];
        }
        if (is_string($value)) {
            return trim($value) !== '' ? [$value] : [];
        }
        if (! is_array($value)) {
            return [];
        }
        foreach (['url', 'contentUrl', 'src'] as $key) {
            if (isset($value[$key])) {
                return $this->images($value[$key], $depth + 1);
            }
        }
        if (! array_is_list($value)) {
            return [];
        }
        $images = [];
        foreach (array_slice($value, 0, 10) as $item) {
            $images = array_merge($images, $this->images($item, $depth + 1));
        }

        return $images;
    }
}
