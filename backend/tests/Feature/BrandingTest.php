<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Halaman admin tampil dengan nama & logo Max Mede, tanpa sisa nama template "Fastkart". */
class BrandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_pages_show_max_mede_branding(): void
    {
        $this->assertSame('sqlite', DB::connection()->getDriverName(), 'Jalankan "php artisan config:clear" sebelum tes.');
        Setting::put(['store_name' => 'Max Mede']);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        // Dashboard tidak ikut: grafiknya memakai DATE_FORMAT (khusus MySQL), tidak tersedia di SQLite tes
        foreach (['/admin/categories', '/admin/products', '/admin/orders', '/admin/banners/main', '/admin/settings'] as $url) {
            $html = $this->actingAs($admin)->get($url)->assertOk()->getContent();

            $this->assertStringContainsString('logo/maxmede-white.png', $html, "$url: logo sidebar");
            $this->assertStringContainsString('favicon-maxmede.png', $html, "$url: favicon");
            $this->assertStringContainsString('Max Mede Admin</title>', $html, "$url: judul tab");
            $this->assertDoesNotMatchRegularExpression('/fastkart/i', $html, "$url: masih ada Fastkart");
            $this->assertDoesNotMatchRegularExpression('/\bMaxmede\b/', $html, "$url: masih ada Maxmede");
        }

        $this->get('/admin/login')->assertRedirect(); // sudah login
        auth()->logout();
        $this->get('/admin/login')->assertOk()->assertSee('logo/maxmede.png')->assertSee('Selamat datang di Max Mede');
    }
}
