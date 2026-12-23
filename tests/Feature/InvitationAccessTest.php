<?php

namespace Tests\Feature;

use App\Models\Invitation;
use App\Models\Membership;
use App\Models\User;
use App\Notifications\InvitationCode;
use App\Services\InvitationService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

class InvitationAccessTest extends AccessTestCase
{
    public function test_anonymous_event_and_invitation_portals_reveal_no_metadata(): void
    {
        $owner = User::factory()->create();
        $event = $this->eventFor($owner);
        $token = app(InvitationService::class)->createForEvent($event, $owner, 'invited@example.test');
        foreach (['/e/'.$event->public_slug, '/invitations/'.$token] as $url) {
            $this->get($url)->assertOk()->assertDontSee($event->title)
                ->assertInertia(fn (Assert $page) => $page->component('Auth/AccessPortal')->missing('event')->missing('contact'));
        }
        $this->get('/e/nonexistent')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Auth/AccessPortal'));
    }

    public function test_forwarded_link_or_unverified_account_cannot_request_otp(): void
    {
        $owner = User::factory()->create();
        $event = $this->eventFor($owner);
        $token = app(InvitationService::class)->createForEvent($event, $owner, 'invited@example.test');
        $this->signIn(User::factory()->create())->post('/invitations/'.$token.'/challenge')->assertSessionHasErrors('code');
        Notification::assertNothingSent();
        $this->signIn(User::factory()->unverified()->create(['email' => 'invited@example.test']))
            ->post('/invitations/'.$token.'/challenge')->assertRedirect('/verify-email');
    }

