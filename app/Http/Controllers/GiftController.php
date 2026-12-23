<?php

namespace App\Http\Controllers;

use App\Exceptions\GiftImportException;
use App\Models\Event;
use App\Models\Gift;
use App\Models\Reservation;
use App\Services\GiftLinkService;
use App\Services\PrivateImageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class GiftController extends Controller
{
    public function index(Request $r, Event $event)
    {
        abort_unless(Gate::allows('view', $event) && (string) $event->owner_id === (string) $r->user()->id, 404);

        return Inertia::render('Events/Gifts', ['event' => ['id' => (string) $event->id, 'title' => $event->title],
            'gifts' => Gift::where('event_id', (string) $event->id)->orderBy('position')->orderBy('created_at')->get()->map(fn ($g) => $g->only(['id', 'title', 'description', 'reference_url', 'requested_qty', 'reserved_qty', 'received_qty']) + ['image' => $g->image_key ? '/events/'.$event->id.'/gifts/'.$g->id.'/image' : null])->values()]);
    }

    public function preview(Request $request, Event $event, GiftLinkService $links)
    {
        abort_unless(Gate::allows('view', $event) && (string) $event->owner_id === (string) $request->user()->id
            && in_array($event->status, ['draft', 'published'], true) && $event->starts_at->isFuture(), 404);
        $data = $request->validate(['url' => 'required|url:https|max:2000']);
        try {
            $result = $links->preview($data['url']);
        } catch (GiftImportException $exception) {
            $result = ['title' => '', 'description' => '', 'image_data' => null, 'reason' => $exception->reason,
                'message' => GiftImportException::explanation($exception->reason)];
        } catch (\Throwable) {
            $result = ['title' => '', 'description' => '', 'image_data' => null,
                'message' => 'Esta tienda no permitió completar la referencia. Puedes escribir los datos y subir una imagen; tu regalo se puede guardar igualmente.'];
        }

        return response()->json($result)->header('Cache-Control', 'private, no-store');
    }

    public function save(Request $r, Event $event, PrivateImageService $images, ?Gift $gift = null)
    {
        abort_unless(Gate::allows('view', $event) && (string) $event->owner_id === (string) $r->user()->id && $event->starts_at->isFuture(), 404);
        if ($gift) {
            abort_unless($gift->event_id === (string) $event->id, 404);
        }
        $data = $r->validate(['title' => 'required|string|max:150', 'description' => 'nullable|string|max:2000', 'category' => 'sometimes|in:pañales,vestuario,higiene,alimentación,descanso,juguetes,otros',
            'brand' => 'nullable|string|max:100', 'variant' => 'nullable|string|max:150', 'unit' => 'sometimes|string|max:50', 'requested_qty' => 'required|integer|min:1|max:10000',
            'reference_url' => 'nullable|url:http,https|max:2000', 'reference_price_clp' => 'nullable|integer|min:0', 'priority' => 'sometimes|in:normal,importante,imprescindible',
            'notes' => 'nullable|string|max:2000', 'position' => 'sometimes|integer|min:0', 'active' => 'sometimes|boolean', 'image' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:5120']);
        if (! $gift) {
            $data += ['category' => 'otros', 'unit' => 'unidad', 'priority' => 'normal', 'position' => 0, 'active' => true];
        }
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
                if (($gift->reserved_qty ?? 0) > $data['requested_qty']) {
                    throw ValidationException::withMessages(['requested_qty' => 'La cantidad no puede ser menor a los regalos ya reservados.']);
                }
                abort_if($gift && isset($data['active']) && ! $data['active'] && $gift->reserved_qty > 0, 422);
                ($gift ?? new Gift)->forceFill($data + ['event_id' => (string) $event->id] + ($key ? ['image_key' => $key] : []))->save();
            }, 5);
        } catch (\Throwable $e) {
            if ($key) {
                Storage::disk('local')->delete($key);
            } throw $e;
        }

        $normalize = fn ($value) => Str::lower(preg_replace('/\s+/u', ' ', trim((string) $value)));
        $duplicate = Gift::where('event_id', (string) $event->id)->get()->filter(fn ($g) => $normalize($g->title) === $normalize($data['title']) && $normalize($g->variant) === $normalize($data['variant'] ?? ''))->count() > 1;

        return redirect('/events/'.$event->id.'/gifts')->with('status', $duplicate ? 'Regalo guardado. Hay regalos con el mismo nombre: revisa si debes consolidar sus cantidades.' : 'Regalo guardado. Ya está en tu lista.');
    }

    public function destroy(Request $request, Event $event, Gift $gift)
    {
        abort_unless(Gate::allows('view', $event) && (string) $event->owner_id === (string) $request->user()->id
            && $gift->event_id === (string) $event->id && $event->starts_at->isFuture(), 404);
        DB::connection('mongodb')->transaction(function () use ($event, $gift) {
            abort_unless(Event::whereKey($event->id)->whereIn('status', ['draft', 'published'])->where('starts_at', '>', now())->increment('access_version'), 409);
            $gift->refresh();
            if ($gift->reserved_qty > 0 || $gift->received_qty > 0 || Reservation::where('event_id', (string) $event->id)->where('gift_id', (string) $gift->id)->where('quantity', '>', 0)->exists()) {
                throw ValidationException::withMessages(['gift' => 'Este regalo tiene reservas o unidades recibidas. No podemos eliminar un compromiso de tus invitados.']);
            }
            Reservation::where('event_id', (string) $event->id)->where('gift_id', (string) $gift->id)->delete();
            $gift->delete();
            // Its private images remain inventoried for the event's scheduled purge.
        }, 5);

        return redirect('/events/'.$event->id.'/gifts')->with('status', 'Regalo eliminado de tu lista.');
    }

    public function image(Event $event, Gift $gift)
    {
        abort_unless(Gate::allows('view', $event) && $gift->event_id === (string) $event->id && $gift->image_key, 404);

        return Storage::disk('local')->response($gift->image_key, null, ['Cache-Control' => 'private, no-store']);
    }
}
