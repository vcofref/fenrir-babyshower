<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Invitation;
use App\Models\Membership;
use App\Models\User;
use App\Notifications\InvitationCode;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InvitationService
{
    public function createForEvent(Event $event, User $organizer, string $email): string
    {
        abort_unless($organizer->status === 'active' && $organizer->hasVerifiedEmail()
            && (string) $event->owner_id === (string) $organizer->id && $event->isAccessible(), 403);
        $token = Str::random(64);
        DB::connection('mongodb')->transaction(function () use ($event, $email, $token) {
            abort_unless(Event::whereKey($event->id)->where('status', 'published')->where('starts_at', '>', now())->increment('access_version'), 409);
            if (Invitation::where('event_id', (string) $event->id)->where('normalized_contact', strtolower(trim($email)))->exists()) {
                throw ValidationException::withMessages(['email' => 'Este contacto ya tiene una invitación.']);
            }
            Invitation::create(['event_id' => (string) $event->id, 'normalized_contact' => strtolower(trim($email)),
                'token_hash' => hash('sha256', $token), 'status' => 'pending', 'expires_at' => $event->delete_at,
                'attempts' => 0, 'version' => 0]);
        }, 5);

        return $token;
    }

    public function issueChallenge(string $token, User $user): void
    {
        $this->resendChallenge($token, $user);
    }

    public function resendChallenge(string $token, User $user): void
    {
        $digest = hash('sha256', $token);
        $key = 'invitation-resends:'.$digest;
        Cache::lock('invitation:'.$digest, 10)->block(3, function () use ($digest, $user, $key) {
            if (RateLimiter::tooManyAttempts($key, 5)) {
                $this->invalid();
            }
            $invitation = Invitation::where('token_hash', $digest)->first();
            if (! $this->eligible($invitation, $user)) {
                $this->invalid();
            }
            RateLimiter::hit($key, 3600);
            $code = (string) random_int(100000, 999999);
            $invitation->forceFill(['code_hash' => Hash::make($code), 'code_expires_at' => now()->addMinutes(10), 'attempts' => 0])->save();
            Notification::route('mail', $invitation->normalized_contact)->notify(new InvitationCode($code));
        });
    }

    public function verifyChallenge(string $token, User $user, string $code): Membership
    {
        $digest = hash('sha256', $token);
        $membership = Cache::lock('invitation:'.$digest, 10)->block(3, fn () => DB::connection('mongodb')->transaction(function () use ($digest, $user, $code) {
            $invitation = Invitation::where('token_hash', $digest)->first();
            if (! $this->eligible($invitation, $user) || ! $invitation->code_hash
                || ! $invitation->code_expires_at?->isFuture() || $invitation->attempts >= 5) {
                return null;
            }
            $invitation->increment('attempts');
            if (! Hash::check($code, $invitation->code_hash)) {
                return null;
            }
            $claimed = Event::whereKey($invitation->event_id)->whereIn('status', ['published', 'grace_period'])
                ->where('delete_at', '>', now())->increment('access_version');
            if (! $claimed) {
                return null;
            }
            $membership = Membership::firstOrNew(['event_id' => $invitation->event_id, 'user_id' => (string) $user->id]);
            // A revoked membership requires an explicit organizer decision in F3; an old invite never reactivates it.
            if ($membership->exists && $membership->revoked_at && ! $invitation->allow_reactivation) {
                return null;
            }
            if ($membership->revoked_at) {
                $membership->forceFill(['rsvp_status' => 'pending', 'guest_count' => 0]);
            }
            $membership->forceFill(['role' => 'guest', 'verified_at' => now(), 'revoked_at' => null,
                'rsvp_status' => $membership->rsvp_status ?? 'pending', 'guest_count' => 0])->save();
            $invitation->forceFill(['status' => 'accepted', 'code_hash' => null, 'code_expires_at' => null, 'allow_reactivation' => false])->save();

            return $membership;
        }, 5));
        if (! $membership) {
            $this->invalid();
        }

        return $membership;
    }

    public function revoke(Invitation $invitation, User $organizer): void
    {
        $event = Event::findOrFail($invitation->event_id);
        abort_unless((string) $event->owner_id === (string) $organizer->id && $organizer->status === 'active' && $organizer->hasVerifiedEmail(), 403);
        Cache::lock('invitation:'.$invitation->token_hash, 10)->block(3, fn () => DB::connection('mongodb')->transaction(function () use ($invitation) {
            $claimed = Event::whereKey($invitation->event_id)->whereIn('status', ['published', 'grace_period'])
                ->where('delete_at', '>', now())->increment('access_version');
            if (! $claimed) {
                return;
            }
            $invitation->refresh()->forceFill(['status' => 'revoked', 'code_hash' => null, 'code_expires_at' => null])->save();
            $user = User::where('normalized_email', $invitation->normalized_contact)->first();
            if ($user) {
                $member = Membership::where('event_id', $invitation->event_id)->where('user_id', (string) $user->id)->whereNull('revoked_at')->first();
                if ($member && $member->rsvp_status === 'confirmed') {
                    $event = Event::findOrFail($invitation->event_id);
                    $event->forceFill(['expected_people' => max(0, ($event->expected_people ?? 0) - 1 - ($member->guest_count ?? 0))])->save();
                }
                Membership::where('event_id', $invitation->event_id)->where('user_id', (string) $user->id)->update(['revoked_at' => now()]);
            }
        }, 5));
    }

    private function eligible(?Invitation $invitation, User $user): bool
    {
        return $user->status === 'active' && $user->hasVerifiedEmail() && $invitation
            && $invitation->status === 'pending' && $invitation->expires_at?->isFuture()
            && $invitation->normalized_contact === $user->normalized_email
            && Event::find($invitation->event_id)?->isAccessible();
    }

    private function invalid(): never
    {
        throw ValidationException::withMessages(['code' => 'No pudimos validar la invitación. Revisa el código o solicita ayuda al organizador.']);
    }
}
