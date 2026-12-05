<?php

namespace Tests\Feature;

use App\Models\Recipe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Menu "Receipt": upload video resep (admin) + API untuk posisi Special Promotion. */
class RecipeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName(), 'Jalankan "php artisan config:clear" sebelum tes.');
        Storage::fake('public');
    }

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role, 'is_active' => true]);
    }

    private function video(string $name = 'resep.mp4', int $kb = 2048): UploadedFile
    {
        return UploadedFile::fake()->create($name, $kb, 'video/mp4');
    }

    private function data(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Rendang Kacang Mede',
            'description' => 'Bahan: mede 200 g, santan.',
            'video' => $this->video(),
            'poster' => UploadedFile::fake()->image('sampul.jpg', 600, 800),
            'button_text' => 'Beli Bahannya',
            'link_url' => '/shop?category=mede',
            'sort_order' => 1,
            'is_active' => '1',
        ], $overrides);
    }

    public function test_admin_can_upload_toggle_replace_and_delete_a_recipe_video(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)->get('/admin/recipes')->assertOk()->assertSee('Receipt')->assertSee('Belum ada video resep');
        $this->actingAs($admin)->get('/admin/recipes/create')->assertOk()->assertSee('Tambah Video Resep')->assertSee('name="video"', false);

        $this->actingAs($admin)->post('/admin/recipes', $this->data())->assertRedirect('/admin/recipes');

        $recipe = Recipe::firstOrFail();
        $disk = Storage::disk('public');
        $disk->assertExists($recipe->video);
        $disk->assertExists($recipe->poster);
        $this->assertStringStartsWith('recipes/videos/', $recipe->video);

        $this->actingAs($admin)->get('/admin/recipes')->assertOk()->assertSee('Rendang Kacang Mede')->assertSee('Tayang');
        $this->actingAs($admin)->get("/admin/recipes/{$recipe->id}/edit")->assertOk()->assertSee('Edit Video Resep')->assertSee('Hapus gambar sampul');

        $this->getJson('/api/v1/recipes')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Rendang Kacang Mede')
            ->assertJsonPath('data.0.button_text', 'Beli Bahannya')
            ->assertJsonPath('data.0.video', asset('storage/'.$recipe->video));

        // Nonaktif -> hilang dari API
        $this->actingAs($admin)->patch("/admin/recipes/{$recipe->id}/toggle")->assertRedirect();
        $this->assertFalse($recipe->fresh()->is_active);
        $this->getJson('/api/v1/recipes')->assertJsonCount(0, 'data');

        // Ganti video -> video lama dihapus, poster tetap
        $oldVideo = $recipe->video;
        $poster = $recipe->poster;
        $this->actingAs($admin)->put("/admin/recipes/{$recipe->id}", $this->data(['video' => $this->video('baru.mp4'), 'poster' => null]))
            ->assertRedirect('/admin/recipes');
        $recipe->refresh();
        $disk->assertMissing($oldVideo);
        $disk->assertExists($recipe->video);
        $this->assertSame($poster, $recipe->poster);

        // Edit tanpa file baru -> video tetap; hapus sampul
        $this->actingAs($admin)->put("/admin/recipes/{$recipe->id}", $this->data(['video' => null, 'poster' => null, 'remove_poster' => '1']))
            ->assertSessionHasNoErrors();
        $recipe->refresh();
        $disk->assertExists($recipe->video);
        $this->assertNull($recipe->poster);
        $disk->assertMissing($poster);

        // Hapus -> data & file hilang
        $video = $recipe->video;
        $this->actingAs($admin)->delete("/admin/recipes/{$recipe->id}")->assertRedirect();
        $this->assertDatabaseCount('recipes', 0);
        $disk->assertMissing($video);
    }

    public function test_validation_rejects_missing_or_wrong_video_and_bad_link(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)->post('/admin/recipes', $this->data(['video' => null]))->assertSessionHasErrors('video');
        $this->actingAs($admin)->post('/admin/recipes', $this->data(['video' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')]))
            ->assertSessionHasErrors('video');
        $this->actingAs($admin)->post('/admin/recipes', $this->data(['video' => $this->video('besar.mp4', Recipe::MAX_VIDEO_KB + 1)]))
            ->assertSessionHasErrors('video');
        $this->actingAs($admin)->post('/admin/recipes', $this->data(['link_url' => 'javascript:alert(1)']))->assertSessionHasErrors('link_url');
        $this->actingAs($admin)->post('/admin/recipes', $this->data(['title' => '']))->assertSessionHasErrors('title');
        $this->assertDatabaseCount('recipes', 0);

        // WEBM & MOV diterima, sampul opsional
        $this->actingAs($admin)->post('/admin/recipes', $this->data(['video' => UploadedFile::fake()->create('a.webm', 100, 'video/webm'), 'poster' => null]))
            ->assertSessionHasNoErrors();
        $this->actingAs($admin)->post('/admin/recipes', $this->data(['video' => UploadedFile::fake()->create('a.mov', 100, 'video/quicktime')]))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseCount('recipes', 2);
    }

    public function test_api_lists_active_recipes_in_order(): void
    {
        $make = fn (array $a) => Recipe::create($a + ['video' => 'recipes/videos/x.mp4', 'is_active' => true]);
        $make(['title' => 'Kedua', 'sort_order' => 2]);
        $make(['title' => 'Pertama', 'sort_order' => 1]);
        $make(['title' => 'Nonaktif', 'sort_order' => 0, 'is_active' => false]);

        $this->getJson('/api/v1/recipes')->assertOk()
            ->assertJsonPath('data.0.title', 'Pertama')
            ->assertJsonPath('data.1.title', 'Kedua')
            ->assertJsonPath('data.0.poster', null)
            ->assertJsonCount(2, 'data');
    }

    public function test_staff_can_manage_but_customers_and_guests_cannot(): void
    {
        $this->actingAs($this->user('staff'))->get('/admin/recipes')->assertOk();
        $this->actingAs($this->user('customer'))->get('/admin/recipes')->assertRedirect();

        auth()->logout();
        $this->get('/admin/recipes')->assertRedirect('/admin/login');
        $this->post('/admin/recipes', $this->data())->assertRedirect('/admin/login');
        $this->assertDatabaseCount('recipes', 0);
    }
}
