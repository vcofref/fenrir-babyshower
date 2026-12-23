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
    public function test_metadata_fallbacks_and_interactive_pages_are_identified(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://shop.test/fallback' => Http::response(gzencode('<script type="application/ld+json">{"@type":"https://schema.org/ProductGroup","name":"","description":""}</script><meta property="og:title" content="Bañera bebé"><meta name="twitter:description" content="Con cariño para el bebé">'), 200, ['Content-Type' => 'text/html', 'Content-Encoding' => 'gzip']),
            'https://shop.test/microdata' => Http::response(mb_convert_encoding('<main itemscope itemtype="https://schema.org/Product"><h1 itemprop="name">Pañales suaves</h1><div itemprop="description">Talla recién nacido</div></main>', 'ISO-8859-1', 'UTF-8'), 200, ['Content-Type' => 'text/html; charset=ISO-8859-1']),
            'https://shop.test/interactive' => Http::response('<html><head><title>Mercado Libre</title></head><body><script>window.location = "/access";</script></body></html>', 200, ['Content-Type' => 'text/html']),
        ]);
        $fallback = $this->links()->preview('https://shop.test/fallback');
        $this->assertSame('Bañera bebé', $fallback['title']);
        $this->assertSame('Con cariño para el bebé', $fallback['description']);
        $microdata = $this->links()->preview('https://shop.test/microdata');
        $this->assertSame('Pañales suaves', $microdata['title']);
        $this->assertSame('Talla recién nacido', $microdata['description']);
        $interactive = $this->links()->preview('https://shop.test/interactive');
        $this->assertSame('', $interactive['title']);
        $this->assertSame('interactive_page', $interactive['reason']);
    }

    public function test_shopify_public_api_preserves_selected_variant_and_webp_image(): void
    {
        $this->assertTrue(function_exists('imagewebp'), 'PHP must support WebP.');
        $image = imagecreatetruecolor(20, 20);
        ob_start();
        imagewebp($image);
        $bytes = ob_get_clean();
        imagedestroy($image);
        Http::preventStrayRequests();
        Http::fake([
            'https://shop.test/products/dummy?variant=42' => Http::response('<script>Shopify.shop="shop.test";</script><h1>Chupete</h1>', 200, ['Content-Type' => 'text/html']),
            'https://shop.test/products/dummy?variant=43' => Http::response('<script>Shopify.shop="shop.test";</script><h1>Chupete</h1>', 200, ['Content-Type' => 'text/html']),
            'https://shop.test/products/dummy.js' => Http::sequence()->push(['title' => 'Chupete bebé', 'description' => '<p>Suave para tu bebé</p>', 'variants' => [['id' => 42, 'title' => 'Verde', 'featured_image' => ['src' => 'https://shop.test/green.webp']]]], 200, ['Content-Type' => 'application/json'])->push('', 429, ['Retry-After' => '120']),
            'https://shop.test/green.webp' => Http::response($bytes, 200, ['Content-Type' => 'image/webp']),
        ]);
        $result = $this->links()->preview('https://shop.test/products/dummy?variant=42');
        $this->assertSame('Chupete bebé - Verde', $result['title']);
        $this->assertSame('Suave para tu bebé', $result['description']);
        $this->assertSame('shopify', $result['source']);
        $this->assertStringStartsWith('data:image/jpeg;base64,', $result['image_data']);
        $this->assertSame($result, $this->links()->preview('https://shop.test/products/dummy?variant=42'));
        Http::assertSentCount(3);
        $partial = $this->links()->preview('https://shop.test/products/dummy?variant=43');
        $this->assertSame('Chupete', $partial['title']);
        $this->assertNull($partial['image_data']);
        $this->assertStringContainsString('pausa', $partial['message']);
        Http::assertSentCount(5);
    }

    public function test_rate_limit_stops_further_requests_and_reports_the_real_reason(): void
    {
        $owner = User::factory()->create();
        $event = $this->eventFor($owner);
        $this->app->instance(GiftLinkService::class, $this->links());
        Http::preventStrayRequests();
        Http::fake(['https://shop.test/products/blocked?variant=42' => Http::response('', 429, ['Retry-After' => '120'])]);
        $this->signIn($owner);
        for ($i = 0; $i < 2; $i++) {
            $this->postJson('/events/'.$event->id.'/gift-preview', ['url' => 'https://shop.test/products/blocked?variant=42'])
                ->assertOk()->assertJsonPath('reason', 'rate_limited')->assertJsonPath('image_data', null);
        }
        Http::assertSentCount(1);
    }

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
