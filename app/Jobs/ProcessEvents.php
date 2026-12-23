<?php

namespace App\Jobs;

use App\Services\EventLifecycleService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;

class ProcessEvents implements ShouldQueue
{
    use Queueable;

    public $tries = 3;

    public $timeout = 50;

    public $backoff = 60;

    public function handle(EventLifecycleService $service): void
    {
        Cache::lock('event-maintenance', 180)->get(function () use ($service) {
            $service->run();
            Cache::put('maintenance:last', now()->toIso8601String(), 86400);
        });
    }
}
