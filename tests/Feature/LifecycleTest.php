<?php

namespace Tests\Feature;

use App\Models\Gift;
use App\Models\Outbox;
use App\Models\User;
use App\Services\EventLifecycleService;
use Illuminate\Support\Facades\Mail;

class LifecycleTest extends AccessTestCase
{
    public function test_expired_event_is_purged_and_owner_is_notified_once(): void
    {
        Mail::fake();
        $owner = User::factory()->create();
        $event = $this->eventFor($owner, ['delete_at' => now()->subMinute()]);
        Gift::create(['event_id' => (string) $event->id, 'title' => 'Prueba']);
        app(EventLifecycleService::class)->run();
        $this->assertNull($event->fresh());
        $this->assertSame(0, Gift::where('event_id', (string) $event->id)->count());
        $this->assertSame(1, Outbox::where('status', 'sent')->count());
        app(EventLifecycleService::class)->run();
        $this->assertSame(1, Outbox::count());
        $this->assertNotNull($owner->fresh());
    }
}
