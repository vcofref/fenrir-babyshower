<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Schema\Blueprint;

return new class extends Migration
{
    protected $connection = 'mongodb';

    public function up(): void
    {
        $seen = [];
        foreach (User::all() as $user) {
            $email = strtolower(trim($user->email));
            if (isset($seen[$email])) {
                throw new RuntimeException('Resolve duplicate normalized emails before migration.');
            }
            $seen[$email] = true;
        }
        foreach (User::all() as $user) {
            $user->forceFill(['email' => $user->email, 'status' => $user->status ?? 'active',
                'global_role' => $user->global_role ?? 'member', 'session_version' => $user->session_version ?? 0])->save();
        }
        Schema::connection('mongodb')->table('users', fn (Blueprint $c) => $c->unique('normalized_email'));
        Schema::connection('mongodb')->create('memberships', function (Blueprint $c) {
            $c->unique(['event_id', 'user_id']);
        });
        Schema::connection('mongodb')->create('invitations', function (Blueprint $c) {
            $c->unique('token_hash');
            $c->unique(['event_id', 'normalized_contact']);
            $c->index(['event_id', 'status']);
        });
        Schema::connection('mongodb')->create('events', function (Blueprint $c) {
            $c->unique('public_slug');
            $c->index(['status', 'delete_at']);
            $c->index('owner_id');
        });
        Schema::connection('mongodb')->create('audit_logs', fn (Blueprint $c) => $c->index(['actor_id', 'created_at']));
    }

    public function down(): void
    {
        foreach (['audit_logs', 'invitations', 'memberships', 'events'] as $collection) {
            Schema::connection('mongodb')->dropIfExists($collection);
        }
        Schema::connection('mongodb')->table('users', fn (Blueprint $c) => $c->dropIndex('normalized_email_1'));
    }
};
