<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AccountSession
{
    public function handle(Request $request, Closure $next)
    {
        if ($user = $request->user()) {
            $user->refresh();
            if ($user->status !== 'active'
                || $request->session()->get('account_version') !== $user->session_version
                || $request->session()->get('authenticated_at', 0) + config('auth.absolute_session_seconds') <= time()
                || ($user->hasEnabledTwoFactorAuthentication() && $request->session()->get('mfa_user') !== (string) $user->id)) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->with('status', 'Tu sesión terminó. Inicia sesión nuevamente.');
            }
        }

        return $next($request);
    }
}
