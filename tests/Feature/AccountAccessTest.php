<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ResetAccountPassword;
use App\Notifications\VerifyAccountEmail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;

class AccountAccessTest extends AccessTestCase
{
    public function test_registration_normalizes_email_and_ignores_privileged_fields(): void
    {
        $data = ['first_name' => 'Persona', 'last_name' => 'de prueba', 'relationship' => 'mother', 'skip_father' => true, 'email' => ' Persona@Example.test ', 'password' => 'ValidPassword123',
            'global_role' => 'admin', 'status' => 'blocked', 'email_verified_at' => now()];
        $response = $this->post('/register', $data)->assertRedirect('/login');
        $user = User::firstOrFail();
        $this->assertSame('persona@example.test', $user->normalized_email);
        $this->assertSame('member', $user->global_role);
        $this->assertSame('active', $user->status);
        $this->assertNull($user->email_verified_at);
        $this->assertTrue(Hash::check('ValidPassword123', $user->password));
        Notification::assertSentTo($user, VerifyAccountEmail::class);
        $status = session('status');
        $this->post('/register', $data)->assertRedirect('/login')->assertSessionHas('status', $status);
        $this->assertSame(1, User::count());
        $this->assertGuest();
    }

    public function test_registration_keeps_password_policy_without_confirmation(): void
    {
        $this->post('/register', ['first_name' => 'Persona', 'last_name' => 'Prueba', 'relationship' => 'friend', 'skip_mother' => true, 'skip_father' => true, 'email' => 'weak@example.test',
            'password' => 'weak'])->assertSessionHasErrors('password');
        $this->assertSame(0, User::count());
    }

    public function test_registration_stores_private_family_answers_and_respects_omissions(): void
    {
        $base = ['first_name' => ' Ana ', 'last_name' => ' Prueba ', 'email' => 'family@example.test', 'password' => 'ValidPassword123'];
        $this->post('/register', [...$base, 'relationship' => 'unknown'])->assertSessionHasErrors('relationship');
        $this->post('/register', [...$base, 'relationship' => 'father'])->assertSessionHasErrors('mother_name');
        $this->post('/register', [...$base, 'relationship' => 'father', 'mother_name' => 'Nombre privado', 'father_name' => 'Ignorar'])->assertRedirect('/login');
        $user = User::where('email', 'family@example.test')->firstOrFail();
        $this->assertSame('Ana Prueba', $user->name);
        $this->assertSame('Nombre privado', $user->registration_profile['mother_name']);
        $this->assertNull($user->registration_profile['father_name']);
        $this->assertStringNotContainsString('Nombre privado', $user->getRawOriginal('registration_profile'));
        $this->assertArrayNotHasKey('registration_profile', $user->toArray());
        $this->post('/register', [...$base, 'email' => 'relative@example.test', 'relationship' => 'relative',
            'skip_mother' => true, 'skip_father' => true, 'mother_name' => 'No guardar', 'father_name' => 'No guardar'])->assertRedirect('/login');
        $profile = User::where('email', 'relative@example.test')->firstOrFail()->registration_profile;
        $this->assertNull($profile['mother_name']);
        $this->assertNull($profile['father_name']);
    }

