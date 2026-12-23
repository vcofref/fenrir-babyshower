<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

abstract class AccessTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('babyshower_testing', DB::connection()->getDatabaseName());
        $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
        foreach (['users', 'events', 'memberships', 'invitations', 'audit_logs', 'gifts', 'reservations', 'notification_outbox', 'event_closures'] as $collection) {
            DB::table($collection)->delete();
        }
        Cache::flush();
        Notification::fake();
    }

    protected function signIn(User $user, array $extra = []): static
    {
        return $this->actingAs($user)->withSession([
            'account_version' => $user->session_version, 'authenticated_at' => time(), ...$extra,
        ]);
    }

    protected function eventFor(User $owner, array $extra = []): Event
    {
        return Event::create(['owner_id' => (string) $owner->id, 'public_slug' => Str::random(40),
            'title' => 'Evento privado de prueba', 'status' => 'published',
            'starts_at' => now()->addDay(), 'delete_at' => now()->addDays(11), ...$extra]);
    }
}
