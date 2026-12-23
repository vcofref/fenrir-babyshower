<?php

namespace App\Services;

use DOMDocument;
use DOMXPath;
use GuzzleHttp\Handler\CurlHandler;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GiftLinkService
{
    public function preview(string $url): array
    {
        [$html, $finalUrl] = $this->download($url, 1024 * 1024, false);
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
            $meta[strtolower($node->getAttribute('property') ?: $node->getAttribute('name'))] = $node->getAttribute('content');
        }
        $product = null;
        foreach ($xpath->query('//script[@type="application/ld+json"]') as $node) {
            $product = $this->findProduct(json_decode($node->textContent, true, 32));
            if ($product) {
                break;
            }
        }
        $title = $this->text($product['name'] ?? $meta['og:title'] ?? '', 150);
        $description = $this->text($product['description'] ?? $meta['og:description'] ?? $meta['description'] ?? '', 2000);
        $image = $product['image'] ?? $meta['og:image:secure_url'] ?? $meta['og:image'] ?? null;
        if (is_array($image)) {
            $image = $image['url'] ?? $image['contentUrl'] ?? $image[0] ?? null;
        }
        if (is_array($image)) {
            $image = $image['url'] ?? $image['contentUrl'] ?? null;
        }
        $imageData = null;
        if (is_string($image) && $image !== '') {
            try {
                $imageUrl = (string) UriResolver::resolve(new Uri($finalUrl), new Uri($image));
                [$bytes] = $this->download($imageUrl, 5 * 1024 * 1024, true);
                $imageData = 'data:image/jpeg;base64,'.base64_encode(app(PrivateImageService::class)->sanitize($bytes));
            } catch (\Throwable) {
                // A missing image must not discard usable product text.
            }
        }

        return ['title' => $title, 'description' => $description, 'image_data' => $imageData,
            'message' => $imageData ? 'Encontramos una referencia. Revisa los datos antes de guardarla.' : 'Revisa los datos encontrados. Puedes completar lo que falte y subir una imagen.'];
    }

    private function text(mixed $value, int $limit): string
    {
        return is_string($value) ? mb_substr(trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? ''), 0, $limit) : '';
    }

    private function findProduct(mixed $data, int $depth = 0): ?array
    {
        if (! is_array($data) || $depth > 10) {
            return null;
        }
        if (in_array('Product', (array) ($data['@type'] ?? []), true)) {
            return $data;
        }
        foreach ($data as $item) {
            if (is_array($item) && ($product = $this->findProduct($item, $depth + 1))) {
                return $product;
            }
        }

        return null;
    }

    protected function addresses(string $host): array
    {
        $records = dns_get_record($host, DNS_A | DNS_AAAA);

        return array_values(array_filter(array_map(fn ($record) => $record['ip'] ?? $record['ipv6'] ?? null, $records ?: [])));
    }

    private function download(string $url, int $limit, bool $image): array
    {
        for ($redirects = 0; $redirects <= 2; $redirects++) {
            $parts = parse_url($url);
            $host = strtolower($parts['host'] ?? '');
            if (($parts['scheme'] ?? '') !== 'https' || ($parts['port'] ?? 443) !== 443 || isset($parts['user']) || isset($parts['pass'])
                || ! preg_match('/\A[a-z0-9](?:[a-z0-9.-]*[a-z0-9])?\z/', $host) || ! str_contains($host, '.') || filter_var($host, FILTER_VALIDATE_IP)) {
                throw new RuntimeException('Unsupported URL');
            }
            $addresses = $this->addresses($host);
            if (! $addresses) {
                throw new RuntimeException('Unresolvable host');
            }
            foreach ($addresses as $address) {
                if (! filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)
                    || str_starts_with(strtolower($address), '::ffff:')) {
                    throw new RuntimeException('Non-public address');
                }
            }
            $ipv4 = array_values(array_filter($addresses, fn ($address) => filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)));
            if (! $ipv4) {
                throw new RuntimeException('No supported public address');
            }
            // Pin the validated address; never use environment proxies or unchecked redirects.
            $response = Http::setHandler(new CurlHandler)->connectTimeout(3)->timeout(7)->withHeaders(['Accept' => $image ? 'image/jpeg,image/png,image/webp' : 'text/html,application/xhtml+xml',
                'Accept-Encoding' => 'identity', 'User-Agent' => 'FenrirBabyShower/1.0 ProductPreview'])->withOptions([
                    'allow_redirects' => false, 'proxy' => '', 'decode_content' => false,
                    'progress' => function ($total, $downloaded) use ($limit) {
                        if ($total > $limit || $downloaded > $limit) {
                            throw new RuntimeException('Oversized content');
                        }
                    },
                    'curl' => [CURLOPT_RESOLVE => [$host.':443:'.$ipv4[0]], CURLOPT_PROXY => ''],
                ])->get($url);
            try {
                if (in_array($response->status(), [301, 302, 303, 307, 308], true)) {
                    $url = (string) UriResolver::resolve(new Uri($url), new Uri($response->header('Location')));

                    continue;
                }
                $mime = strtolower(explode(';', $response->header('Content-Type'))[0]);
                $allowed = $image ? ['image/jpeg', 'image/png', 'image/webp'] : ['text/html', 'application/xhtml+xml'];
                if (! $response->successful() || ! in_array($mime, $allowed, true) || (int) $response->header('Content-Length') > $limit) {
                    throw new RuntimeException('Unavailable content');
                }
                $body = $response->toPsrResponse()->getBody();
                $bytes = '';
                while (! $body->eof() && strlen($bytes) <= $limit) {
                    $bytes .= $body->read(min(65536, $limit + 1 - strlen($bytes)));
                }
                if (strlen($bytes) > $limit) {
                    throw new RuntimeException('Oversized content');
                }

                return [$bytes, $url];
            } finally {
                $response->close();
            }
        }
        throw new RuntimeException('Too many redirects');
    }
}
