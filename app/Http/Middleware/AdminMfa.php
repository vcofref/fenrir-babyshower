<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class AdminMfa
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless($request->user()->global_role === 'admin', 403);
        if (! $request->user()->hasEnabledTwoFactorAuthentication()) {
            return redirect()->route('security')->with('status', 'Activa y confirma MFA para acceder a administración.');
        }
        abort_unless($request->session()->get('mfa_user') === (string) $request->user()->id, 403);

        return $next($request);
    }
}
