<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Laravel\Fortify\Actions\ConfirmTwoFactorAuthentication;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Actions\GenerateNewRecoveryCodes;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Fortify;

class MfaController extends Controller
{
    public function security(Request $request)
    {
        $user = $request->user();
        $pending = $request->session()->get('mfa_setup_owner') === (string) $user->id
            && $request->session()->get('mfa_setup_expires', 0) > time()
            && ! $user->hasEnabledTwoFactorAuthentication() && filled($user->two_factor_secret);

        return Inertia::render('Account/Security', [
            'enabled' => $user->hasEnabledTwoFactorAuthentication(),
            'required' => $user->global_role === 'admin',
            'setup' => $pending ? ['qr' => $user->twoFactorQrCodeSvg(), 'secret' => Fortify::currentEncrypter()->decrypt($user->two_factor_secret)] : null,
            'recoveryCodes' => $request->session()->pull('recovery_codes', []),
        ]);
    }

    public function enable(Request $request, EnableTwoFactorAuthentication $enable)
    {
        $request->validate(['password' => ['bail', 'required', 'string', 'max:128', 'current_password']]);
        abort_if($request->user()->hasEnabledTwoFactorAuthentication(), 409);
        Cache::lock('mfa:'.$request->user()->id, 10)->block(3, function () use ($request, $enable) {
            $user = $request->user()->refresh();
            abort_unless($user->session_version === $request->session()->get('account_version'), 403);
            $enable($user);
        });
        $request->session()->put(['mfa_setup_owner' => (string) $request->user()->id, 'mfa_setup_expires' => time() + 300]);

        return redirect()->route('security');
    }

    public function confirm(Request $request, ConfirmTwoFactorAuthentication $confirm)
    {
        $request->validate(['code' => ['required', 'digits:6']]);
        abort_unless($request->session()->get('mfa_setup_owner') === (string) $request->user()->id
            && $request->session()->get('mfa_setup_expires', 0) > time(), 403);
        try {
            Cache::lock('mfa:'.$request->user()->id, 10)->block(3, function () use ($request, $confirm) {
                $user = $request->user()->refresh();
                abort_unless($user->session_version === $request->session()->get('account_version'), 403);
                $confirm($user, $request->string('code')->toString());
            });
        } catch (ValidationException) {
            throw ValidationException::withMessages(['code' => 'El código no es válido o ya fue utilizado.']);
        }
        $request->session()->put('mfa_user', (string) $request->user()->id);
        $request->session()->forget(['mfa_setup_owner', 'mfa_setup_expires']);

        return redirect()->route('security')->with('recovery_codes', $request->user()->recoveryCodes())
            ->with('status', 'MFA confirmado. Guarda tus códigos de recuperación en un lugar seguro.');
    }

    public function regenerate(Request $request, GenerateNewRecoveryCodes $regenerate)
    {
        $request->validate(['password' => ['bail', 'required', 'string', 'max:128', 'current_password']]);
        abort_unless($request->user()->hasEnabledTwoFactorAuthentication(), 403);
        Cache::lock('mfa:'.$request->user()->id, 10)->block(3, function () use ($request, $regenerate) {
            $user = $request->user()->refresh();
            abort_unless($user->session_version === $request->session()->get('account_version'), 403);
            $regenerate($user);
        });

        return redirect()->route('security')->with('recovery_codes', $request->user()->recoveryCodes());
    }

    public function challenge(Request $request)
    {
        if ($request->session()->get('pending_mfa.expires', 0) <= time()) {
            $request->session()->forget('pending_mfa');

            return redirect()->route('login');
        }

        return Inertia::render('Auth/MfaChallenge');
    }

    public function verify(Request $request, TwoFactorAuthenticationProvider $provider, AccountController $accounts)
    {
        $data = $request->validate([
            'code' => ['nullable', 'digits:6', 'required_without:recovery_code'],
            'recovery_code' => ['nullable', 'string', 'max:64', 'required_without:code', Rule::prohibitedIf(filled($request->input('code')))],
        ]);
        $pending = $request->session()->get('pending_mfa', []);
        $user = User::find($pending['id'] ?? '');
        $valid = $user && $user->status === 'active' && $user->hasEnabledTwoFactorAuthentication()
            && ($pending['expires'] ?? 0) > time() && $user->session_version === ($pending['version'] ?? null);
        $passed = $valid && Cache::lock('mfa:'.$user->id, 10)->block(3, function () use ($user, $data, $provider, $pending) {
            $user->refresh();
            if ($user->status !== 'active' || $user->session_version !== $pending['version']
                || $pending['expires'] <= time() || ! $user->hasEnabledTwoFactorAuthentication()) {
                return false;
            }
            if (! empty($data['code'])) {
                return $provider->verify(Fortify::currentEncrypter()->decrypt($user->two_factor_secret), $data['code']);
            }
            $encrypted = $user->two_factor_recovery_codes;
            $codes = $user->recoveryCodes();
            $index = array_search($data['recovery_code'] ?? '', $codes, true);
            if ($index === false) {
                return false;
            }
            unset($codes[$index]);

            return User::whereKey($user->id)->where('two_factor_recovery_codes', $encrypted)->update([
                'two_factor_recovery_codes' => Fortify::currentEncrypter()->encrypt(json_encode(array_values($codes))),
            ]) === 1;
        });
        if (! $passed) {
            throw ValidationException::withMessages(['code' => 'No pudimos verificar el acceso. Revisa el código o inicia sesión nuevamente.']);
        }
        $accounts->establishSession($request, $user, true);

        return $user->hasVerifiedEmail() ? redirect()->intended(route('dashboard')) : redirect()->route('verification.notice');
    }
}
