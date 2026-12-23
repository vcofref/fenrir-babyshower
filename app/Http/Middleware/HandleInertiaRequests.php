<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        return [...parent::share($request), 'environment' => config('project.environment'),
            'auth' => ['user' => $request->user() ? [
                'name' => $request->user()->name, 'email' => $request->user()->email,
                'verified' => $request->user()->hasVerifiedEmail(), 'admin' => $request->user()->global_role === 'admin',
            ] : null],
            'status' => fn () => $request->session()->get('status'),
        ];
    }
}
