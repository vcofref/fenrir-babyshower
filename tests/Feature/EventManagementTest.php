<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Invitation;
use App\Models\User;
use App\Services\InvitationService;

class EventManagementTest extends AccessTestCase
{
    public function test_owner_can_create_publish_and_cancel_with_local_retention(): void
    {
        $owner = User::factory()->create();
        $this->signIn($owner)->post('/events', ['title' => 'Celebración', 'local_start' => now()->addDays(5)->format('Y-m-d\TH:i'),
            'timezone' => 'America/Santiago', 'location' => 'Casa', 'capacity' => 10, 'allow_companions' => true])->assertRedirect();
        $event = Event::firstOrFail();
        $this->assertSame(10, (int) $event->starts_at->setTimezone('America/Santiago')->diffInDays($event->delete_at->setTimezone('America/Santiago')));
        $this->post('/events/'.$event->id.'/publish')->assertRedirect();
        $this->assertSame('published', $event->fresh()->status);
        $token = app(InvitationService::class)->createForEvent($event->fresh(), $owner, 'future@example.test');
        $this->put('/events/'.$event->id, ['title' => 'Celebración', 'local_start' => now()->addDays(20)->format('Y-m-d\TH:i'), 'timezone' => 'America/Santiago', 'location' => 'Casa', 'capacity' => 10, 'allow_companions' => true])->assertRedirect();
        $invitation = Invitation::where('token_hash', hash('sha256', $token))->firstOrFail();
        $this->assertEquals($event->fresh()->delete_at->toIso8601String(), $invitation->expires_at->toIso8601String());
        $this->signIn(User::factory()->create())->get('/events/'.$event->id.'/edit')->assertNotFound();
        $this->signIn($owner)->post('/events/'.$event->id.'/cancel')->assertRedirect('/dashboard');
        $this->get('/events/'.$event->id)->assertNotFound();
        $expired = $this->eventFor($owner, ['delete_at' => now()->subSecond()]);
        $this->get('/events/'.$expired->id.'/edit')->assertNotFound();
    }
}