    public function test_login_requires_verification_and_valid_signed_link_verifies_account(): void
    {
        $user = User::factory()->unverified()->create(['password' => 'ValidPassword123']);
        $this->post('/login', ['email' => strtoupper($user->email), 'password' => 'ValidPassword123'])->assertRedirect('/verify-email');
        $this->get('/dashboard')->assertRedirect('/verify-email');
        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), ['id' => (string) $user->id, 'hash' => sha1($user->email)]);
        $this->get($url)->assertRedirect('/dashboard');
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->get('/dashboard')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Account/Dashboard')
            ->missing('auth.user.password')->missing('auth.user.two_factor_secret')->missing('auth.user.session_version'));
    }

    public function test_expired_tampered_or_other_users_verification_link_is_denied(): void
    {
        $user = User::factory()->unverified()->create();
        $other = User::factory()->unverified()->create();
        $this->signIn($user);
        $expired = URL::temporarySignedRoute('verification.verify', now()->subMinute(), ['id' => (string) $user->id, 'hash' => sha1($user->email)]);
        $this->get($expired)->assertForbidden();
        $foreign = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => (string) $other->id, 'hash' => sha1($other->email)]);
        $this->get($foreign)->assertForbidden();
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
        $this->assertFalse($other->fresh()->hasVerifiedEmail());
    }

    public function test_unknown_email_wrong_password_and_suspended_account_have_same_error(): void
    {
        $user = User::factory()->create(['password' => 'ValidPassword123']);
        $messages = [];
        foreach ([['unknown@example.test', 'InvalidPassword123'], [$user->email, 'InvalidPassword123']] as [$email, $password]) {
            $this->post('/login', compact('email', 'password'))->assertSessionHasErrors('email');
            $messages[] = session('errors')->first('email');
        }
        $user->forceFill(['status' => 'suspended'])->save();
        $this->post('/login', ['email' => $user->email, 'password' => 'ValidPassword123'])->assertSessionHasErrors('email');
        $this->assertSame($messages[0], $messages[1]);
        $this->assertSame($messages[0], session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_login_attempts_are_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'limited@example.test', 'password' => 'InvalidPassword123'])->assertSessionHasErrors('email');
        }
        $this->post('/login', ['email' => 'limited@example.test', 'password' => 'InvalidPassword123'])->assertStatus(429);
    }

    public function test_password_reset_has_generic_response_one_use_and_revokes_sessions(): void
    {
        $user = User::factory()->create(['password' => 'OriginalPassword123']);
        $this->from('/forgot-password')->post('/forgot-password', ['email' => $user->email])->assertRedirect('/forgot-password');
        $status = session('status');
        Notification::assertSentTo($user, ResetAccountPassword::class);
        $this->post('/forgot-password', ['email' => 'absent@example.test'])->assertSessionHas('status', $status);
        $token = Password::createToken($user);
        $data = ['email' => $user->email, 'token' => $token, 'password' => 'ChangedPassword123', 'password_confirmation' => 'ChangedPassword123'];
        $this->post('/reset-password', $data)->assertRedirect('/login');
        $this->assertTrue(Hash::check('ChangedPassword123', $user->fresh()->password));
        $this->assertSame(1, $user->fresh()->session_version);
        $this->post('/reset-password', $data)->assertSessionHasErrors('email');
        $this->signIn($user, ['account_version' => 0])->get('/dashboard')->assertRedirect('/login');
    }

    public function test_expired_password_reset_is_rejected(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);
        $this->travel(61)->minutes();
        $this->post('/reset-password', ['email' => $user->email, 'token' => $token,
            'password' => 'ChangedPassword123', 'password_confirmation' => 'ChangedPassword123'])->assertSessionHasErrors('email');
    }

    public function test_logout_session_revocation_and_absolute_expiry(): void
    {
        $user = User::factory()->create(['password' => 'ValidPassword123']);
        $this->signIn($user)->post('/logout')->assertRedirect('/');
        $this->assertGuest();
        $this->signIn($user)->post('/account/sessions/revoke', ['password' => 'wrong'])->assertSessionHasErrors('password');
        $this->post('/account/sessions/revoke', ['password' => 'ValidPassword123'])->assertRedirect('/');
        $this->assertSame(1, $user->fresh()->session_version);
        $this->signIn($user->fresh(), ['authenticated_at' => time() - 28801])->get('/dashboard')->assertRedirect('/login');
        $this->signIn($user->fresh())->get('/dashboard')->assertOk()->assertHeader('Cache-Control', 'max-age=0, no-store, private');
    }

    public function test_inactive_user_is_signed_out_on_next_request(): void
    {
        $user = User::factory()->create();
        $this->signIn($user);
        User::whereKey($user->id)->update(['status' => 'suspended']);
        $this->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_invalid_email_types_are_rejected_without_server_errors(): void
    {
        $this->post('/login', ['email' => ['$ne' => null], 'password' => 'ValidPassword123'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_security_actions_reject_non_string_passwords_before_hash_checks(): void
    {
        $user = User::factory()->create();
        $this->signIn($user);
        foreach (['/account/mfa', '/account/mfa/recovery-codes', '/account/sessions/revoke'] as $path) {
            $this->post($path, ['password' => ['$ne' => null]])->assertSessionHasErrors('password');
        }
        $this->assertSame(0, $user->fresh()->session_version);
        $this->assertNull($user->fresh()->two_factor_secret);
    }
}
