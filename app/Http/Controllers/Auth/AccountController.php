<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\AccountRequest;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Support\Timebox;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use MongoDB\Driver\Exception\BulkWriteException;

class AccountController extends Controller
{
    public function register(AccountRequest $request)
    {
        $data = $request->validated();
        (new Timebox)->call(function () use ($data) {
            if (! User::where('normalized_email', $data['email'])->exists()) {
                try {
                    $user = User::create([
                        'name' => $data['first_name'].' '.$data['last_name'],
                        'email' => $data['email'], 'password' => $data['password'],
                        'registration_profile' => [
                            'first_name' => $data['first_name'], 'last_name' => $data['last_name'],
                            'relationship' => $data['relationship'],
                            'mother_name' => $data['mother_name'] ?? null,
                            'father_name' => $data['father_name'] ?? null,
                        ],
                    ]);
                    $user->sendEmailVerificationNotification();
                } catch (BulkWriteException $exception) {
                    if ($exception->getCode() !== 11000) {
                        throw $exception;
                    }
                }
            }
        }, 500000);

        return redirect()->route('login')->with('status', 'Si la solicitud es válida, recibirás un correo de verificación. Puedes iniciar sesión con tus datos.');
    }

    public function login(AccountRequest $request)
    {
        $data = $request->validated();
        $user = (new Timebox)->call(function () use ($data) {
            $user = User::where('normalized_email', $data['email'])->where('status', 'active')->first();

            return $user && Hash::check($data['password'], $user->password) ? $user : null;
        }, 500000);
        if (! $user) {
            throw ValidationException::withMessages(['email' => 'No pudimos iniciar sesión con esos datos.']);
        }
        if ($user->hasEnabledTwoFactorAuthentication()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $request->session()->put('pending_mfa', ['id' => (string) $user->id,
                'version' => $user->session_version, 'expires' => time() + 300]);

            return redirect()->route('mfa.challenge');
        }
        $this->establishSession($request, $user);

        return $user->hasVerifiedEmail() ? redirect()->intended(route('dashboard')) : redirect()->route('verification.notice');
    }

    public function establishSession(Request $request, User $user, bool $mfa = false): void
    {
        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->forget('pending_mfa');
        $request->session()->put(['account_version' => $user->session_version, 'authenticated_at' => time()]);
        if ($mfa) {
            $request->session()->put('mfa_user', (string) $user->id);
        }
        Inertia::clearHistory();
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        Inertia::clearHistory();

        return redirect('/');
    }

    public function verify(EmailVerificationRequest $request)
    {
        $request->fulfill();

        return redirect()->intended(route('dashboard'))->with('status', 'Tu correo fue verificado.');
    }

    public function resendVerification(Request $request)
    {
        if (! $request->user()->hasVerifiedEmail()) {
            $request->user()->sendEmailVerificationNotification();
        }

        return back()->with('status', 'Si corresponde, recibirás un nuevo enlace de verificación.');
    }

    public function forgot(AccountRequest $request)
    {
        (new Timebox)->call(function () use ($request) {
            Password::sendResetLink(['email' => $request->validated('email'), 'status' => 'active']);
        }, 500000);

        return back()->with('status', 'Si corresponde, recibirás instrucciones para recuperar tu acceso.');
    }

    public function reset(AccountRequest $request)
    {
        $data = $request->validated();
        $status = Cache::lock('account-reset:'.hash('sha256', $data['email']), 10)->block(3, fn () => Password::reset($data, function (User $user, string $password) {
            abort_unless($user->status === 'active', 403);
            $version = $user->session_version;
            $user->password = $password;
            $updated = User::whereKey($user->id)->where('session_version', $version)->update([
                'password' => $user->password, 'remember_token' => Str::random(60), 'session_version' => $version + 1,
            ]);
            abort_unless($updated === 1, 409);
            $user->refresh();
            event(new PasswordReset($user));
        })
        );
        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => 'No pudimos validar la solicitud. Solicita un enlace nuevo.']);
        }

        return redirect()->route('login')->with('status', 'Contraseña actualizada. Inicia sesión nuevamente.');
    }

    public function revokeSessions(Request $request)
    {
        $request->validate(['password' => ['bail', 'required', 'string', 'max:128', 'current_password']]);
        $request->user()->increment('session_version');

        return $this->logout($request);
    }
}
