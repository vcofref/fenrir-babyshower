<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Membership;
use App\Models\Outbox;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;

class EventNotificationService
{
    public function enqueue(Event $event, string $kind, string $text): void
    {
        if (! $event->isAccessible() || ! $event->starts_at->isFuture()) {
            return;
        }
        if ($kind === 'change') {
            Outbox::where('event_id', (string) $event->id)->where('status', 'ready')->delete();
        }
        foreach (Membership::where('event_id', (string) $event->id)->whereNull('revoked_at')->whereNotNull('verified_at')->cursor() as $member) {
            $user = User::find($member->user_id);
            if (! $user || ! $user->hasVerifiedEmail() || $user->status !== 'active') {
                continue;
            }
            Outbox::firstOrCreate(['dedup_key' => hash('sha256', $event->id.'|'.$member->id.'|'.$kind.'|'.$event->starts_at->toIso8601String().'|'.($kind === 'change' ? $event->access_version : 0))], [
                'event_ref' => hash('sha256', (string) $event->id), 'event_id' => (string) $event->id, 'membership_id' => (string) $member->id, 'kind' => $kind,
                'status' => 'ready', 'purge_at' => now()->addHours(72), 'payload' => Crypt::encryptString(json_encode(['email' => $user->email, 'subject' => $kind === 'reminder' ? 'Recordatorio de tu celebración' : 'Actualización de tu celebración',
                    'text' => $text.' Accede de forma privada: '.route('events.portal', $event->public_slug)])),
            ]);
        }
    }

    public function reminders(): void
    {
        foreach (Event::where('status', 'published')->where('starts_at', '>', now())->where('reminder_hours', '>', 0)->cursor() as $event) {
            if ($event->starts_at->lte(now()->addHours($event->reminder_hours))) {
                $this->enqueue($event, 'reminder', 'Se acerca tu celebración. Puedes revisar las instrucciones y tu asistencia.');
            }
        }
    }
}
