<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Password;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;

class MfaAccessTest extends AccessTestCase
{
    private function mfaUser(): User
    {
        $user = User::factory()->create(['password' => 'ValidPassword123', 'global_role' => 'admin']);
        app(EnableTwoFactorAuthentication::class)($user);
        $user->forceFill(['two_factor_confirmed_at' => now()])->save();

        return $user;
    }

    public function test_admin_must_enroll_and_confirm_mfa_before_administration(): void
    {
        $user = User::factory()->create(['password' => 'ValidPassword123', 'global_role' => 'admin']);
        $this->signIn($user)->get('/admin')->assertRedirect('/account/security');
        $this->post('/account/mfa', ['password' => 'wrong'])->assertSessionHasErrors('password');
        $this->post('/account/mfa', ['password' => 'ValidPassword123'])->assertRedirect('/account/security');
        $user->refresh();
        $secret = Fortify::currentEncrypter()->decrypt($user->two_factor_secret);
        $this->assertNotSame($secret, $user->two_factor_secret);
        $this->assertArrayNotHasKey('two_factor_secret', $user->toArray());
        $this->assertArrayNotHasKey('two_factor_recovery_codes', $user->toArray());
        $this->get('/admin')->assertRedirect('/account/security');
        $code = app(Google2FA::class)->getCurrentOtp($secret);
        $this->post('/account/mfa/confirm', ['code' => $code])->assertRedirect('/account/security')->assertSessionHas('recovery_codes');
        $this->get('/admin')->assertOk();
    }

    public function test_login_requires_mfa_and_reused_totp_is_denied(): void
    {
        $user = $this->mfaUser();
        $this->post('/login', ['email' => $user->email, 'password' => 'ValidPassword123'])->assertRedirect('/two-factor-challenge');
        $this->assertGuest();
        $this->get('/admin')->assertRedirect('/login');
        $code = app(Google2FA::class)->getCurrentOtp(Fortify::currentEncrypter()->decrypt($user->two_factor_secret));
        $this->post('/two-factor-challenge', ['code' => $code])->assertRedirect('/admin');
        $this->get('/admin')->assertOk();
        $this->post('/logout');
        $this->post('/login', ['email' => $user->email, 'password' => 'ValidPassword123']);
        $this->post('/two-factor-challenge', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_recovery_code_works_once_and_mfa_challenge_expires(): void
    {
        $user = $this->mfaUser();
        $code = $user->recoveryCodes()[0];
        $this->post('/login', ['email' => $user->email, 'password' => 'ValidPassword123']);
        $this->post('/two-factor-challenge', ['recovery_code' => $code])->assertRedirect('/dashboard');
        $this->assertNotContains($code, $user->fresh()->recoveryCodes());
        $this->post('/logout');
        $this->post('/login', ['email' => $user->email, 'password' => 'ValidPassword123']);
        $this->post('/two-factor-challenge', ['recovery_code' => $code])->assertSessionHasErrors('code');
        $this->withSession(['pending_mfa.expires' => time() - 1])->post('/two-factor-challenge', ['recovery_code' => $user->fresh()->recoveryCodes()[0]])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_regeneration_requires_password_and_invalidates_old_recovery_codes(): void
    {
        $user = $this->mfaUser();
        $codes = $user->recoveryCodes();
        $this->signIn($user, ['mfa_user' => (string) $user->id]);
        $this->post('/account/mfa/recovery-codes', ['password' => 'wrong'])->assertSessionHasErrors('password');
        $this->post('/account/mfa/recovery-codes', ['password' => 'ValidPassword123'])->assertRedirect('/account/security');
        $this->assertEmpty(array_intersect($codes, $user->fresh()->recoveryCodes()));
        $this->get('/account/security')->assertOk();
        $this->get('/account/security')->assertInertia(fn ($page) => $page->where('recoveryCodes', []));
    }

    public function test_admin_cannot_read_private_event_without_audited_support_reason(): void
    {
        $owner = User::factory()->create();
        $event = $this->eventFor($owner);
        $admin = $this->mfaUser();
        $this->signIn($admin, ['mfa_user' => (string) $admin->id])->get('/events/'.$event->id)->assertNotFound();
        $this->post('/admin/support/events/'.$event->id, ['reason' => 'short'])->assertSessionHasErrors('reason');
        $this->assertSame(0, AuditLog::count());
        $this->post('/admin/support/events/'.$event->id, ['reason' => 'Solicitud autorizada de soporte de prueba'])->assertOk();
        $log = AuditLog::firstOrFail();
        $this->assertSame((string) $admin->id, $log->actor_id);
        $this->assertSame((string) $event->id, $log->event_id);
        $this->assertSame('support.event.view', $log->action);
    }

    public function test_mfa_attempt_limit_survives_restarting_password_login(): void
    {
        $user = $this->mfaUser();
        $this->mock(TwoFactorAuthenticationProvider::class)->shouldReceive('verify')->andReturn(false);
        $this->post('/login', ['email' => $user->email, 'password' => 'ValidPassword123']);
        for ($i = 0; $i < 5; $i++) {
            $this->post('/two-factor-challenge', ['code' => '000000'])->assertSessionHasErrors('code');
        }
        $this->post('/login', ['email' => $user->email, 'password' => 'ValidPassword123'])->assertRedirect('/two-factor-challenge');
        $this->post('/two-factor-challenge', ['code' => '000000'])->assertStatus(429);
        $this->assertGuest();
    }

    public function test_password_reset_revokes_pending_mfa_challenge(): void
    {
        $user = $this->mfaUser();
        $this->post('/login', ['email' => $user->email, 'password' => 'ValidPassword123']);
        $token = Password::createToken($user);
        $this->post('/reset-password', ['email' => $user->email, 'token' => $token,
            'password' => 'ChangedPassword123', 'password_confirmation' => 'ChangedPassword123'])->assertRedirect('/login');
        $this->post('/two-factor-challenge', ['recovery_code' => $user->recoveryCodes()[0]])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_admin_provisioning_requires_verified_account_and_is_audited(): void
    {
        $unverified = User::factory()->unverified()->create();
        $this->artisan('account:make-admin', ['email' => $unverified->email])->assertExitCode(1);
        $this->assertSame('member', $unverified->fresh()->global_role);
        $verified = User::factory()->create();
        $this->artisan('account:make-admin', ['email' => $verified->email])->assertExitCode(0);
        $this->assertSame('admin', $verified->fresh()->global_role);
        $this->assertSame(1, $verified->fresh()->session_version);
        $this->assertFalse($verified->fresh()->hasEnabledTwoFactorAuthentication());
        $this->assertSame('account.admin.granted', AuditLog::firstOrFail()->action);
    }
}
