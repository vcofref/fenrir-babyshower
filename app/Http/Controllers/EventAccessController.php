<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Event;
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

        return Inertia::render('Events/Private', ['event' => $event->only(['title', 'description', 'location', 'instructions', 'timezone', 'status']) + [
            'id' => (string) $event->id, 'starts_at' => $event->starts_at?->toIso8601String(),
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
