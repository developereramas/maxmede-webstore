<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Pesan promosi pojok kiri atas header webstore. */
class AnnouncementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName(), 'Jalankan "php artisan config:clear" sebelum tes.');
        Announcement::query()->delete(); // pesan awal dari migration
    }

    public function test_api_returns_only_live_messages_in_order(): void
    {
        Announcement::create(['message' => 'Kedua', 'sort_order' => 2, 'link_url' => '/shop?on_sale=1', 'link_text' => 'Lihat promo']);
        Announcement::create(['message' => 'Pertama', 'highlight' => 'Promo 12.12!', 'sort_order' => 1]);
        Announcement::create(['message' => 'Nonaktif', 'is_active' => false]);
        Announcement::create(['message' => 'Terjadwal', 'starts_at' => now()->addDay()]);
        Announcement::create(['message' => 'Berakhir', 'ends_at' => now()->subMinute()]);

        $this->getJson('/api/v1/announcements')->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.message', 'Pertama')
            ->assertJsonPath('data.0.highlight', 'Promo 12.12!')
            ->assertJsonPath('data.1.link_url', '/shop?on_sale=1')
            ->assertJsonPath('data.1.link_text', 'Lihat promo')
            ->assertJsonMissingPath('data.0.sort_order');
    }

    public function test_staff_can_manage_messages(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($admin)->get('/admin/announcements')->assertOk()->assertSee('Pesan Promosi Header');
        $this->actingAs($admin)->get('/admin/announcements/create')->assertOk()->assertSee('Pratinjau di header webstore');

        $this->actingAs($admin)->post('/admin/announcements', [
            'highlight' => 'Flash Sale!', 'message' => 'Diskon s/d 50%', 'link_url' => '/flash-sale', 'link_text' => 'Serbu',
            'sort_order' => 1, 'is_active' => '1',
        ])->assertRedirect('/admin/announcements');
        $a = Announcement::firstOrFail();
        $this->assertTrue($a->is_active);
        $this->actingAs($admin)->get('/admin/announcements')->assertSee('Diskon s/d 50%')->assertSee('Tayang');

        // Link dikosongkan -> teks ajakan ikut dikosongkan
        $this->actingAs($admin)->put("/admin/announcements/{$a->id}", ['message' => 'Tanpa link', 'link_url' => '', 'link_text' => 'Serbu', 'is_active' => '1'])
            ->assertRedirect('/admin/announcements');
        $this->assertNull($a->fresh()->link_text);

        $this->actingAs($admin)->patch("/admin/announcements/{$a->id}/toggle");
        $this->assertFalse($a->fresh()->is_active);

        $this->actingAs($admin)->post('/admin/announcements', ['message' => '', 'link_url' => 'javascript:alert(1)',
            'starts_at' => '2026-12-10 10:00', 'ends_at' => '2026-12-09 10:00'])
            ->assertSessionHasErrors(['message', 'link_url', 'ends_at']);

        $this->actingAs($admin)->delete("/admin/announcements/{$a->id}");
        $this->assertSame(0, Announcement::count());
    }
}
