<?php

// Run only inside the local Docker sandbox; never sends mail to a real provider.
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (config('mail.mailers.smtp.host') !== 'mailpit' || ! app()->environment(['local', 'qa'])) {
    throw new RuntimeException('Smoke check requires local/qa with Mailpit.');
}

$marker = 'infrastructure-probe-'.bin2hex(random_bytes(8));
dispatch(function () use ($marker) {
    Cache::put($marker, 'processed', 60);
})->onConnection('redis');

$processed = false;
for ($attempt = 0; $attempt < 30; $attempt++) {
    if (Cache::get($marker) === 'processed') {
        $processed = true;
        break;
    }
    usleep(500000);
}
Cache::forget($marker);
if (! $processed) {
    throw new RuntimeException('Worker did not process the queued probe within 15 seconds.');
}
echo "Redis queue / worker: OK\n";

Mail::raw('Synthetic infrastructure check. No participant data.', function ($message) {
    $message->to('probe@example.test')->subject('Fenrir infrastructure check');
});
echo "SMTP to Mailpit: OK\n";
