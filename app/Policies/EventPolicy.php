<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\Membership;
use App\Models\User;

class EventPolicy
{
    public function view(User $user, Event $event): bool
    {
        if ($user->status !== 'active' || ! $user->hasVerifiedEmail()) {
            return false;
        }
        if ($event->delete_at && ! $event->delete_at->isFuture()) {
            return false;
        }
        if ($event->status === 'draft') {
            return (string) $event->owner_id === (string) $user->id;
        }
        if (! $event->isAccessible()) {
            return false;
        }

        return (string) $event->owner_id === (string) $user->id
            || Membership::where('event_id', (string) $event->id)->where('user_id', (string) $user->id)
                ->whereNotNull('verified_at')->whereNull('revoked_at')->exists();
    }
}
