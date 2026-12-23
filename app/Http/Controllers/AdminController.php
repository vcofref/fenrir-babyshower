<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Event;
use App\Models\EventClosure;
use App\Models\Outbox;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;

class AdminController extends Controller
{
    public function index()
    {
        return Inertia::render('Account/Admin', [
            'metrics' => ['Cuentas' => User::count(), 'Eventos' => Event::count(), 'Cierres en curso' => EventClosure::where('phase', 'purging')->count(), 'Correos pendientes' => Outbox::whereIn('status', ['ready', 'sending', 'uncertain'])->count(), 'Último mantenimiento' => Cache::get('maintenance:last', 'Sin ejecución reciente')],
            'users' => User::orderBy('created_at', 'desc')->paginate(20)->through(fn ($u) => ['id' => (string) $u->id, 'name' => $u->name, 'email' => $u->email, 'status' => $u->status, 'role' => $u->global_role]),
            'deliveries' => Outbox::whereIn('status', ['uncertain', 'sending'])->limit(30)->get()->map(fn ($m) => ['id' => (string) $m->id, 'status' => $m->status]),
        ]);
    }

    public function moderate(Request $r, User $user)
    {
        $data = $r->validate(['status' => 'required|in:active,suspended', 'reason' => 'required|string|min:20|max:500']);
        abort_if((string) $user->id === (string) $r->user()->id || $user->global_role === 'admin', 403);
        $user->forceFill(['status' => $data['status']])->save();
        $user->increment('session_version');
        AuditLog::create(['actor_id' => (string) $r->user()->id, 'target_user_id' => (string) $user->id, 'action' => 'account.moderation', 'reason' => $data['reason']]);

        return back()->with('status', 'Estado actualizado; sesiones revocadas.');
    }

    public function retry(Request $r, Outbox $outbox)
    {
        $data = $r->validate(['reason' => 'required|string|min:20|max:500', 'accept_duplicate' => 'required|accepted']);
        abort_unless(in_array($outbox->status, ['uncertain', 'sending'], true) && $outbox->payload, 409);
        abort_if($outbox->updated_at->gt(now()->subMinutes(5)), 409);
        $outbox->forceFill(['status' => 'ready'])->save();
        AuditLog::create(['actor_id' => (string) $r->user()->id, 'action' => 'outbox.manual.retry', 'reference' => (string) $outbox->id, 'reason' => $data['reason']]);

        return back()->with('status', 'Reintento autorizado. Puede existir una entrega anterior si el proveedor no confirmó el resultado.');
    }
}
