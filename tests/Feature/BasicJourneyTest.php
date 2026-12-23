<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Gift;
use App\Models\Outbox;
use App\Models\User;
use App\Notifications\EventMessage;
use App\Notifications\InvitationCode;
use App\Services\EventLifecycleService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

class BasicJourneyTest extends AccessTestCase
{
    public function test_basic_organizer_guest_reservation_and_closure_journey(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $guest = User::factory()->create();
        $this->signIn($owner)->post('/events', ['title' => 'Celebración de prueba', 'timezone' => 'America/Santiago', 'local_start' => now()->addDays(5)->format('Y-m-d\TH:i'), 'location' => 'Lugar privado', 'capacity' => 10, 'allow_companions' => true, 'reminder_hours' => 24])->assertRedirect();
        $event = Event::firstOrFail();
        $base = '/events/'.$event->id;
        $this->post($base.'/publish')->assertRedirect();
        $this->post($base.'/cover', ['image' => UploadedFile::fake()->image('cover.png', 32, 32)])->assertRedirect();
        $image = $event->fresh()->cover_key;
        Storage::disk('local')->assertExists($image);
        $this->post($base.'/gifts', ['title' => 'Paquetes', 'category' => 'pañales', 'unit' => 'paquete', 'requested_qty' => '10', 'position' => 0, 'priority' => 'normal', 'active' => '1'])->assertRedirect();
        $gift = Gift::firstOrFail();
        $this->assertSame(10, $gift->requested_qty);
        $this->post($base.'/invitations', ['email' => $guest->email])->assertRedirect();
        $token = '';
        Notification::assertSentOnDemand(EventMessage::class, function ($n) use (&$token) {
            $token = basename($n->url);

            return true;
        });
        $this->signIn($guest)->post('/invitations/'.$token.'/challenge')->assertRedirect();
        $code = '';
        Notification::assertSentOnDemand(InvitationCode::class, function ($n) use (&$code) {
            $code = $n->code;

            return true;
        });
        $this->post('/invitations/'.$token.'/verify', ['code' => $code])->assertRedirect($base);
        $this->post($base.'/rsvp', ['status' => 'confirmed', 'companions' => 1])->assertRedirect();
        $this->post($base.'/gifts/'.$gift->id.'/reserve', ['quantity' => 3, 'previous' => 0])->assertRedirect();
        $this->get($base.'/cover')->assertOk();
        $this->signIn($owner)->get($base)->assertOk()->assertDontSee($guest->email);
        $event->refresh()->forceFill(['delete_at' => now()->subMinute()])->save();
        app(EventLifecycleService::class)->run();
        $this->assertNull($event->fresh());
        Storage::disk('local')->assertMissing($image);
        $this->assertSame(2, Outbox::where('status', 'sent')->count());
        $this->assertNotNull($guest->fresh());
    }
}
