<?php

namespace App\Http\Controllers;

use App\Models\Membership;
use App\Models\Reservation;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function update(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:100']);
        $request->user()->fill($data)->save();

        return back()->with('status', 'Nombre actualizado.');
    }

    public function export(Request $request)
    {
        $members = Membership::where('user_id', (string) $request->user()->id)->get();
        $payload = ['account' => $request->user()->only(['name', 'email', 'email_verified_at', 'created_at', 'registration_profile']),
            'memberships' => $members->map(fn ($m) => $m->only(['event_id', 'role', 'rsvp_status', 'guest_count', 'revoked_at'])),
            'reservations' => Reservation::whereIn('membership_id', $members->map(fn ($m) => (string) $m->id)->all())->get()->map(fn ($r) => $r->only(['event_id', 'gift_id', 'quantity', 'status']))];

        return response()->streamDownload(fn () => print (json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)), 'mis-datos.json', ['Content-Type' => 'application/json', 'Cache-Control' => 'private, no-store']);
    }
}
