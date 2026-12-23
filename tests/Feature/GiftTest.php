<?php

namespace Tests\Feature;

use App\Models\Gift;
use App\Models\User;
use App\Services\GiftLinkService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class GiftTest extends AccessTestCase
{
    public function test_gift_list_refreshes_after_saving_and_deletion_protects_commitments(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $event = $this->eventFor($owner);
        $base = '/events/'.$event->id.'/gifts';
        $this->signIn($owner)->from('/dashboard')->post($base, ['title' => 'Primer regalo', 'requested_qty' => 2,
            'image' => UploadedFile::fake()->image('regalo.png', 20, 20)])->assertRedirect($base);
        $first = Gift::firstOrFail();
        $this->post($base, ['title' => 'Segundo regalo', 'requested_qty' => 3])->assertRedirect($base);
        $second = Gift::where('title', 'Segundo regalo')->firstOrFail();
        $this->get($base)->assertInertia(fn ($page) => $page->has('gifts', 2)->where('gifts.0.title', 'Primer regalo')->where('gifts.1.title', 'Segundo regalo'));
        $otherEvent = $this->eventFor($owner);
        $this->delete('/events/'.$otherEvent->id.'/gifts/'.$first->id)->assertNotFound();
        $this->signIn(User::factory()->create())->delete($base.'/'.$first->id)->assertNotFound();
        $this->signIn($owner);
        $second->forceFill(['reserved_qty' => 1])->save();
        $this->delete($base.'/'.$second->id)->assertSessionHasErrors('gift');
        $this->assertNotNull($second->fresh());
        $second->forceFill(['reserved_qty' => 0, 'received_qty' => 1])->save();
        $this->delete($base.'/'.$second->id)->assertSessionHasErrors('gift');
        $this->delete($base.'/'.$first->id)->assertRedirect($base);
        $this->assertNull($first->fresh());
        $this->get($base)->assertInertia(fn ($page) => $page->has('gifts', 1)->where('gifts.0.title', 'Segundo regalo'));
        $this->get($base.'/'.$first->id.'/image')->assertNotFound();
        $this->assertContains($first->image_key, $event->fresh()->asset_keys);
    }

    private function links(): GiftLinkService
    {
        return new class extends GiftLinkService
        {
            protected function addresses(string $host): array
            {
                return $host === 'internal.test' ? ['127.0.0.1'] : ['93.184.216.34'];
            }
        };
    }

    public function test_link_import_reads_product_and_reencodes_image_without_storing_a_draft(): void
    {
        Storage::fake('local');
        $image = UploadedFile::fake()->image('reference.png', 20, 20);
        Http::preventStrayRequests();
        Http::fake([
            'https://shop.test/product' => Http::response('<html><script type="application/ld+json">'.json_encode([
                '@graph' => [['@type' => 'Product', 'name' => 'Bañera bebé', 'description' => '<p>Un bañito con cariño.</p>', 'image' => '/reference.png']],
            ]).'</script></html>', 200, ['Content-Type' => 'text/html']),
            'https://shop.test/reference.png' => Http::response(file_get_contents($image->getRealPath()), 200, ['Content-Type' => 'image/png']),
        ]);
        $result = $this->links()->preview('https://shop.test/product');
        $this->assertSame('Bañera bebé', $result['title']);
        $this->assertSame('Un bañito con cariño.', $result['description']);
        $this->assertStringStartsWith('data:image/jpeg;base64,', $result['image_data']);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_link_import_blocks_private_addresses_and_redirects(): void
    {
        Http::preventStrayRequests();
        Http::fake(['https://shop.test/product' => Http::response('', 302, ['Location' => 'https://internal.test/private'])]);
        foreach (['https://internal.test/product', 'https://shop.test/product', 'https://127.0.0.1/private', 'file:///etc/passwd'] as $url) {
            try {
                $this->links()->preview($url);
                $this->fail('Unsafe target was accepted.');
            } catch (\RuntimeException) {
                $this->assertTrue(true);
            }
        }
        Http::assertSentCount(1);
    }

    public function test_owner_can_save_four_fields_and_blocked_shop_keeps_manual_entry_available(): void
    {
        $owner = User::factory()->create();
        $event = $this->eventFor($owner);
        $this->app->instance(GiftLinkService::class, $this->links());
        Http::preventStrayRequests();
        Http::fake(['https://shop.test/product' => Http::response('', 429)]);
        $this->signIn($owner)->postJson('/events/'.$event->id.'/gift-preview', ['url' => 'https://shop.test/product'])
            ->assertOk()->assertJsonPath('image_data', null)->assertJsonPath('title', '');
        $this->post('/events/'.$event->id.'/gifts', ['title' => 'Regalo sencillo', 'description' => 'Para el bebé', 'requested_qty' => 2, 'reference_url' => 'https://shop.test/product'])->assertRedirect();
        $gift = Gift::firstOrFail();
        $this->assertSame(2, $gift->requested_qty);
        $this->assertSame('https://shop.test/product', $gift->reference_url);
        $this->get('/events/'.$event->id)->assertInertia(fn ($page) => $page->where('gifts.0.reference_url', 'https://shop.test/product'));
        $this->post('/events/'.$event->id.'/gifts/'.$gift->id, ['title' => 'Regalo editado', 'description' => 'Con cariño', 'requested_qty' => 3])->assertRedirect();
        $this->assertSame(3, $gift->fresh()->requested_qty);
        $this->signIn(User::factory()->create())->postJson('/events/'.$event->id.'/gift-preview', ['url' => 'https://shop.test/product'])->assertNotFound();
    }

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
