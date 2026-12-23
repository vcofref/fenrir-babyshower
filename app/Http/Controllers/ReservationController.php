<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Gift;
use App\Models\Membership;
use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ReservationController extends Controller
{
    public function save(Request $r, Event $event, Gift $gift)
    {
        abort_unless(Gate::allows('view', $event) && (string) $event->owner_id !== (string) $r->user()->id && $gift->event_id === (string) $event->id, 404);
        $data = $r->validate(['quantity' => 'required|integer|min:0|max:10000', 'previous' => 'required|integer|min:0|max:10000']);
        $data = array_map('intval', $data);
        DB::connection('mongodb')->transaction(function () use ($r, $event, $gift, $data) {
            abort_unless(Event::whereKey($event->id)->where('status', 'published')->where('starts_at', '>', now())->increment('access_version'), 409);
            $member = Membership::where('event_id', (string) $event->id)->where('user_id', (string) $r->user()->id)->whereNotNull('verified_at')->whereNull('revoked_at')->firstOrFail();
            $gift->refresh();
            abort_unless($gift->active, 409);
            $reservation = Reservation::firstOrNew(['gift_id' => (string) $gift->id, 'membership_id' => (string) $member->id]);
            $old = $reservation->quantity ?? 0;
            $target = $data['quantity'];
            if ($old === $target) {
                return;
            }
            if ($old !== $data['previous']) {
                throw ValidationException::withMessages(['quantity' => 'Tu reserva cambió. Revisa el saldo actualizado e intenta nuevamente.']);
            }
            $total = $gift->reserved_qty + $target - $old;
            if ($total > $gift->requested_qty || $total < ($gift->received_qty ?? 0)) {
                throw ValidationException::withMessages(['quantity' => 'La cantidad ya no está disponible o requiere conciliación de recepción.']);
            }
            $gift->forceFill(['reserved_qty' => $total])->save();
            $reservation->forceFill(['event_id' => (string) $event->id, 'quantity' => $target, 'status' => $target ? 'active' : 'released'])->save();
        }, 5);

        return back()->with('status', 'Tu reserva fue actualizada. Compra donde prefieras; la plataforma no vende productos.');
    }

    public function received(Request $r, Event $event, Gift $gift)
    {
        abort_unless((string) $event->owner_id === (string) $r->user()->id && Gate::allows('view', $event) && $gift->event_id === (string) $event->id, 404);
        $data = $r->validate(['received_qty' => 'required|integer|min:0']);
        DB::connection('mongodb')->transaction(function () use ($event, $gift, $data) {
            abort_unless(Event::whereKey($event->id)->whereIn('status', ['published', 'grace_period'])->where('delete_at', '>', now())->increment('access_version'), 409);
            $gift->refresh();
            abort_if($data['received_qty'] > $gift->reserved_qty, 422);
            $gift->forceFill($data)->save();
        }, 5);

        return back()->with('status', 'Recepción agregada actualizada.');
    }
}
