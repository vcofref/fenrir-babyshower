<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Event;
use App\Models\EventClosure;
use App\Models\Gift;
use App\Models\Invitation;
use App\Models\Membership;
use App\Models\Outbox;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;

class EventLifecycleService
{
    public function run(): void
    {
        app(EventNotificationService::class)->reminders();
        Event::where('status', 'published')->where('starts_at', '<=', now())->where('delete_at', '>', now())->update(['status' => 'grace_period']);
        foreach (Event::where('delete_at', '<=', now())->whereNotIn('status', ['deleted'])->cursor() as $event) {
            Cache::lock('close-event:'.$event->id, 240)->get(function () use ($event) {
                $this->close($event);
            });
        }
        // Recover a crash after deleting the event but before marking the closure ready.
        foreach (EventClosure::where('phase', 'purging')->cursor() as $closure) {
            if (! Event::find($closure->event_id)) {
                $this->finish($closure);
            }
        }
        foreach (Outbox::where('status', 'ready')->cursor() as $message) {
            Cache::lock('send-outbox:'.$message->id, 120)->get(function () use ($message) {
                $message->refresh();
                if ($message->status !== 'ready') {
                    return;
                }
                if ($message->retry_at && $message->retry_at->toDateTime() > now()) {
                    return;
                }
                if ($message->event_id) {
                    $event = Event::find($message->event_id);
                    $member = Membership::find($message->membership_id);
                    if (! $event?->isAccessible() || ! $event->starts_at->isFuture() || ! $member || $member->revoked_at) {
                        $message->delete();

                        return;
                    }
                }
                if ($message->purge_at->toDateTime() <= now()) {
                    $message->delete();

                    return;
                }
                $payload = json_decode(Crypt::decryptString($message->payload), true);
                $message->forceFill(['status' => 'sending'])->save();
                try {
                    Mail::send(['html' => new HtmlString('<!doctype html><html lang="es"><body style="background:#FFF9F4;color:#213A37;font:16px Arial;padding:24px"><main style="max-width:600px;margin:auto;background:white;padding:24px"><h1>Fenrir Baby Shower</h1><p>'.nl2br(e($payload['text'])).'</p></main></body></html>'),
                        'text' => new HtmlString($payload['text'])], [], fn ($mail) => $mail->to($payload['email'])->subject($payload['subject']));
                    $message->forceFill(['status' => 'sent', 'payload' => null])->save();
                } catch (\Throwable $exception) {
                    $knownConnectionFailure = str_contains($exception->getMessage(), 'Connection could not be established');
                    $attempts = ($message->attempts ?? 0) + 1;
                    $message->forceFill(['status' => $knownConnectionFailure ? 'ready' : 'uncertain', 'attempts' => $attempts,
                        'retry_at' => now()->addMinutes(min(60, 2 ** min($attempts, 6)))])->save();
                }
            });
        }
        Outbox::where('purge_at', '<=', now())->delete();
        EventClosure::where('purge_at', '<=', now())->where('phase', 'complete')->delete();
    }

    private function close(Event $event): void
    {
        $ref = hash('sha256', (string) $event->id);
        $closure = EventClosure::where('event_ref', $ref)->first();
        if (! $closure) {
            $closure = DB::connection('mongodb')->transaction(function () use ($event, $ref) {
                $event->refresh();
                if ($event->delete_at->isFuture()) {
                    return null;
                }
                $cancelled = $event->status === 'cancelled';
                $event->forceFill(['status' => 'closing', 'access_version' => ($event->access_version ?? 0) + 1])->save();
                $recipients = [];
                if (! $cancelled) {
                    $owner = User::find($event->owner_id);
                    if ($owner && $owner->hasVerifiedEmail()) {
                        $recipients[$owner->normalized_email] = 'organizer';
                    }
                    foreach (Membership::where('event_id', (string) $event->id)->whereNotNull('verified_at')->whereNull('revoked_at')->where('rsvp_status', 'confirmed')->whereNotNull('participated_at')->get() as $member) {
                        $user = User::find($member->user_id);
                        if ($user && $user->status === 'active' && $user->hasVerifiedEmail()) {
                            $recipients[$user->normalized_email] = $recipients[$user->normalized_email] ?? 'guest';
                        }
                    }
                }
                foreach ($recipients as $email => $role) {
                    Outbox::firstOrCreate(['dedup_key' => hash('sha256', $ref.'|'.$email.'|closing')], [
                        'event_ref' => $ref, 'status' => 'awaiting_purge', 'purge_at' => now()->addHours(72),
                        'payload' => Crypt::encryptString(json_encode(['email' => $email, 'subject' => $role === 'organizer' ? 'Gracias por organizar con nosotros' : 'Gracias por acompañarnos',
                            'text' => 'Gracias por participar en esta celebración. La página del evento ha finalizado su plazo y sus datos han sido eliminados. ¡Te deseamos lo mejor!'])),
                    ]);
                }

                return EventClosure::create(['event_ref' => $ref, 'event_id' => (string) $event->id, 'phase' => 'purging',
                    'images' => array_values(array_unique(array_filter(array_merge($event->asset_keys ?? [], [$event->cover_key], Gift::where('event_id', (string) $event->id)->pluck('image_key')->all())))),
                    'purge_at' => now()->addDays(7)]);
            }, 5);
        }
        if (! $closure) {
            return;
        }
        foreach ($closure->images ?? [] as $key) {
            if (Storage::disk('local')->exists($key) && ! Storage::disk('local')->delete($key)) {
                throw new \RuntimeException('Image purge incomplete');
            }
        }
        foreach ([Reservation::class, Gift::class, Invitation::class, Membership::class] as $model) {
            $model::where('event_id', (string) $event->id)->delete();
        }
        $event->delete();
        AuditLog::where('event_id', (string) $event->id)->update(['event_id' => null, 'event_ref' => $ref, 'reason' => 'Motivo privado suprimido tras eliminación del evento.']);
        Outbox::where('event_id', (string) $event->id)->delete();
        $this->finish($closure);
    }

    private function finish(EventClosure $closure): void
    {
        // The step is idempotent: no email becomes ready until every event collection is gone.
        foreach ([Reservation::class, Gift::class, Invitation::class, Membership::class] as $model) {
            if ($model::where('event_id', $closure->event_id)->exists()) {
                return;
            }
        }
        foreach ($closure->images ?? [] as $key) {
            if (Storage::disk('local')->exists($key)) {
                return;
            }
        }
        Outbox::where('event_ref', $closure->event_ref)->where('status', 'awaiting_purge')->update(['status' => 'ready']);
        $closure->forceFill(['phase' => 'complete', 'event_id' => null, 'images' => []])->save();
    }
}
