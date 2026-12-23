<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Invitation;
use App\Services\InvitationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class InvitationAccessController extends Controller
{
    public function portal(Request $request, string $token)
    {
        if (! $request->user() || ! $request->user()->hasVerifiedEmail()) {
            $request->session()->put('url.intended', route('invitation.portal', $token));
        } else {
            $invitation = Invitation::where('token_hash', hash('sha256', $token))->where('status', 'accepted')
                ->where('normalized_contact', $request->user()->normalized_email)->first();
            $event = $invitation ? Event::find($invitation->event_id) : null;
            if ($event && Gate::allows('view', $event)) {
                return redirect()->route('events.show', $event->id);
            }
        }

        return Inertia::render('Auth/AccessPortal', ['invitation' => true]);
    }

    public function issue(Request $request, string $token, InvitationService $invitations)
    {
        $invitations->issueChallenge($token, $request->user());

        return back()->with('status', 'Si corresponde, el código fue enviado al correo previamente invitado.');
    }

    public function verify(Request $request, string $token, InvitationService $invitations)
    {
        $data = $request->validate(['code' => ['required', 'digits:6']]);
        $membership = $invitations->verifyChallenge($token, $request->user(), $data['code']);

        return redirect()->route('events.show', $membership->event_id);
    }
}
