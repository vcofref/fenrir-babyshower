<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Event;
use App\Models\Gift;
use App\Models\Membership;
use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class EventAccessController extends Controller
{
    public function portal(Request $request, string $slug)
    {
        if (! $request->user() || ! $request->user()->hasVerifiedEmail()) {
            $request->session()->put('url.intended', route('events.portal', $slug));

            return Inertia::render('Auth/AccessPortal', ['invitation' => false]);
        }
        $event = Event::where('public_slug', $slug)->firstOrFail();

        return $this->show($event);
    }

    public function show(Event $event)
    {
        abort_unless(Gate::allows('view', $event), 404);

        $member = Membership::where('event_id', (string) $event->id)->where('user_id', (string) auth()->id())->whereNull('revoked_at')->first();
        $own = $member ? Reservation::where('event_id', (string) $event->id)->where('membership_id', (string) $member->id)->pluck('quantity', 'gift_id')->all() : [];

        return Inertia::render('Events/Private', ['gifts' => Gift::where('event_id', (string) $event->id)->orderBy('position')->get()->filter(fn ($g) => $g->active || $g->reserved_qty > 0)->map(fn ($g) => $g->only(['id', 'title', 'description', 'category', 'brand', 'variant', 'unit', 'requested_qty', 'reserved_qty', 'received_qty', 'reference_url', 'reference_price_clp', 'priority', 'notes']) + [
            'mine' => $own[(string) $g->id] ?? 0, 'image' => $g->image_key ? '/events/'.$event->id.'/gifts/'.$g->id.'/image' : null,
        ])->values(), 'rsvp' => $member ? ['status' => $member->rsvp_status ?? 'pending', 'companions' => $member->guest_count ?? 0] : null,
            'event' => $event->only(['title', 'baby_name', 'baby_sex', 'description', 'location', 'instructions', 'timezone', 'status', 'allow_companions']) + [
                'id' => (string) $event->id, 'cover' => $event->cover_key ? '/events/'.$event->id.'/cover' : null, 'starts_at' => $event->starts_at?->toIso8601String(),
                'delete_at' => $event->delete_at?->toIso8601String(), 'url' => route('events.portal', $event->public_slug),
                'owner' => (string) $event->owner_id === (string) auth()->id(),
            ], 'support' => false]);
    }

    public function support(Request $request, Event $event)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:20', 'max:500']]);
        abort_unless($event->isAccessible() || ($event->status === 'draft'
            && (! $event->delete_at || $event->delete_at->isFuture())), 404);
        AuditLog::create(['actor_id' => (string) $request->user()->id, 'event_id' => (string) $event->id,
            'action' => 'support.event.view', 'reason' => $data['reason']]);

        return Inertia::render('Events/Private', ['event' => ['title' => $event->title], 'support' => true]);
    }
}
