<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Meta Open Graph untuk pratinjau link webstore di WhatsApp / Facebook. */
class ShareLinkMetaTest extends TestCase
{
    use RefreshDatabase;

    private string $index;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName(), 'Jalankan "php artisan config:clear" sebelum tes.');
        Storage::fake('public');
        $this->index = tempnam(sys_get_temp_dir(), 'idx');
        file_put_contents($this->index, "<html><head>\n<title>Max Mede</title>\n<!-- share-meta -->\n<meta property=\"og:title\" content=\"bawaan\" />\n<!-- /share-meta -->\n</head><body><div id=\"root\"></div></body></html>");
        config(['app.frontend_index' => $this->index, 'app.frontend_url' => 'https://maxmede.com']);
        Setting::put(['store_name' => 'Max Mede', 'store_tagline' => 'Rajanya kacang']);
    }

    protected function tearDown(): void
    {
        @unlink($this->index);
        parent::tearDown();
    }

    public function test_product_page_has_title_price_description_and_jpeg_image(): void
    {
        $thumb = UploadedFile::fake()->image('mede.png', 1600, 1600)->store('products', 'public');
        Product::create(['name' => 'Mede Mentah SP2 1 Kg', 'slug' => 'mede-mentah-sp2-1-kg', 'sku' => 'ECM.000.064', 'price' => 114363, 'sale_price' => 48033,
            'short_description' => "<p>Kacang Mede <b>Pecahan</b> SP2\nkualitas impor</p>", 'thumbnail' => $thumb, 'stock' => 5, 'status' => 'published']);

        $html = $this->get('/_storefront/product/mede-mentah-sp2-1-kg')->assertOk()
            ->assertHeader('Content-Type', 'text/html; charset=UTF-8')
            ->assertCookieMissing(config('session.cookie'))
            ->getContent();

        $this->assertStringContainsString('<title>Mede Mentah SP2 1 Kg | Max Mede</title>', $html);
        $this->assertStringContainsString('<meta property="og:title" content="Mede Mentah SP2 1 Kg | Max Mede" />', $html);
        $this->assertStringContainsString('content="Rp 48.033 (hemat 58%) - Kacang Mede Pecahan SP2 kualitas impor"', $html);
        $this->assertStringContainsString('<meta property="og:url" content="https://maxmede.com/product/mede-mentah-sp2-1-kg" />', $html);
        $this->assertStringContainsString('<meta property="og:type" content="product" />', $html);
        $this->assertStringContainsString('<meta property="product:price:amount" content="48033" />', $html);
        $this->assertStringNotContainsString('bawaan', $html); // blok bawaan diganti, tidak dobel
        $this->assertSame(1, substr_count($html, 'property="og:title"'));
        $this->assertStringContainsString('<div id="root"></div>', $html);

        // gambar dikonversi ke JPG, lebar maks 1200
        preg_match('#property="og:image" content="([^"]+)"#', $html, $m);
        $this->assertStringEndsWith('.jpg', $m[1]);
        $file = 'share/'.basename($m[1]);
        Storage::disk('public')->assertExists($file);
        $this->assertSame([1200, 1200], array_slice(getimagesize(Storage::disk('public')->path($file)), 0, 2));
        $this->assertStringContainsString('<meta property="og:image:width" content="1200" />', $html);
    }

    public function test_home_uses_settings_and_unknown_or_draft_pages_fall_back(): void
    {
        $html = $this->get('/_storefront')->assertOk()->getContent();
        $this->assertStringContainsString('<title>Max Mede - Rajanya kacang</title>', $html);
        $this->assertStringContainsString('<meta property="og:url" content="https://maxmede.com/" />', $html);
        $this->assertStringContainsString('Belanja kacang mede', $html);

        Setting::put(['seo_description' => 'Kacang & camilan sehat "premium"', 'seo_image' => UploadedFile::fake()->image('og.png', 1200, 630)->store('settings', 'public')]);
        $html = $this->get('/_storefront/')->getContent();
        $this->assertStringContainsString('<meta property="og:description" content="Kacang &amp; camilan sehat &quot;premium&quot;" />', $html);
        $this->assertStringContainsString('<meta property="og:image:height" content="630" />', $html);

        Product::create(['name' => 'Rahasia', 'slug' => 'rahasia', 'sku' => 'RHS', 'price' => 1, 'stock' => 1, 'status' => 'draft']);
        $this->get('/_storefront/product/rahasia')->assertOk()->assertSee('<title>Max Mede - Rajanya kacang</title>', false)->assertDontSee('Rahasia');
        $this->get('/_storefront/shop?q=almond')->assertSee('<title>Hasil pencarian &quot;almond&quot; | Max Mede</title>', false);
        $this->get('/_storefront/tidak/ada')->assertOk()->assertSee('<div id="root"></div>', false);
    }

    public function test_admin_can_set_share_description_and_image(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->actingAs($admin)->put('/admin/settings', [
            'store_name' => 'Max Mede', 'currency' => 'IDR', 'seo_description' => 'Deskripsi share',
            'seo_image' => UploadedFile::fake()->image('og.jpg', 1200, 630),
        ])->assertSessionHasNoErrors();
        $first = Setting::get('seo_image');
        Storage::disk('public')->assertExists($first);
        $this->assertSame('Deskripsi share', Setting::get('seo_description'));
        $this->actingAs($admin)->get('/admin/settings')->assertSee('Tampilan Share Link');

        // Ganti gambar: file lama dihapus; centang hapus: kosong
        $this->actingAs($admin)->put('/admin/settings', ['store_name' => 'Max Mede', 'currency' => 'IDR',
            'seo_image' => UploadedFile::fake()->image('og2.jpg', 1200, 630)])->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($first);
        $this->actingAs($admin)->put('/admin/settings', ['store_name' => 'Max Mede', 'currency' => 'IDR', 'seo_remove_image' => '1']);
        $this->assertNull(Setting::get('seo_image'));

        $this->actingAs($admin)->put('/admin/settings', ['store_name' => 'Max Mede', 'currency' => 'IDR',
            'seo_image' => UploadedFile::fake()->create('virus.pdf', 10, 'application/pdf')])->assertSessionHasErrors('seo_image');
    }
}
