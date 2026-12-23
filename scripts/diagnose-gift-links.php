<?php

use App\Exceptions\GiftImportException;
use App\Services\GiftLinkService;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (config('project.environment') !== 'dev' || ! app()->environment('local')) {
    throw new RuntimeException('Product diagnostics require local dev.');
}
$urls = json_decode(stream_get_contents(STDIN), true, 8, JSON_THROW_ON_ERROR);
if (! is_array($urls) || count($urls) > 5) {
    throw new RuntimeException('Provide up to five URLs as a JSON array.');
}
foreach ($urls as $url) {
    if (! is_string($url) || strlen($url) > 2000) {
        continue;
    }
    $result = ['host' => parse_url($url, PHP_URL_HOST)];
    try {
        $data = app(GiftLinkService::class)->preview($url);
        $result += ['reason' => $data['reason'], 'source' => $data['source'], 'has_title' => $data['title'] !== '',
            'has_description' => $data['description'] !== '', 'has_image' => $data['image_data'] !== null];
    } catch (GiftImportException $exception) {
        $result['reason'] = $exception->reason;
    } catch (Throwable $exception) {
        $result['reason'] = get_debug_type($exception);
    }
    echo json_encode($result, JSON_UNESCAPED_SLASHES).PHP_EOL;
}
