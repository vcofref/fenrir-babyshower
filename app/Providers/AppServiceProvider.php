<?php

namespace App\Providers;

use App\Models\Event;
use App\Policies\EventPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Fortify;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        Fortify::ignoreRoutes();
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        URL::forceRootUrl(config('app.url'));
        Gate::policy(Event::class, EventPolicy::class);
        RateLimiter::for('account', fn ($request) => [
            Limit::perMinute(5)->by(hash('sha256', is_string($request->input('email')) ? strtolower(trim($request->input('email'))) : '').'|'.$request->ip()),
            Limit::perHour(40)->by($request->ip()),
        ]);
        RateLimiter::for('challenge', function ($request) {
            $identity = $request->user()?->getAuthIdentifier() ?? $request->session()->get('pending_mfa.id') ?? $request->session()->getId();

            return [Limit::perMinute(5)->by($identity.'|'.$request->ip()),
                Limit::perHour(30)->by((string) $identity), Limit::perHour(100)->by($request->ip())];
        });
    }
}
