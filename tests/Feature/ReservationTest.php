<?php

namespace Tests\Feature;

use App\Models\Gift;
use App\Models\Membership;
use App\Models\User;

class ReservationTest extends AccessTestCase
{
    public function test_reservations_cannot_exceed_requested_and_can_be_released(): void
    {
        $owner = User::factory()->create();
        $guest = User::factory()->create();
        $event = $this->eventFor($owner);
        Membership::create(['event_id' => (string) $event->id, 'user_id' => (string) $guest->id, 'verified_at' => now()]);
        $gift = Gift::create(['event_id' => (string) $event->id, 'title' => 'Pañales', 'requested_qty' => 10]);
        $url = '/events/'.$event->id.'/gifts/'.$gift->id.'/reserve';
        $this->signIn($guest)->post($url, ['quantity' => 5, 'previous' => 0])->assertRedirect();
        $this->assertSame(5, $gift->fresh()->reserved_qty);
        $this->post($url, ['quantity' => 11, 'previous' => 5])->assertSessionHasErrors('quantity');
        $this->post($url, ['quantity' => 0, 'previous' => 5])->assertRedirect();
        $this->assertSame(0, $gift->fresh()->reserved_qty);
    }
}
