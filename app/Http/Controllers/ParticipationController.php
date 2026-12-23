<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Invitation;
use App\Models\Membership;
use App\Notifications\EventMessage;
use App\Services\InvitationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Inertia\Inertia;

class ParticipationController extends Controller
{
    private function owner(Request $r, Event $event): void
    {
        abort_unless((string) $event->owner_id === (string) $r->user()->id && $event->isAccessible(), 404);
    }

    public function index(Request $r, Event $event)
    {
        $this->owner($r, $event);

        return Inertia::render('Events/Guests', ['event' => ['id' => (string) $event->id, 'title' => $event->title],
            'invitations' => Invitation::where('event_id', (string) $event->id)->get()->map(fn ($i) => ['id' => (string) $i->id, 'contact' => $i->normalized_contact, 'status' => $i->status]),
            'responses' => Membership::where('event_id', (string) $event->id)->whereNull('revoked_at')->get()->map(fn ($m) => ['status' => $m->rsvp_status ?? 'pending', 'people' => $m->rsvp_status === 'confirmed' ? 1 + ($m->guest_count ?? 0) : 0]),
        ]);
    }

    public function invite(Request $r, Event $event, InvitationService $service)
    {
        $this->owner($r, $event);
        $data = $r->validate(['email' => 'required|string|email:rfc|max:254']);
        $email = strtolower(trim($data['email']));
        abort_if(Invitation::where('event_id', (string) $event->id)->where('normalized_contact', $email)->exists(), 409);
        $token = $service->createForEvent($event, $r->user(), $email);
        Notification::route('mail', $email)->notify(new EventMessage('Tienes una invitación', 'Te invitaron a una celebración privada. El enlace requiere verificar tu cuenta y tu invitación.', route('invitation.portal', $token)));

        return back()->with('status', 'Invitación enviada.')->with('invitation_link', route('invitation.portal', $token));
    }

    public function resend(Request $r, Event $event, Invitation $invitation)
    {
        $this->owner($r, $event);
        abort_unless($invitation->event_id === (string) $event->id && $invitation->status === 'pending', 404);
        $token = Str::random(64);
        $invitation->forceFill(['token_hash' => hash('sha256', $token), 'code_hash' => null, 'code_expires_at' => null])->save();
        Notification::route('mail', $invitation->normalized_contact)->notify(new EventMessage('Tu invitación privada', 'El nuevo enlace reemplaza al anterior. Verifica tu cuenta para acceder.', route('invitation.portal', $token)));

        return back()->with('status', 'Invitación reenviada.');
    }

    public function revoke(Request $r, Event $event, Invitation $invitation, InvitationService $service)
    {
        $this->owner($r, $event);
        abort_unless($invitation->event_id === (string) $event->id, 404);
        $service->revoke($invitation, $r->user());

        return back()->with('status', 'Acceso revocado.');
    }

    public function rsvp(Request $r, Event $event)
    {
        abort_unless(Gate::allows('view', $event) && $event->starts_at->isFuture() && $event->status === 'published', 404);
        $data = $r->validate(['status' => 'required|in:confirmed,declined,pending', 'companions' => 'required|integer|min:0|max:20']);
        DB::connection('mongodb')->transaction(function () use ($r, $event, $data) {
            $event->refresh();
            abort_unless($event->status === 'published' && $event->starts_at->isFuture(), 409);
            $member = Membership::where('event_id', (string) $event->id)->where('user_id', (string) $r->user()->id)->whereNull('revoked_at')->whereNotNull('verified_at')->firstOrFail();
            abort_if(! $event->allow_companions && $data['status'] === 'confirmed' && $data['companions'] > 0, 422);
            $before = $member->rsvp_status === 'confirmed' ? 1 + ($member->guest_count ?? 0) : 0;
            $after = $data['status'] === 'confirmed' ? 1 + $data['companions'] : 0;
            $total = ($event->expected_people ?? 0) - $before + $after;
            abort_if($event->capacity && $total > $event->capacity, 422);
            $event->forceFill(['expected_people' => $total, 'access_version' => ($event->access_version ?? 0) + 1])->save();
            $member->forceFill(['rsvp_status' => $data['status'], 'guest_count' => $data['status'] === 'confirmed' ? $data['companions'] : 0, 'participated_at' => now()])->save();
        }, 5);

        return back()->with('status', 'Asistencia actualizada. No necesitas reservar regalos para confirmar.');
    }

    public function reinstate(Request $r, Event $event, Invitation $invitation)
    {
        $this->owner($r, $event);
        abort_unless($invitation->event_id === (string) $event->id && $invitation->status === 'revoked' && $event->starts_at->isFuture(), 404);
        $token = Str::random(64);
        DB::connection('mongodb')->transaction(function () use ($invitation, $event, $token) {
            abort_unless(Event::whereKey($event->id)->where('status', 'published')->where('starts_at', '>', now())->increment('access_version'), 409);
            $invitation->refresh()->forceFill(['status' => 'pending', 'token_hash' => hash('sha256', $token), 'code_hash' => null, 'code_expires_at' => null, 'allow_reactivation' => true, 'expires_at' => $event->delete_at])->save();
        }, 5);
        Notification::route('mail', $invitation->normalized_contact)->notify(new EventMessage('Nueva verificación de invitación', 'El organizador te invitó nuevamente. Debes volver a verificar tu acceso.', route('invitation.portal', $token)));

        return back()->with('status', 'Reinvitación enviada; verifica el nuevo código para acceder.');
    }

    public function changeContact(Request $r, Event $event, Invitation $invitation, InvitationService $service)
    {
        $this->owner($r, $event);
        abort_unless($invitation->event_id === (string) $event->id, 404);
        $data = $r->validate(['email' => 'required|string|email:rfc|max:254']);
        $email = strtolower(trim($data['email']));
        abort_if($email === $invitation->normalized_contact || Invitation::where('event_id', (string) $event->id)->where('normalized_contact', $email)->exists(), 409);
        $service->revoke($invitation, $r->user());
        $token = $service->createForEvent($event->fresh(), $r->user(), $email);
        Notification::route('mail', $email)->notify(new EventMessage('Tu nueva invitación privada', 'Este contacto necesita una nueva verificación. Las reservas anteriores no se transfieren.', route('invitation.portal', $token)));

        return back()->with('status', 'Nuevo contacto invitado; acceso anterior revocado.');
    }
}
