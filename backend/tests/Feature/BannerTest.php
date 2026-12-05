<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Fitur Banner Slider: Main Slider & Special Promotion (admin + API). */
class BannerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Pengaman: tes ini hanya boleh berjalan di database tes (sqlite), bukan dbmaxmede.
        $this->assertSame('sqlite', DB::connection()->getDriverName(), 'Jalankan "php artisan config:clear" sebelum tes.');

        Storage::fake('public');
    }

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role, 'is_active' => true]);
    }

    private function slideData(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Kacang pilihan untuk camilan sehat',
            'highlight' => 'camilan sehat',
            'tag' => 'Hidup sehat',
            'badge' => 'Baru',
            'subtitle' => 'tidak dipakai di main',
            'description' => 'Almond dan mede premium',
            'button_text' => 'Belanja',
            'link_url' => '/shop?category=mede',
            'text_theme' => 'dark',
            'sort_order' => 1,
            'is_active' => '1',
            'image' => UploadedFile::fake()->image('slide.jpg', 1155, 670),
        ], $overrides);
    }

    public function test_admin_can_create_toggle_update_and_delete_a_main_slide(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)->get('/admin/banners/main')
            ->assertOk()->assertSee('Main Slider')->assertSee('Special Promotion');

        $this->actingAs($admin)->get('/admin/banners/main/create')
            ->assertOk()->assertSee('Nama Slide')->assertDontSee('Kata Disorot')->assertDontSee('name="description"', false)->assertDontSee('name="tag"', false)->assertSee('1155 × 670 px');
        $this->actingAs($admin)->get('/admin/banners/promo/create')
            ->assertOk()->assertSee('Sub Judul')->assertDontSee('Kata Disorot')->assertSee('name="description"', false);

        $this->actingAs($admin)->post('/admin/banners/main', $this->slideData())
            ->assertRedirect('/admin/banners/main');

        $banner = Banner::firstOrFail();
        $this->actingAs($admin)->get("/admin/banners/{$banner->id}/edit")
            ->assertOk()->assertSee('Edit Slide')->assertSee('camilan sehat');
        $this->actingAs($admin)->get('/admin/banners/main')
            ->assertOk()->assertSee('Kacang pilihan untuk camilan sehat')->assertSee('Tayang');
        $this->assertSame('main', $banner->type);
        // Main Slider tidak menampilkan judul/teks kecil/label/kata disorot: kolom yang tak dipakai dikosongkan
        $this->assertNull($banner->subtitle);
        $this->assertNull($banner->tag);
        $this->assertNull($banner->badge);
        $this->assertNull($banner->highlight);
        $this->assertNull($banner->description);
        Storage::disk('public')->assertExists($banner->image);

        // Tampil di API frontend
        $this->getJson('/api/v1/banners')
            ->assertOk()
            ->assertJsonPath('data.main.0.title', 'Kacang pilihan untuk camilan sehat')
            ->assertJsonPath('data.main.0.highlight', null)
            ->assertJsonPath('data.main.0.link_url', '/shop?category=mede')
            ->assertJsonCount(0, 'data.promo');

        // Nonaktifkan -> hilang dari API
        $this->actingAs($admin)->patch("/admin/banners/{$banner->id}/toggle")->assertRedirect();
        $this->assertFalse($banner->fresh()->is_active);
        $this->getJson('/api/v1/banners')->assertJsonCount(0, 'data.main');

        // Ganti gambar -> gambar lama dihapus
        $oldImage = $banner->image;
        $this->actingAs($admin)->put("/admin/banners/{$banner->id}", $this->slideData([
            'title' => 'Judul baru',
            'image' => UploadedFile::fake()->image('baru.jpg', 1155, 670),
        ]))->assertRedirect('/admin/banners/main');
        $banner->refresh();
        $this->assertSame('Judul baru', $banner->title);
        Storage::disk('public')->assertMissing($oldImage);
        Storage::disk('public')->assertExists($banner->image);

        // Edit tanpa gambar baru -> gambar tetap
        $this->actingAs($admin)->put("/admin/banners/{$banner->id}", $this->slideData(['image' => null]))->assertRedirect();
        Storage::disk('public')->assertExists($banner->fresh()->image);

        // Hapus -> data & gambar hilang
        $image = $banner->fresh()->image;
        $this->actingAs($admin)->delete("/admin/banners/{$banner->id}")->assertRedirect();
        $this->assertDatabaseCount('banners', 0);
        Storage::disk('public')->assertMissing($image);
    }

    public function test_promo_slide_keeps_subtitle_and_drops_main_only_fields(): void
    {
        $this->actingAs($this->user('admin'))->post('/admin/banners/promo', $this->slideData(['subtitle' => 'Harga Spesial']))
            ->assertRedirect('/admin/banners/promo');

        $banner = Banner::firstOrFail();
        $this->assertSame('promo', $banner->type);
        $this->assertSame('Harga Spesial', $banner->subtitle);
        $this->assertNull($banner->tag);
        $this->assertNull($banner->badge);
        $this->assertNull($banner->highlight);

        $this->getJson('/api/v1/banners')
            ->assertJsonPath('data.promo.0.subtitle', 'Harga Spesial')
            ->assertJsonPath('data.promo.0.description', 'Almond dan mede premium');
    }

    public function test_validation_rejects_missing_image_bad_link_and_bad_period(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)->post('/admin/banners/main', $this->slideData(['image' => null]))
            ->assertSessionHasErrors('image');
        $this->actingAs($admin)->post('/admin/banners/main', $this->slideData(['link_url' => 'shop']))
            ->assertSessionHasErrors('link_url');
        $this->actingAs($admin)->post('/admin/banners/main', $this->slideData(['link_url' => 'javascript:alert(1)']))
            ->assertSessionHasErrors('link_url');
        $this->actingAs($admin)->post('/admin/banners/main', $this->slideData(['starts_at' => '2026-12-10 10:00', 'ends_at' => '2026-12-01 10:00']))
            ->assertSessionHasErrors('ends_at');
        $this->actingAs($admin)->post('/admin/banners/main', $this->slideData([
            'image' => UploadedFile::fake()->create('virus.pdf', 10, 'application/pdf'),
        ]))->assertSessionHasErrors('image');

        $this->assertDatabaseCount('banners', 0);

        // Link luar https tetap boleh
        $this->actingAs($admin)->post('/admin/banners/main', $this->slideData(['link_url' => 'https://wa.me/628123']))
            ->assertSessionHasNoErrors();
    }

    public function test_api_only_shows_live_slides_in_order(): void
    {
        $make = fn (array $attrs) => Banner::create($attrs + ['type' => 'main', 'title' => 'x', 'image' => 'banners/x.jpg', 'is_active' => true]);
        $make(['title' => 'Kedua', 'sort_order' => 2]);
        $make(['title' => 'Pertama', 'sort_order' => 1]);
        $make(['title' => 'Terjadwal', 'starts_at' => now()->addDay()]);
        $make(['title' => 'Berakhir', 'ends_at' => now()->subDay()]);
        $make(['title' => 'Nonaktif', 'is_active' => false]);
        $make(['title' => 'Dalam periode', 'sort_order' => 3, 'starts_at' => now()->subDay(), 'ends_at' => now()->addDay()]);

        $titles = collect($this->getJson('/api/v1/banners')->assertOk()->json('data.main'))->pluck('title')->all();
        $this->assertSame(['Pertama', 'Kedua', 'Dalam periode'], $titles);
    }

    public function test_staff_can_manage_banners_but_customers_and_guests_cannot(): void
    {
        $this->actingAs($this->user('staff'))->get('/admin/banners/promo')->assertOk();

        $this->actingAs($this->user('customer'))->get('/admin/banners/main')->assertRedirect();
        $this->assertDatabaseCount('banners', 0);

        auth()->logout();
        $this->get('/admin/banners/main')->assertRedirect('/admin/login');
        $this->post('/admin/banners/main', $this->slideData())->assertRedirect('/admin/login');
        $this->assertDatabaseCount('banners', 0);
    }

    public function test_unknown_banner_type_returns_404(): void
    {
        $this->actingAs($this->user('admin'))->get('/admin/banners/sidebar')->assertNotFound();
    }
}
