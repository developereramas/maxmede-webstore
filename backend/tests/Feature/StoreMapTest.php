<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Google Maps di halaman Kontak: diisi dari Pengaturan Toko, atau otomatis dari alamat. */
class StoreMapTest extends TestCase
{
    use RefreshDatabase;

    private const EMBED = 'https://www.google.com/maps/embed?pb=!1m18!1m12!3d-6.2!2d106.6';

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName(), 'Jalankan "php artisan config:clear" sebelum tes.');
    }

    private function save(array $extra)
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        return $this->actingAs($admin)->put('/admin/settings', $extra + [
            'store_name' => 'Max Mede', 'currency' => 'IDR', 'store_address' => 'Jl. H. Daman Timblek No.17, Serpong Utara',
        ]);
    }

    public function test_iframe_code_is_saved_as_embed_url_and_sent_to_frontend(): void
    {
        $this->save(['store_map_embed' => '<iframe src="'.self::EMBED.'" width="600" height="450" style="border:0;" allowfullscreen="" loading="lazy"></iframe>'])
            ->assertSessionHasNoErrors();
        $this->assertSame(self::EMBED, Setting::get('store_map_embed'));

        $this->getJson('/api/v1/settings')->assertOk()
            ->assertJsonPath('data.store_map_embed', self::EMBED)
            ->assertJsonPath('data.store_map_link', 'https://www.google.com/maps/search/?api=1&query='.rawurlencode('Jl. H. Daman Timblek No.17, Serpong Utara'));

        $admin = User::where('role', 'admin')->first();
        $this->actingAs($admin)->get('/admin/settings')->assertOk()->assertSee('Google Maps')->assertSee('title="Pratinjau peta"', false);
    }

    public function test_plain_embed_url_is_accepted_and_other_links_are_rejected(): void
    {
        $this->save(['store_map_embed' => self::EMBED])->assertSessionHasNoErrors();
        $this->assertSame(self::EMBED, Setting::get('store_map_embed'));

        $this->save(['store_map_embed' => 'https://maps.app.goo.gl/abc123'])->assertSessionHasErrors('store_map_embed');
        $this->save(['store_map_embed' => '<iframe src="https://evil.example/maps/embed?x"></iframe>'])->assertSessionHasErrors('store_map_embed');
        $this->save(['store_map_embed' => 'javascript:alert(1)'])->assertSessionHasErrors('store_map_embed');
        $this->assertSame(self::EMBED, Setting::get('store_map_embed'));
    }

    public function test_empty_map_falls_back_to_store_address(): void
    {
        $this->save(['store_map_embed' => ''])->assertSessionHasNoErrors();

        $this->getJson('/api/v1/settings')
            ->assertJsonPath('data.store_map_embed', 'https://www.google.com/maps?q='.rawurlencode('Jl. H. Daman Timblek No.17, Serpong Utara').'&output=embed');
    }
}
