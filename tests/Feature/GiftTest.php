<?php

namespace Tests\Feature;

use App\Models\Gift;
use App\Models\User;

class GiftTest extends AccessTestCase
{
    public function test_owner_can_add_gift_and_guest_cannot_edit(): void
    {
        $owner = User::factory()->create();
        $event = $this->eventFor($owner);
        $data = ['title' => 'Pañales', 'category' => 'pañales', 'unit' => 'paquete', 'requested_qty' => 10, 'priority' => 'normal', 'position' => 0, 'active' => true];
        $this->signIn($owner)->post('/events/'.$event->id.'/gifts', $data)->assertRedirect();
        $this->assertSame(10, Gift::firstOrFail()->requested_qty);
        $this->signIn(User::factory()->create())->post('/events/'.$event->id.'/gifts', $data)->assertNotFound();
    }
}
