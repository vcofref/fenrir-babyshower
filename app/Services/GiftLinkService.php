<?php

namespace App\Services;

use App\Exceptions\GiftImportException;
use GuzzleHttp\Handler\CurlHandler;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class GiftLinkService
{
    private float $deadline;

    public function preview(string $url): array
    {
        $uri = new Uri($url);
        parse_str($uri->getQuery(), $query);
        foreach (array_keys($query) as $key) {
            if (preg_match('/^(utm_|matt_|cq_)/i', $key) || in_array(strtolower($key), ['gclid', 'fbclid'], true)) {
                unset($query[$key]);
            }
        }
        $url = (string) $uri->withFragment('')->withQuery(http_build_query($query, '', '&', PHP_QUERY_RFC3986));
        $cacheKey = 'gift-import:result:'.hash('sha256', $url);
        if ($cached = Cache::get($cacheKey)) {
            return $cached;
        }
        $this->deadline = microtime(true) + 25;
        [$html, $finalUrl] = $this->download($url, 3 * 1024 * 1024, false);
        $parser = app(ProductMetadataService::class);
        $data = $parser->extract($html, $finalUrl);
        if ($data['blocked']) {
            throw new GiftImportException('challenge');
        }
        $source = 'html';
        $optionalFailure = null;
        $path = parse_url($finalUrl, PHP_URL_PATH);
        // The documented public product endpoint is used only after a successful
        // Shopify page response, never as a retry around an access denial.
        if (preg_match('/Shopify\.(?:shop|theme|routes)|cdn\.shopify\.com/i', $html)
            && preg_match('~^((?:/[a-z]{2}(?:-[a-z]{2})?)?)(?:/collections/[^/]+)?/products/([a-z0-9_-]+)/?$~i', $path, $matches)) {
            $parts = parse_url($finalUrl);
            parse_str($parts['query'] ?? '', $query);
            if (! $data['title'] || ! $data['description'] || ! $data['images'] || isset($query['variant'])) {
                try {
                    $apiUrl = 'https://'.$parts['host'].$matches[1].'/products/'.$matches[2].'.js';
                    [$json] = $this->download($apiUrl, 1024 * 1024, false, true);
                    $product = json_decode($json, true, 32);
                    if (is_array($product) && is_string($product['title'] ?? null)) {
                        $data['title'] = $parser->first([$product['title'], $data['title']], 150);
                        $data['description'] = $parser->first([$product['description'] ?? '', $product['body_html'] ?? '', $data['description']], 2000);
                        $images = [];
                        foreach (is_array($product['variants'] ?? null) ? $product['variants'] : [] as $variant) {
                            if (is_array($variant) && is_scalar($query['variant'] ?? null) && is_scalar($variant['id'] ?? null) && (string) $variant['id'] === (string) $query['variant']) {
                                $images = $parser->images($variant['featured_image'] ?? []);
                                if (is_string($variant['title'] ?? null) && $variant['title'] !== 'Default Title') {
                                    $data['title'] = $parser->first([$data['title'].' - '.$variant['title']], 150);
                                }
                                break;
                            }
                        }
                        $data['images'] = array_merge($images, $parser->images($product['featured_image'] ?? []), $parser->images($product['images'] ?? []), $data['images']);
                        $source = 'shopify';
                    }
                } catch (GiftImportException $exception) {
                    if (in_array($exception->reason, ['blocked', 'rate_limited'], true)) {
                        $optionalFailure = $exception->reason;
                    }
                } catch (\Throwable) {
                    // Keep the usable HTML metadata if the optional API fails.
                }
            }
        }
        $imageData = null;
        foreach ($optionalFailure ? [] : array_slice(array_unique($data['images']), 0, 3) as $image) {
            try {
                $imageUrl = (string) UriResolver::resolve(new Uri($finalUrl), new Uri($image));
                [$bytes] = $this->download($imageUrl, 5 * 1024 * 1024, true);
                $imageData = 'data:image/jpeg;base64,'.base64_encode(app(PrivateImageService::class)->sanitize($bytes));
                break;
            } catch (GiftImportException $exception) {
                if (in_array($exception->reason, ['blocked', 'rate_limited', 'timeout'], true)) {
                    break;
                }
            } catch (\Throwable) {
                // Try another published image, retaining all recovered text.
            }
        }
        $reason = ! $data['title'] && ! $data['description'] && ! $imageData
            ? (! empty($data['interactive']) ? 'interactive_page' : 'no_metadata')
            : ($data['title'] && $data['description'] && $imageData ? 'complete' : 'partial');
        $result = ['title' => $data['title'], 'description' => $data['description'], 'image_data' => $imageData,
            'source' => $source, 'reason' => $reason, 'message' => GiftImportException::explanation($reason)];
        if ($optionalFailure) {
            $result['message'] .= ' '.GiftImportException::explanation($optionalFailure);
        }
        if (in_array($reason, ['complete', 'partial'], true)) {
            Cache::put($cacheKey, $result, 600);
        }

        return $result;
    }

    protected function addresses(string $host): array
    {
        $records = dns_get_record($host, DNS_A | DNS_AAAA);

        return array_values(array_filter(array_map(fn ($record) => $record['ip'] ?? $record['ipv6'] ?? null, $records ?: [])));
    }

    private function download(string $url, int $limit, bool $image, bool $json = false): array
    {
        for ($redirects = 0; $redirects <= 2; $redirects++) {
            $parts = parse_url($url);
            $host = strtolower($parts['host'] ?? '');
            if (($parts['scheme'] ?? '') !== 'https' || ($parts['port'] ?? 443) !== 443 || isset($parts['user']) || isset($parts['pass'])
                || ! preg_match('/\A[a-z0-9](?:[a-z0-9.-]*[a-z0-9])?\z/', $host) || ! str_contains($host, '.') || filter_var($host, FILTER_VALIDATE_IP)) {
                throw new GiftImportException('unsafe_url');
            }
            $cooldownKey = 'gift-import:cooldown:'.hash('sha256', $host);
            if ($reason = Cache::get($cooldownKey)) {
                throw new GiftImportException($reason);
            }
            $remaining = $this->deadline - microtime(true);
            if ($remaining <= 0) {
                throw new GiftImportException('timeout');
            }
            $addresses = $this->addresses($host);
            if (! $addresses) {
                throw new GiftImportException('network');
            }
            foreach ($addresses as $address) {
                if (! filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)
                    || str_starts_with(strtolower($address), '::ffff:')) {
                    throw new GiftImportException('unsafe_url');
                }
            }
            $ipv4 = array_values(array_filter($addresses, fn ($address) => filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)));
            if (! $ipv4) {
                throw new GiftImportException('network');
            }
            // Pin the validated address; never use environment proxies or unchecked redirects.
            try {
                $response = Http::setHandler(new CurlHandler)->connectTimeout(3)->timeout(min(7, $remaining))->withHeaders(['Accept' => $image ? 'image/jpeg,image/png,image/webp' : ($json ? 'application/json' : 'text/html,application/xhtml+xml'),
                    'Accept-Encoding' => 'identity', 'User-Agent' => 'FenrirBabyShower/1.0 ProductPreview'])->withOptions([
                        'allow_redirects' => false, 'proxy' => '', 'decode_content' => false,
                        'progress' => function ($total, $downloaded) use ($limit) {
                            if ($total > $limit || $downloaded > $limit) {
                                throw new GiftImportException('too_large');
                            }
                        },
                        'curl' => [CURLOPT_RESOLVE => [$host.':443:'.$ipv4[0]], CURLOPT_PROXY => ''],
                    ])->get($url);
            } catch (ConnectionException) {
                throw new GiftImportException('network');
            }
            try {
                if (in_array($response->status(), [403, 429], true)) {
                    $reason = $response->status() === 429 ? 'rate_limited' : 'blocked';
                    $retry = $response->header('Retry-After');
                    $seconds = ctype_digit($retry) ? (int) $retry : max(0, (strtotime($retry) ?: 0) - time());
                    Cache::put($cooldownKey, $reason, min(86400, max(60, $seconds)));
                    throw new GiftImportException($reason);
                }
                if (in_array($response->status(), [301, 302, 303, 307, 308], true)) {
                    $url = (string) UriResolver::resolve(new Uri($url), new Uri($response->header('Location')));

                    continue;
                }
                $mime = strtolower(explode(';', $response->header('Content-Type'))[0]);
                $allowed = $image ? ['image/jpeg', 'image/png', 'image/webp'] : ($json ? ['application/json', 'text/javascript', 'application/javascript', 'application/x-javascript'] : ['text/html', 'application/xhtml+xml']);
                if (! $response->successful() || ! in_array($mime, $allowed, true) || (int) $response->header('Content-Length') > $limit) {
                    throw new GiftImportException('unavailable');
                }
                $body = $response->toPsrResponse()->getBody();
                $bytes = '';
                while (! $body->eof() && strlen($bytes) <= $limit) {
                    $bytes .= $body->read(min(65536, $limit + 1 - strlen($bytes)));
                }
                if (strlen($bytes) > $limit) {
                    throw new GiftImportException('too_large');
                }

                $encoding = strtolower(trim($response->header('Content-Encoding')));
                if ($encoding !== '' && $encoding !== 'identity') {
                    $bytes = match ($encoding) {
                        'gzip' => @gzdecode($bytes, $limit + 1),
                        'deflate' => @gzuncompress($bytes, $limit + 1),
                        default => false,
                    };
                    if (! is_string($bytes) || strlen($bytes) > $limit) {
                        throw new GiftImportException('unsupported_encoding');
                    }
                }
                if (! $image && preg_match('/charset=[\"\']?([a-z0-9_-]+)/i', $response->header('Content-Type'), $charset) && strtoupper($charset[1]) !== 'UTF-8') {
                    try {
                        $bytes = mb_convert_encoding($bytes, 'UTF-8', $charset[1]);
                    } catch (\ValueError) {
                        throw new GiftImportException('unsupported_encoding');
                    }
                }

                return [$bytes, $url];
            } finally {
                $response->close();
            }
        }
        throw new GiftImportException('redirects');
    }
}
