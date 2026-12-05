<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\AccurateStockSync;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Sinkron stok produk dari Accurate Online (API tiruan). */
class AccurateStockTest extends TestCase
{
    use RefreshDatabase;

    private const HOST = 'https://zeus.accurate.id';

    /** stok per SKU di gudang tiruan */
    private array $stock = ['ECM.000.005' => 223, 'ECM.000.064' => 203.5];

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName(), 'Jalankan "php artisan config:clear" sebelum tes.');
        $this->app->resolving(AccurateStockSync::class, fn ($s) => $s->throttleMs = 0);
    }

    private function configure(array $extra = []): void
    {
        Setting::put($extra + [
            'accurate_api_token' => Crypt::encryptString('aat.token-123'),
            'accurate_signature_secret' => Crypt::encryptString(str_repeat('s', 64)),
            'accurate_warehouse' => 'Gudang Ecommerce',
            'accurate_sync_enabled' => '1',
        ]);

        Http::fake(function (HttpRequest $r) {
            if ($r->url() === 'https://account.accurate.id/api/api-token.do') {
                return Http::response(['s' => true, 'd' => ['database' => ['id' => 705432, 'alias' => 'PT Eramas Agri Internasional', 'host' => self::HOST]]]);
            }
            if (str_starts_with($r->url(), self::HOST.'/accurate/api/item/get-stock.do')) {
                $no = $r->data()['no'] ?? null;
                if ($r->data()['warehouseName'] !== 'Gudang Ecommerce' || ! isset($this->stock[$no])) {
                    return Http::response(['s' => false, 'd' => ["Barang dengan nomor {$no} tidak ditemukan"]]);
                }

                return Http::response(['s' => true, 'd' => ['availableStock' => $this->stock[$no]]]);
            }
            if (str_starts_with($r->url(), self::HOST.'/accurate/api/warehouse/list.do')) {
                return Http::response(['s' => true, 'd' => [['id' => 850, 'name' => 'Gudang Ecommerce', 'suspended' => false]]]);
            }

            return Http::response(['s' => false, 'd' => ['unknown']], 404);
        });
    }

    private function product(string $sku, int $stock = 0): Product
    {
        return Product::create(['name' => "Produk {$sku}", 'slug' => strtolower(str_replace('.', '-', $sku)), 'sku' => $sku, 'price' => 100000, 'stock' => $stock, 'status' => 'published']);
    }

    public function test_sync_pulls_warehouse_stock_by_sku_with_signed_requests(): void
    {
        $this->configure();
        $almond = $this->product('ECM.000.005', 99);
        $mede = $this->product('ECM.000.064', 153);
        $missing = $this->product('ECM.999.999', 7);

        $this->artisan('accurate:sync-stock')
            ->expectsOutputToContain('Gudang Gudang Ecommerce: 2 produk tersinkron, 1 gagal.')
            ->assertExitCode(0);

        $this->assertSame(223, $almond->fresh()->stock);
        $this->assertSame(203, $mede->fresh()->stock); // dibulatkan ke bawah
        $this->assertSame(223, $almond->fresh()->accurate_stock);
        $this->assertNotNull($almond->fresh()->accurate_synced_at);
        $this->assertSame(7, $missing->fresh()->stock); // gagal: stok lama dipertahankan
        $this->assertStringContainsString('tidak ditemukan', $missing->fresh()->accurate_sync_error);

        Http::assertSent(function (HttpRequest $r) {
            if (! str_contains($r->url(), 'get-stock.do')) {
                return false;
            }
            $ts = $r->header('X-Api-Timestamp')[0];
            $expected = base64_encode(hash_hmac('sha256', $ts, str_repeat('s', 64), true));

            return $r->hasHeader('Authorization', 'Bearer aat.token-123') && $r->header('X-Api-Signature')[0] === $expected;
        });
        // host diambil sekali lalu dari cache
        Http::assertSentCount(4);

        $last = app(AccurateStockSync::class)->lastResult();
        $this->assertSame(2, $last['updated']);
        $this->assertSame(1, $last['failed']);
    }

    public function test_unshipped_webstore_orders_are_subtracted_from_accurate_stock(): void
    {
        $this->configure();
        $almond = $this->product('ECM.000.005', 99);
        foreach (['pending' => 3, 'processing' => 2, 'shipped' => 5, 'cancelled' => 4] as $status => $qty) {
            $order = Order::create(['order_number' => 'WS-'.$status, 'customer_name' => 'Budi', 'customer_phone' => '0812', 'shipping_address' => 'Jl. Mede',
                'subtotal' => 0, 'total' => 0, 'status' => $status, 'payment_status' => 'unpaid']);
            $order->items()->create(['product_id' => $almond->id, 'product_name' => 'Almond', 'price' => 1, 'quantity' => $qty, 'subtotal' => $qty]);
        }

        app(AccurateStockSync::class)->sync();
        $this->assertSame(218, $almond->fresh()->stock); // 223 - (3 + 2)

        Setting::put(['accurate_subtract_open_orders' => '0']);
        app(AccurateStockSync::class)->sync();
        $this->assertSame(223, $almond->fresh()->stock);
    }

    public function test_scheduled_sync_only_runs_when_enabled_and_due(): void
    {
        $this->configure(['accurate_sync_interval' => '15']);
        $almond = $this->product('ECM.000.005', 1);
        $sync = app(AccurateStockSync::class);

        $this->assertTrue($sync->due());
        $this->artisan('accurate:sync-stock --if-due')->assertExitCode(0);
        $this->assertSame(223, $almond->fresh()->stock);
        $this->assertFalse($sync->due());

        $this->travel(16)->minutes();
        $this->assertTrue($sync->due());

        Setting::put(['accurate_sync_interval' => '0']);
        $this->assertFalse($sync->due());
        Setting::put(['accurate_sync_interval' => '15', 'accurate_sync_enabled' => '0']);
        $this->assertFalse($sync->due());
    }

    public function test_admin_settings_test_connection_and_manual_sync(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->configure();
        Setting::put(['accurate_api_token' => null, 'accurate_signature_secret' => null]);
        $almond = $this->product('ECM.000.005', 99);

        $this->actingAs($admin)->put('/admin/settings', [
            'store_name' => 'Max Mede', 'currency' => 'IDR',
            'accurate_sync_enabled' => '1', 'accurate_api_token' => 'aat.token-123', 'accurate_signature_secret' => str_repeat('s', 64),
            'accurate_warehouse' => '', 'accurate_sync_interval' => '30', 'accurate_subtract_open_orders' => '1',
        ])->assertSessionHasNoErrors();
        $this->assertSame('aat.token-123', Crypt::decryptString(Setting::get('accurate_api_token')));
        $this->assertSame('Gudang Ecommerce', Setting::get('accurate_warehouse')); // kosong = default

        $this->actingAs($admin)->get('/admin/settings')->assertOk()
            ->assertSee('Integrasi Accurate Online')->assertDontSee('aat.token-123');

        $this->actingAs($admin)->postJson('/admin/settings/test-accurate')->assertOk()
            ->assertJsonPath('message', 'Terhubung ke data usaha "PT Eramas Agri Internasional". Gudang "Gudang Ecommerce" ditemukan. Contoh: ECM.000.005 (Produk ECM.000.005) stok 223.');

        $this->actingAs($admin)->from('/admin/products')->post('/admin/settings/sync-accurate')
            ->assertRedirect('/admin/products')->assertSessionHas('success');
        $this->assertSame(223, $almond->fresh()->stock);

        // Wrong warehouse name is reported
        Setting::put(['accurate_warehouse' => 'Gudang Salah']);
        $this->actingAs($admin)->postJson('/admin/settings/test-accurate')->assertUnprocessable()
            ->assertJsonPath('message', fn ($m) => str_contains($m, 'Gudang Salah" tidak ditemukan'));
    }

    public function test_long_pasted_api_token_is_saved_and_invalid_values_are_explained(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $base = ['store_name' => 'Max Mede', 'currency' => 'IDR', 'accurate_sync_enabled' => '1'];
        // Token Accurate asli ±700 karakter; disalin dari kotak teks bisa membawa baris baru
        $token = 'aat.'.str_repeat('MTAw.eyJ2IjoxLCJ1Ijo', 34).'.Uc0RT0XCSk+Aa+tm3r/Kk=';
        $pasted = "  ".chunk_split($token, 120, "\n")."  ";

        $this->actingAs($admin)->put('/admin/settings', $base + [
            'accurate_api_token' => $pasted, 'accurate_signature_secret' => ' '.str_repeat('Ab9', 21).' ',
        ])->assertSessionHasNoErrors();
        $this->assertGreaterThan(600, strlen($token));
        $this->assertSame($token, Crypt::decryptString(Setting::get('accurate_api_token')));
        $this->assertSame(str_repeat('Ab9', 21), Crypt::decryptString(Setting::get('accurate_signature_secret')));

        $bad = $base + ['accurate_api_token' => 'bukan-token', 'accurate_signature_secret' => 'ada-strip!'];
        $this->actingAs($admin)->put('/admin/settings', $bad)->assertSessionHasErrors(['accurate_api_token', 'accurate_signature_secret']);
        // seperti browser: kembali ke form dan pesan kesalahannya terlihat di bawah kolom
        $this->actingAs($admin)->from('/admin/settings')->followingRedirects()->put('/admin/settings', $bad)
            ->assertSee('API Token Accurate diawali')->assertSee('Signature Secret hanya berisi huruf dan angka');
        // token lama tetap tersimpan
        $this->assertSame($token, Crypt::decryptString(Setting::get('accurate_api_token')));
    }

    public function test_product_stock_is_locked_while_sync_is_enabled(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->configure();
        $almond = $this->product('ECM.000.005', 99);

        $this->actingAs($admin)->get("/admin/products/{$almond->id}/edit")->assertOk()
            ->assertSee('Mengikuti Accurate Online (Gudang Ecommerce)');
        $this->actingAs($admin)->get('/admin/products')->assertSee('Sinkron Stok Accurate');

        // Stok manual diabaikan; SKU berubah -> stok langsung diambil dari Accurate
        $this->actingAs($admin)->put("/admin/products/{$almond->id}", [
            'name' => 'Almond', 'sku' => 'ECM.000.064', 'unit' => 'pcs', 'price' => 100000, 'stock' => 5000, 'status' => 'published',
        ])->assertRedirect('/admin/products')->assertSessionHas('success', fn ($m) => str_contains($m, 'Stok dari Accurate: 203'));
        $this->assertSame(203, $almond->fresh()->stock);

        // Sinkron mati: stok bisa diisi manual lagi
        Setting::put(['accurate_sync_enabled' => '0']);
        $this->actingAs($admin)->put("/admin/products/{$almond->id}", [
            'name' => 'Almond', 'sku' => 'ECM.000.064', 'unit' => 'pcs', 'price' => 100000, 'stock' => 50, 'status' => 'published',
        ])->assertRedirect('/admin/products');
        $this->assertSame(50, $almond->fresh()->stock);
    }
}
