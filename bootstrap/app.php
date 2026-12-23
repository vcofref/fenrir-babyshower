<?php

use App\Http\Middleware\AccountSession;
use App\Http\Middleware\AdminMfa;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\PrivateResponses;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Inertia\Inertia;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [HandleInertiaRequests::class, PrivateResponses::class, AccountSession::class]);
        $middleware->alias(['admin.mfa' => AdminMfa::class]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->dontFlash(['password', 'password_confirmation', 'current_password', 'code', 'recovery_code', 'token']);
        $exceptions->respond(function ($response, $exception, $request) {
            $status = $response->getStatusCode();
            if (in_array($status, [403, 404, 419, 429, 500, 503], true)) {
                $page = Inertia::render('Error', ['statusCode' => $status])->toResponse($request)->setStatusCode($status);
                $page->headers->set('Cache-Control', 'private, no-store, max-age=0');
                $page->headers->set('Referrer-Policy', 'no-referrer');
                if ($response->headers->has('Retry-After')) {
                    $page->headers->set('Retry-After', $response->headers->get('Retry-After'));
                }

                return $page;
            }

            return $response;
        });
    })->create();
