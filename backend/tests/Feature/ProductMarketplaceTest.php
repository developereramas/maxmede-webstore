<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** URL Shopee & TikTok Shop per produk: diisi di admin, dikirim lewat API. */
class ProductMarketplaceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName(), 'Jalankan "php artisan config:clear" sebelum tes.');
    }

    private function data(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Almond Mentah Utuh 1 Kg', 'sku' => 'ALM-1KG', 'unit' => 'pcs', 'price' => 235496, 'stock' => 10,
            'status' => 'published',
            'shopee_url' => 'https://shopee.co.id/almond-mentah-utuh-i.123.456',
            'tiktok_url' => 'https://www.tiktok.com/view/product/1729',
        ], $overrides);
    }

    public function test_admin_can_set_marketplace_urls_and_api_returns_them(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($admin)->get('/admin/products/create')->assertOk()
            ->assertSee('name="shopee_url"', false)->assertSee('name="tiktok_url"', false);

        $this->actingAs($admin)->post('/admin/products', $this->data())->assertSessionHasNoErrors()->assertRedirect();
        $product = Product::firstOrFail();
        $this->assertSame('https://shopee.co.id/almond-mentah-utuh-i.123.456', $product->shopee_url);

        $this->actingAs($admin)->get("/admin/products/{$product->id}/edit")->assertOk()->assertSee('https://www.tiktok.com/view/product/1729');

        $this->getJson("/api/v1/products/{$product->slug}")->assertOk()
            ->assertJsonPath('data.shopee_url', 'https://shopee.co.id/almond-mentah-utuh-i.123.456')
            ->assertJsonPath('data.tiktok_url', 'https://www.tiktok.com/view/product/1729');
        $this->getJson('/api/v1/products')->assertJsonPath('data.0.tiktok_url', 'https://www.tiktok.com/view/product/1729');

        // Dikosongkan -> null
        $this->actingAs($admin)->put("/admin/products/{$product->id}", $this->data(['shopee_url' => '', 'tiktok_url' => '']))
            ->assertSessionHasNoErrors();
        $this->assertNull($product->fresh()->shopee_url);
        $this->getJson('/api/v1/products')->assertJsonPath('data.0.shopee_url', null);
    }

    public function test_marketplace_urls_must_be_https(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($admin)->post('/admin/products', $this->data(['shopee_url' => 'http://shopee.co.id/x']))->assertSessionHasErrors('shopee_url');
        $this->actingAs($admin)->post('/admin/products', $this->data(['tiktok_url' => 'javascript:alert(1)']))->assertSessionHasErrors('tiktok_url');
        $this->actingAs($admin)->post('/admin/products', $this->data(['tiktok_url' => 'tiktok shop']))->assertSessionHasErrors('tiktok_url');
        $this->assertDatabaseCount('products', 0);
    }
}
