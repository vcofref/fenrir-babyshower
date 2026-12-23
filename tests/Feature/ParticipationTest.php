<?php

namespace Tests\Feature;

use App\Models\Membership;
use App\Models\User;

class ParticipationTest extends AccessTestCase
{
    public function test_confirmation_without_gift_respects_capacity(): void
    {
        $owner = User::factory()->create();
        $guest = User::factory()->create();
        $event = $this->eventFor($owner, ['capacity' => 1, 'allow_companions' => true, 'expected_people' => 0]);
        Membership::create(['event_id' => (string) $event->id, 'user_id' => (string) $guest->id, 'verified_at' => now()]);
        $this->signIn($guest)->post('/events/'.$event->id.'/rsvp', ['status' => 'confirmed', 'companions' => 1])->assertStatus(422);
        $this->post('/events/'.$event->id.'/rsvp', ['status' => 'confirmed', 'companions' => 0])->assertRedirect();
        $this->assertSame(1, $event->fresh()->expected_people);
    }
}
