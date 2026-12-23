<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Invitation;
use App\Models\Membership;
use App\Services\EventNotificationService;
use App\Services\PrivateImageService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class EventManagementController extends Controller
{
    public function index(Request $request)
    {
        $ids = Membership::where('user_id', (string) $request->user()->id)->whereNull('revoked_at')->whereNotNull('verified_at')->pluck('event_id');
        $events = Event::where(function ($q) use ($request, $ids) {
            $q->where('owner_id', (string) $request->user()->id)->orWhereIn('_id', $ids->all());
        })->whereNotIn('status', ['deleted', 'closing', 'cancelled'])->orderBy('starts_at')->get()
            ->filter(fn ($e) => $request->user()->can('view', $e))
            ->map(fn ($e) => ['id' => (string) $e->id, 'title' => $e->title, 'starts_at' => $e->starts_at?->toIso8601String(), 'status' => $e->status])->values();

        return Inertia::render('Account/Dashboard', ['events' => $events]);
    }

    public function create()
    {
        return Inertia::render('Events/Edit', ['event' => null, 'defaultTimezone' => config('app.timezone')]);
    }

    public function edit(Request $request, Event $event)
    {
        $this->owner($request, $event);

        return Inertia::render('Events/Edit', ['event' => $event->only(['id', 'title', 'baby_name', 'baby_sex', 'estimated_guests', 'description', 'timezone', 'location', 'instructions', 'capacity', 'allow_companions', 'status']) + [
            'local_start' => $event->starts_at->setTimezone($event->timezone)->format('Y-m-d\TH:i'), 'reminder_hours' => $event->reminder_hours ?? 24,
        ]]);
    }

    public function store(Request $request)
    {
        $data = $this->data($request);
        $event = Event::create($data + ['owner_id' => (string) $request->user()->id, 'public_slug' => Str::random(48),
            'status' => 'draft', 'access_version' => 0, 'expected_people' => 0]);

        return redirect()->route('events.show', $event->id);
    }

    public function update(Request $request, Event $event)
    {
        $this->owner($request, $event);
        $data = $this->data($request);
        DB::connection('mongodb')->transaction(function () use ($event, $data) {
            $event->refresh();
            abort_unless(in_array($event->status, ['draft', 'published'], true) && $event->starts_at->isFuture(), 409);
            if ($data['capacity'] && $data['capacity'] < ($event->expected_people ?? 0)) {
                throw ValidationException::withMessages(['capacity' => 'El cupo no puede ser inferior a las personas ya confirmadas.']);
            }
            if (! $data['allow_companions'] && Membership::where('event_id', (string) $event->id)->whereNull('revoked_at')->where('guest_count', '>', 0)->exists()) {
                throw ValidationException::withMessages(['allow_companions' => 'Hay acompañantes confirmados. Concílialos antes de desactivar esta opción.']);
            }
            $event->forceFill($data + ['access_version' => ($event->access_version ?? 0) + 1])->save();
            Invitation::where('event_id', (string) $event->id)->where('status', 'pending')->update(['expires_at' => $event->delete_at]);
            app(EventNotificationService::class)->enqueue($event, 'change', 'El organizador actualizó la información de la celebración. Revisa los datos antes de asistir.');
        }, 5);

        return redirect()->route('events.show', $event->id)->with('status', 'Evento actualizado.');
    }

    public function publish(Request $request, Event $event)
    {
        $this->owner($request, $event);
        abort_unless($event->starts_at->isFuture(), 422);
        Event::whereKey($event->id)->where('status', 'draft')->update(['status' => 'published']);

        return back()->with('status', 'Evento publicado. Ya puedes invitar.');
    }

    public function cancel(Request $request, Event $event)
    {
        $this->owner($request, $event);
        Event::whereKey($event->id)->whereIn('status', ['draft', 'published', 'grace_period'])->update(['status' => 'cancelled', 'delete_at' => now()]);

        return redirect('/dashboard')->with('status', 'Evento cancelado. El acceso está revocado y se programó su eliminación.');
    }

    private function owner(Request $request, Event $event): void
    {
        abort_unless((string) $event->owner_id === (string) $request->user()->id && $request->user()->can('view', $event), 404);
    }

    private function data(Request $request): array
    {
        $data = $request->validate(['title' => 'required|string|max:150', 'description' => 'nullable|string|max:3000',
            'timezone' => 'required|timezone', 'local_start' => 'required|date_format:Y-m-d\TH:i',
            'location' => 'required|string|max:500', 'instructions' => 'nullable|string|max:3000',
            'capacity' => 'nullable|integer|min:1|max:10000', 'allow_companions' => 'required|boolean', 'reminder_hours' => 'nullable|integer|min:0|max:168',
            'baby_name' => 'nullable|string|max:100', 'baby_sex' => 'nullable|in:boy,girl,surprise', 'estimated_guests' => 'nullable|integer|min:1|max:10000']);
        $start = CarbonImmutable::createFromFormat('!Y-m-d\TH:i', $data['local_start'], $data['timezone']);
        if (! $start->isFuture() || $start->format('Y-m-d\TH:i') !== $data['local_start']) {
            throw ValidationException::withMessages(['local_start' => 'Elige una fecha y hora futura que exista en tu zona horaria.']);
        }
        unset($data['local_start']);

        return $data + ['starts_at' => $start->utc(), 'delete_at' => $start->addDays(10)->utc()];
    }

    public function cover(Request $request, Event $event, PrivateImageService $images)
    {
        $this->owner($request, $event);
        $request->validate(['image' => 'required|file|mimes:jpg,jpeg,png,webp|max:5120']);
        $key = $images->store($request->file('image'));
        try {
            DB::connection('mongodb')->transaction(function () use ($event, $key) {
                $event->refresh();
                abort_unless(in_array($event->status, ['draft', 'published'], true) && $event->starts_at->isFuture(), 409);
                $event->forceFill(['cover_key' => $key, 'asset_keys' => array_merge($event->asset_keys ?? [], [$key]), 'access_version' => ($event->access_version ?? 0) + 1])->save();
            }, 5);
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($key);
            throw $e;
        }

        return back()->with('status', 'Portada actualizada.');
    }

    public function showCover(Event $event)
    {
        abort_unless(Gate::allows('view', $event) && $event->cover_key, 404);

        return Storage::disk('local')->response($event->cover_key, null, ['Cache-Control' => 'private, no-store']);
    }
}
