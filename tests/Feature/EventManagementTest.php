<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Invitation;
use App\Models\User;
use App\Services\InvitationService;

class EventManagementTest extends AccessTestCase
{
    public function test_event_story_uses_selected_timezone_and_optional_estimate(): void
    {
        $this->signIn(User::factory()->create());
        $data = ['title' => 'Baby shower de Emilia', 'baby_name' => 'Emilia Muñoz', 'baby_sex' => 'girl',
            'local_start' => now()->addDays(8)->format('Y-m-d').'T12:00', 'timezone' => 'Europe/Madrid',
            'location' => 'Casa de la abuelita, Ñuñoa', 'estimated_guests' => 25, 'capacity' => null,
            'description' => '¡Te esperamos con cariño!', 'instructions' => 'Avísanos al llegar.',
            'allow_companions' => true, 'reminder_hours' => 0];
        $this->post('/events', [...$data, 'baby_sex' => 'invalid'])->assertSessionHasErrors('baby_sex');
        $this->post('/events', [...$data, 'timezone' => 'unknown'])->assertSessionHasErrors('timezone');
        $this->post('/events', [...$data, 'local_start' => now()->subDay()->format('Y-m-d\TH:i')])->assertSessionHasErrors('local_start');
        $this->post('/events', $data)->assertRedirect();
        $event = Event::firstOrFail();
        $this->assertSame('Emilia Muñoz', $event->baby_name);
        $this->assertSame('girl', $event->baby_sex);
        $this->assertSame(25, $event->estimated_guests);
        $this->assertNull($event->capacity);
        $this->assertSame(0, $event->reminder_hours);
        $this->assertSame('12:00', $event->starts_at->setTimezone('Europe/Madrid')->format('H:i'));
        $this->get('/events/'.$event->id.'/edit')->assertOk()->assertInertia(fn ($page) => $page
            ->where('event.baby_name', 'Emilia Muñoz')->where('event.estimated_guests', 25));
    }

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
