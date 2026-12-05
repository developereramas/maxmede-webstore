<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Section Brands di beranda & halaman brand webstore. */
class BrandPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName(), 'Jalankan "php artisan config:clear" sebelum tes.');
        Storage::fake('public');
    }

    private function product(Brand $brand, string $name, string $status = 'published'): Product
    {
        return Product::create(['brand_id' => $brand->id, 'name' => $name, 'slug' => str($name)->slug(), 'sku' => strtoupper(str($name)->slug()),
            'price' => 50000, 'stock' => 3, 'status' => $status]);
    }

    public function test_brand_detail_and_products_by_brand(): void
    {
        $mede = Brand::create(['name' => 'Max Mede', 'slug' => 'max-mede', 'logo' => UploadedFile::fake()->image('logo.png', 1200, 300)->store('brands', 'public')]);
        $other = Brand::create(['name' => 'Sachiko', 'slug' => 'sachiko']);
        Brand::create(['name' => 'Nonaktif', 'slug' => 'nonaktif', 'is_active' => false]);
        $this->product($mede, 'Mede Panggang');
        $this->product($mede, 'Mede Mentah');
        $this->product($mede, 'Mede Draft', 'draft');
        $this->product($other, 'Saus Sachiko');

        $this->getJson('/api/v1/brands/max-mede')->assertOk()
            ->assertJsonPath('data.name', 'Max Mede')
            ->assertJsonPath('data.products_count', 2)
            ->assertJsonPath('data.logo', fn ($url) => str_contains($url, '/storage/brands/'));
        $this->getJson('/api/v1/brands/nonaktif')->assertNotFound();
        $this->getJson('/api/v1/brands/tidak-ada')->assertNotFound();

        $names = collect($this->getJson('/api/v1/products?brand=max-mede')->assertOk()->json('data'))->pluck('name')->sort()->values()->all();
        $this->assertSame(['Mede Mentah', 'Mede Panggang'], $names);

        $this->getJson('/api/v1/brands')->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_brand_page_share_meta_uses_brand_logo(): void
    {
        $index = tempnam(sys_get_temp_dir(), 'idx');
        file_put_contents($index, '<html><head><title>x</title></head><body></body></html>');
        config(['app.frontend_index' => $index, 'app.frontend_url' => 'https://maxmede.com']);
        Setting::put(['store_name' => 'Max Mede']);
        $brand = Brand::create(['name' => 'Max Almond', 'slug' => 'max-almond', 'logo' => UploadedFile::fake()->image('logo.png', 1200, 300)->store('brands', 'public')]);
        $this->product($brand, 'Almond Utuh');

        $html = $this->get('/_storefront/brands/max-almond')->assertOk()->getContent();
        @unlink($index);

        $this->assertStringContainsString('<title>Max Almond | Max Mede</title>', $html);
        $this->assertStringContainsString('Belanja produk Max Almond (1 produk) di Max Mede.', $html);
        $this->assertStringContainsString('<meta property="og:url" content="https://maxmede.com/brands/max-almond" />', $html);
        $this->assertMatchesRegularExpression('#property="og:image" content="[^"]+/storage/share/[0-9a-f]{40}\.jpg"#', $html);
    }
}
