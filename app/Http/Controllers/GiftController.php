<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Gift;
use App\Services\PrivateImageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;

class GiftController extends Controller
{
    public function index(Request $r, Event $event)
    {
        abort_unless(Gate::allows('view', $event) && (string) $event->owner_id === (string) $r->user()->id, 404);

        return Inertia::render('Events/Gifts', ['event' => ['id' => (string) $event->id, 'title' => $event->title],
            'gifts' => Gift::where('event_id', (string) $event->id)->orderBy('position')->get()->map(fn ($g) => $g->only(['id', 'title', 'description', 'category', 'brand', 'variant', 'unit', 'requested_qty', 'reserved_qty', 'active', 'position', 'priority', 'notes', 'reference_url', 'reference_price_clp']))]);
    }

    public function save(Request $r, Event $event, PrivateImageService $images, ?Gift $gift = null)
    {
        abort_unless(Gate::allows('view', $event) && (string) $event->owner_id === (string) $r->user()->id && $event->starts_at->isFuture(), 404);
        if ($gift) {
            abort_unless($gift->event_id === (string) $event->id, 404);
        }
        $data = $r->validate(['title' => 'required|string|max:150', 'description' => 'nullable|string|max:2000', 'category' => 'required|in:pañales,vestuario,higiene,alimentación,descanso,juguetes,otros',
            'brand' => 'nullable|string|max:100', 'variant' => 'nullable|string|max:150', 'unit' => 'required|string|max:50', 'requested_qty' => 'required|integer|min:1|max:10000',
            'reference_url' => 'nullable|url:http,https|max:2000', 'reference_price_clp' => 'nullable|integer|min:0', 'priority' => 'required|in:normal,importante,imprescindible',
            'notes' => 'nullable|string|max:2000', 'position' => 'required|integer|min:0', 'active' => 'required|boolean', 'image' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:5120']);
        unset($data['image']);
        $key = $r->hasFile('image') ? $images->store($r->file('image')) : null;
        try {
            DB::connection('mongodb')->transaction(function () use ($event, $gift, $data, $key) {
                abort_unless(Event::whereKey($event->id)->whereIn('status', ['draft', 'published'])->where('starts_at', '>', now())->increment('access_version'), 409);
                if ($gift) {
                    $gift->refresh();
                }
                if ($key) {
                    $fresh = Event::findOrFail($event->id);
                    $fresh->forceFill(['asset_keys' => array_merge($fresh->asset_keys ?? [], [$key])])->save();
                }
                abort_if(($gift->reserved_qty ?? 0) > $data['requested_qty'], 422);
                abort_if($gift && ! $data['active'] && $gift->reserved_qty > 0, 422);
                ($gift ?? new Gift)->forceFill($data + ['event_id' => (string) $event->id] + ($key ? ['image_key' => $key] : []))->save();
            }, 5);
        } catch (\Throwable $e) {
            if ($key) {
                Storage::disk('local')->delete($key);
            } throw $e;
        }

        $normalize = fn ($value) => Str::lower(preg_replace('/\s+/u', ' ', trim((string) $value)));
        $duplicate = Gift::where('event_id', (string) $event->id)->get()->filter(fn ($g) => $normalize($g->title) === $normalize($data['title']) && $normalize($g->variant) === $normalize($data['variant'] ?? ''))->count() > 1;

        return back()->with('status', $duplicate ? 'Ficha guardada. Hay fichas con el mismo nombre y variante: revisa si debes consolidar sus cantidades.' : 'Ficha guardada. Las cantidades comprometidas se mantienen.');
    }

    public function image(Event $event, Gift $gift)
    {
        abort_unless(Gate::allows('view', $event) && $gift->event_id === (string) $event->id && $gift->image_key, 404);

        return Storage::disk('local')->response($gift->image_key, null, ['Cache-Control' => 'private, no-store']);
    }
}
