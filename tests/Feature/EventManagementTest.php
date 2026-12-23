<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;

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
        $this->signIn(User::factory()->create())->get('/events/'.$event->id.'/edit')->assertNotFound();
        $this->signIn($owner)->post('/events/'.$event->id.'/cancel')->assertRedirect('/dashboard');
        $this->get('/events/'.$event->id)->assertNotFound();
        $expired = $this->eventFor($owner, ['delete_at' => now()->subSecond()]);
        $this->get('/events/'.$expired->id.'/edit')->assertNotFound();
    }
}