    public function test_valid_otp_creates_membership_only_once_and_grants_private_access(): void
    {
        $owner = User::factory()->create();
        $guest = User::factory()->create();
        $event = $this->eventFor($owner);
        $token = app(InvitationService::class)->createForEvent($event, $owner, $guest->email);
        $this->signIn($guest)->post('/invitations/'.$token.'/challenge', ['email' => 'attacker@example.test'])->assertSessionHasNoErrors();
        $code = null;
        Notification::assertSentOnDemand(InvitationCode::class, function ($notification, $channels, $notifiable) use (&$code, $guest) {
            $code = $notification->code;

            return $notifiable->routes['mail'] === $guest->email;
        });
        $invitation = Invitation::firstOrFail();
        $this->assertNotSame($token, $invitation->token_hash);
        $this->assertNotSame($code, $invitation->code_hash);
        $this->assertTrue(Hash::check($code, $invitation->code_hash));
        $this->post('/invitations/'.$token.'/verify', ['code' => $code])->assertRedirect('/events/'.$event->id);
        $this->get('/events/'.$event->id)->assertOk()->assertInertia(fn (Assert $page) => $page->where('event.title', $event->title)->missing('event.owner_id'));
        $this->post('/invitations/'.$token.'/verify', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertSame(1, Membership::count());
        $this->assertNull($invitation->fresh()->code_hash);
        $this->get('/invitations/'.$token)->assertRedirect('/events/'.$event->id);
    }

    public function test_wrong_codes_lock_after_five_attempts_and_never_flash_the_code(): void
    {
        $owner = User::factory()->create();
        $guest = User::factory()->create();
        $event = $this->eventFor($owner);
        $service = app(InvitationService::class);
        $token = $service->createForEvent($event, $owner, $guest->email);
        $service->issueChallenge($token, $guest);
        $invitation = Invitation::firstOrFail();
        $invitation->forceFill(['code_hash' => Hash::make('123456')])->save();
        for ($i = 0; $i < 5; $i++) {
            try {
                $service->verifyChallenge($token, $guest, '999999');
                $this->fail('Invalid code accepted');
            } catch (ValidationException) {
                $this->assertSame($i + 1, $invitation->fresh()->attempts);
            }
        }
        $this->signIn($guest)->post('/invitations/'.$token.'/verify', ['code' => '123456'])->assertSessionHasErrors('code');
        $this->assertNull(session()->getOldInput('code'));
        $this->assertSame(0, Membership::count());
    }

    public function test_expired_and_revoked_invitations_cannot_be_redeemed(): void
    {
        $owner = User::factory()->create();
        $guest = User::factory()->create();
        $event = $this->eventFor($owner);
        $service = app(InvitationService::class);
        $token = $service->createForEvent($event, $owner, $guest->email);
        $service->issueChallenge($token, $guest);
        $this->travel(11)->minutes();
        $this->signIn($guest)->post('/invitations/'.$token.'/verify', ['code' => '123456'])->assertSessionHasErrors('code');
        $service->revoke(Invitation::firstOrFail(), $owner);
        $this->post('/invitations/'.$token.'/challenge')->assertSessionHasErrors('code');
        $this->assertSame(0, Membership::count());
    }

    public function test_resend_limits_and_rotated_codes_are_enforced(): void
    {
        $owner = User::factory()->create();
        $guest = User::factory()->create();
        $event = $this->eventFor($owner);
        $service = app(InvitationService::class);
        $token = $service->createForEvent($event, $owner, $guest->email);
        $service->issueChallenge($token, $guest);
        Invitation::firstOrFail()->forceFill(['code_hash' => Hash::make('123456')])->save();
        for ($i = 0; $i < 4; $i++) {
            $service->resendChallenge($token, $guest);
        }
        $this->assertFalse(Hash::check('123456', Invitation::firstOrFail()->code_hash));
        $this->signIn($guest)->post('/invitations/'.$token.'/challenge')->assertSessionHasErrors('code');
    }

    public function test_event_access_is_scoped_and_revocation_takes_effect(): void
    {
        $owner = User::factory()->create();
        $guest = User::factory()->create();
        $event = $this->eventFor($owner);
        $other = $this->eventFor($owner);
        $service = app(InvitationService::class);
        $token = $service->createForEvent($event, $owner, $guest->email);
        Membership::create(['event_id' => (string) $event->id, 'user_id' => (string) $guest->id, 'role' => 'guest', 'verified_at' => now()]);
        $this->signIn($guest)->get('/events/'.$event->id)->assertOk();
        $this->get('/events/'.$other->id)->assertNotFound();
        $this->get('/e/'.$other->public_slug)->assertNotFound();
        $this->get('/admin')->assertForbidden();
        $service->revoke(Invitation::firstOrFail(), $owner);
        $this->get('/events/'.$event->id)->assertNotFound();
    }

    public function test_expired_or_closed_event_is_inaccessible_even_to_owner(): void
    {
        $owner = User::factory()->create();
        $event = $this->eventFor($owner, ['delete_at' => now()->subSecond()]);
        $this->signIn($owner)->get('/events/'.$event->id)->assertNotFound();
        $event->forceFill(['status' => 'draft'])->save();
        $this->get('/events/'.$event->id)->assertNotFound();
        $event->forceFill(['delete_at' => now()->addDay(), 'status' => 'closing'])->save();
        $this->get('/events/'.$event->id)->assertNotFound();
    }

    public function test_code_from_another_invitation_does_not_grant_access(): void
    {
        $owner = User::factory()->create();
        $guest = User::factory()->create();
        $other = User::factory()->create();
        $event = $this->eventFor($owner);
        $service = app(InvitationService::class);
        $token = $service->createForEvent($event, $owner, $guest->email);
        $otherToken = $service->createForEvent($event, $owner, $other->email);
        $service->issueChallenge($token, $guest);
        $service->issueChallenge($otherToken, $other);
        Invitation::where('token_hash', hash('sha256', $token))->update(['code_hash' => Hash::make('123456')]);
        Invitation::where('token_hash', hash('sha256', $otherToken))->update(['code_hash' => Hash::make('654321')]);
        $this->signIn($guest)->post('/invitations/'.$token.'/verify', ['code' => '654321'])->assertSessionHasErrors('code');
        $this->post('/invitations/'.$otherToken.'/verify', ['code' => '654321'])->assertSessionHasErrors('code');
        $this->assertSame(0, Membership::count());
        Invitation::where('token_hash', hash('sha256', $token))->update(['expires_at' => now()->subSecond()]);
        $this->post('/invitations/'.$token.'/verify', ['code' => '123456'])->assertSessionHasErrors('code');
        $this->assertSame(0, Membership::count());
    }
}
