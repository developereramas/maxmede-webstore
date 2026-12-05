<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\RajaOngkir;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Kurir pengiriman via RajaOngkir (API tiruan) dan 3 jenis voucher: produk, total transaksi, ongkir. */
class ShippingVoucherTest extends TestCase
{
    use RefreshDatabase;

    private const DEST = 31555;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName(), 'Jalankan "php artisan config:clear" sebelum tes.');
        Setting::put(['shipping_flat_rate' => 10000, 'free_shipping_min' => 0]);
    }

    private function product(string $name, float $price, int $weight = 500): Product
    {
        static $n = 0;
        $n++;

        return Product::create([
            'name' => $name, 'slug' => "produk-$n", 'sku' => "SKU-$n", 'price' => $price,
            'stock' => 50, 'weight' => $weight, 'status' => 'published',
        ]);
    }

    private function enableCourier(bool $fakeApi = true): void
    {
        Setting::put([
            'rajaongkir_api_key' => RajaOngkir::encryptKey('test-key'),
            'rajaongkir_origin_id' => 17000,
            'rajaongkir_origin_label' => 'PAKULONAN, SERPONG UTARA, TANGERANG SELATAN',
            'rajaongkir_couriers' => 'jne,sicepat',
            'shipping_default_weight' => 1000,
        ]);
        if (! $fakeApi) {
            return;
        }

        Http::fake([
            'rajaongkir.komerce.id/api/v1/destination/domestic-destination*' => Http::response([
                'meta' => ['message' => 'Success Get Domestic Destinations', 'code' => 200, 'status' => 'success'],
                'data' => [[
                    'id' => self::DEST, 'label' => 'MENTENG, MENTENG, JAKARTA PUSAT, DKI JAKARTA, 10310',
                    'province_name' => 'DKI JAKARTA', 'city_name' => 'JAKARTA PUSAT', 'district_name' => 'MENTENG',
                    'subdistrict_name' => 'MENTENG', 'zip_code' => '10310',
                ]],
            ]),
            'rajaongkir.komerce.id/api/v1/calculate/domestic-cost' => Http::response([
                'meta' => ['message' => 'Success Calculate Domestic Shipping cost', 'code' => 200, 'status' => 'success'],
                'data' => [
                    ['name' => 'Jalur Nugraha Ekakurir (JNE)', 'code' => 'jne', 'service' => 'REG', 'description' => 'Layanan Reguler', 'cost' => 18000, 'etd' => '2-3 day'],
                    ['name' => 'Jalur Nugraha Ekakurir (JNE)', 'code' => 'jne', 'service' => 'YES', 'description' => 'Yakin Esok Sampai', 'cost' => 32000, 'etd' => '1 day'],
                    ['name' => 'SiCepat Express', 'code' => 'sicepat', 'service' => 'BEST', 'description' => 'Besok Sampai Tujuan', 'cost' => 15000, 'etd' => '1'],
                ],
            ]),
        ]);
    }

    private function items(Product ...$products): array
    {
        return array_map(fn ($p) => ['product_id' => $p->id, 'quantity' => 2], $products);
    }

    private function checkout(array $items, array $extra = [])
    {
        return $this->postJson('/api/v1/orders', $extra + [
            'items' => $items,
            'customer_name' => 'Budi', 'customer_phone' => '0812', 'shipping_address' => 'Jl. Mede 1',
            'shipping_city' => 'Jakarta Pusat', 'payment_method' => 'COD',
        ]);
    }

    public function test_flat_rate_is_used_until_rajaongkir_is_configured(): void
    {
        $almond = $this->product('Almond', 50000);

        $this->getJson('/api/v1/settings')->assertJsonPath('data.shipping_mode', 'flat');
        $this->postJson('/api/v1/cart/quote', ['items' => $this->items($almond)])
            ->assertOk()
            ->assertJsonPath('data.shipping', 10000)
            ->assertJsonPath('data.shipping_info.mode', 'flat')
            ->assertJsonPath('data.total', 110000);
    }

    public function test_customer_searches_destination_and_gets_courier_rates_with_cart_weight(): void
    {
        $this->enableCourier();
        $almond = $this->product('Almond', 50000, 500);
        $mede = $this->product('Mede', 40000, 0); // berat kosong -> berat default 1000 g
        Sanctum::actingAs(User::factory()->create(['role' => 'customer']));

        $this->getJson('/api/v1/settings')->assertJsonPath('data.shipping_mode', 'courier')
            ->assertJsonPath('data.shipping_couriers', ['JNE', 'SiCepat']);

        $this->getJson('/api/v1/shipping/destinations?search=menteng')
            ->assertOk()
            ->assertJsonPath('data.0.id', self::DEST)
            ->assertJsonPath('data.0.zip_code', '10310');

        $res = $this->postJson('/api/v1/shipping/rates', ['destination_id' => self::DEST, 'items' => $this->items($almond, $mede)])
            ->assertOk()
            ->assertJsonPath('weight', 3000) // 2 x 500 + 2 x 1000
            ->assertJsonCount(3, 'data');
        // termurah dulu, nama kurir & estimasi diformat
        $this->assertSame(['sicepat', 'BEST', 15000.0, '1 hari'], [$res->json('data.0.code'), $res->json('data.0.service'), (float) $res->json('data.0.cost'), $res->json('data.0.etd')]);
        $this->assertSame('2-3 hari', $res->json('data.1.etd'));

        Http::assertSent(fn (HttpRequest $r) => str_contains($r->url(), 'calculate/domestic-cost')
            && $r->hasHeader('key', 'test-key')
            && $r['origin'] == 17000 && $r['destination'] == self::DEST && $r['weight'] == 3000 && $r['courier'] === 'jne:sicepat');
    }

    public function test_shipping_endpoints_require_login(): void
    {
        $this->enableCourier();
        $this->getJson('/api/v1/shipping/destinations?search=menteng')->assertUnauthorized();
    }

    public function test_checkout_requires_a_courier_and_charges_the_server_side_rate(): void
    {
        $this->enableCourier();
        $almond = $this->product('Almond', 50000);
        Sanctum::actingAs(User::factory()->create(['role' => 'customer']));

        // Tanpa kurir: ongkir belum dihitung dan checkout ditolak
        $this->postJson('/api/v1/cart/quote', ['items' => $this->items($almond)])
            ->assertJsonPath('data.shipping', null)
            ->assertJsonPath('data.total', 100000);
        $this->checkout($this->items($almond))->assertUnprocessable()->assertJsonValidationErrors('shipping');

        // Layanan yang tidak ada ditolak
        $this->checkout($this->items($almond), ['shipping' => ['destination_id' => self::DEST, 'courier' => 'jne', 'service' => 'NGAWUR']])
            ->assertUnprocessable()->assertJsonValidationErrors('shipping');

        $this->checkout($this->items($almond), ['shipping' => ['destination_id' => self::DEST, 'courier' => 'jne', 'service' => 'REG']])
            ->assertCreated()
            ->assertJsonPath('data.shipping_cost', 18000)
            ->assertJsonPath('data.shipping_courier', 'JNE')
            ->assertJsonPath('data.shipping_etd', '2-3 hari')
            ->assertJsonPath('data.total', 118000);

        $order = Order::first();
        $this->assertSame(self::DEST, $order->shipping_destination_id);
        $this->assertSame(1000, $order->shipping_weight);
        $this->assertStringStartsWith('REG', $order->shipping_service);
    }

    public function test_free_shipping_minimum_still_applies_to_courier_rates(): void
    {
        $this->enableCourier();
        Setting::put(['free_shipping_min' => 80000]);
        $almond = $this->product('Almond', 50000);

        $this->postJson('/api/v1/cart/quote', [
            'items' => $this->items($almond),
            'shipping' => ['destination_id' => self::DEST, 'courier' => 'sicepat', 'service' => 'BEST'],
        ])->assertJsonPath('data.shipping', 0)
            ->assertJsonPath('data.shipping_info.original_cost', 15000)
            ->assertJsonPath('data.shipping_info.free', true);
    }

    public function test_api_errors_are_reported_without_breaking_the_quote(): void
    {
        $this->enableCourier(fakeApi: false);
        Http::fake(['*' => Http::response(['meta' => ['message' => 'Invalid Api key, key not found', 'code' => 401, 'status' => 'error'], 'data' => null], 401)]);
        $almond = $this->product('Almond', 50000);

        $this->postJson('/api/v1/cart/quote', [
            'items' => $this->items($almond),
            'shipping' => ['destination_id' => self::DEST, 'courier' => 'jne', 'service' => 'REG'],
        ])->assertOk()
            ->assertJsonPath('data.shipping', null)
            ->assertJsonPath('data.shipping_info.error', 'API key RajaOngkir tidak valid.');
    }

    public function test_order_voucher_discounts_the_subtotal(): void
    {
        $almond = $this->product('Almond', 50000);
        Coupon::create(['code' => 'BELANJA10', 'title' => 'Diskon belanja', 'type' => 'percent', 'scope' => 'order', 'value' => 10, 'is_active' => true]);

        $this->postJson('/api/v1/cart/quote', ['items' => $this->items($almond), 'coupon_code' => 'belanja10'])
            ->assertJsonPath('data.discount', 10000)
            ->assertJsonPath('data.shipping_discount', 0)
            ->assertJsonPath('data.coupon.scope', 'order')
            ->assertJsonPath('data.total', 100000); // 100.000 - 10.000 + ongkir flat 10.000
    }

    public function test_product_voucher_only_discounts_selected_products_and_skips_flash_lines(): void
    {
        $almond = $this->product('Almond', 50000);
        $mede = $this->product('Mede', 40000);
        $coupon = Coupon::create(['code' => 'ALMOND5K', 'title' => 'Potongan almond', 'type' => 'fixed', 'scope' => 'product', 'value' => 5000, 'is_active' => true]);
        $coupon->products()->sync([$almond->id]);

        // Rp 5.000 x 2 almond; mede tidak ikut
        $this->postJson('/api/v1/cart/quote', ['items' => $this->items($almond, $mede), 'coupon_code' => 'ALMOND5K'])
            ->assertJsonPath('data.discount', 10000)
            ->assertJsonPath('data.coupon.scope', 'product');

        // Produk yang dipilih tidak ada di keranjang
        $this->postJson('/api/v1/cart/quote', ['items' => $this->items($mede), 'coupon_code' => 'ALMOND5K'])
            ->assertJsonPath('data.discount', 0)
            ->assertJsonPath('data.coupon', null)
            ->assertJsonPath('data.coupon_message', 'Kupon ini hanya berlaku untuk produk tertentu yang tidak ada di keranjang.');

        // Persen tanpa pilihan produk = semua produk, dibatasi maks. diskon
        Coupon::create(['code' => 'SEMUA20', 'title' => 'Semua produk', 'type' => 'percent', 'scope' => 'product', 'value' => 20, 'max_discount' => 25000, 'is_active' => true]);
        $this->postJson('/api/v1/cart/quote', ['items' => $this->items($almond, $mede), 'coupon_code' => 'SEMUA20'])
            ->assertJsonPath('data.discount', 25000); // 20% x 180.000 = 36.000 -> maks 25.000
    }

    public function test_shipping_voucher_discounts_the_courier_cost_at_checkout(): void
    {
        $this->enableCourier();
        $almond = $this->product('Almond', 50000);
        Coupon::create(['code' => 'ONGKIR10K', 'title' => 'Potongan ongkir', 'type' => 'fixed', 'scope' => 'shipping', 'value' => 10000, 'is_active' => true]);
        Sanctum::actingAs(User::factory()->create(['role' => 'customer']));

        // Kurir belum dipilih: kupon diterima, potongan menunggu
        $this->postJson('/api/v1/cart/quote', ['items' => $this->items($almond), 'coupon_code' => 'ONGKIR10K'])
            ->assertJsonPath('data.coupon.scope', 'shipping')
            ->assertJsonPath('data.shipping_discount', 0);

        $ship = ['destination_id' => self::DEST, 'courier' => 'sicepat', 'service' => 'BEST'];
        $this->checkout($this->items($almond), ['coupon_code' => 'ONGKIR10K', 'shipping' => $ship])
            ->assertCreated()
            ->assertJsonPath('data.shipping_cost', 15000)
            ->assertJsonPath('data.shipping_discount', 10000)
            ->assertJsonPath('data.discount', 0)
            ->assertJsonPath('data.total', 105000);

        // Potongan tidak melebihi ongkir
        Coupon::create(['code' => 'ONGKIR50K', 'title' => 'Gratis ongkir', 'type' => 'fixed', 'scope' => 'shipping', 'value' => 50000, 'is_active' => true]);
        $this->postJson('/api/v1/cart/quote', ['items' => $this->items($almond), 'coupon_code' => 'ONGKIR50K', 'shipping' => $ship])
            ->assertJsonPath('data.shipping_discount', 15000)
            ->assertJsonPath('data.total', 100000);
    }

    public function test_admin_manages_voucher_scope_and_shipping_settings(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $almond = $this->product('Almond Panggang', 50000);

        $this->actingAs($admin)->get('/admin/coupons/create')->assertOk()
            ->assertSee('Jenis Voucher')->assertSee('Potongan Ongkos Kirim')->assertSee('Almond Panggang');

        $this->actingAs($admin)->post('/admin/coupons', [
            'code' => 'almond5k', 'title' => 'Potongan almond', 'type' => 'fixed', 'scope' => 'product',
            'value' => 5000, 'product_ids' => [$almond->id], 'is_active' => '1',
        ])->assertRedirect('/admin/coupons');
        $coupon = Coupon::firstWhere('code', 'ALMOND5K');
        $this->assertSame('product', $coupon->scope);
        $this->assertSame([$almond->id], $coupon->products()->pluck('products.id')->all());
        $this->actingAs($admin)->get('/admin/coupons')->assertSee('Potongan Harga Produk')->assertSee('/ produk');

        // Ganti ke potongan ongkir: daftar produk dikosongkan
        $this->actingAs($admin)->put("/admin/coupons/{$coupon->id}", [
            'code' => 'ALMOND5K', 'title' => 'Potongan ongkir', 'type' => 'fixed', 'scope' => 'shipping', 'value' => 5000,
            'product_ids' => [$almond->id], 'is_active' => '1',
        ])->assertRedirect('/admin/coupons');
        $this->assertSame(0, $coupon->products()->count());

        // Pengaturan pengiriman: API key disimpan terenkripsi, kosong = tidak diganti
        $settings = ['store_name' => 'Max Mede', 'currency' => 'IDR', 'rajaongkir_origin_id' => 17000,
            'rajaongkir_origin_label' => 'PAKULONAN', 'rajaongkir_couriers' => ['jne', 'jnt'], 'shipping_default_weight' => 800];
        $this->actingAs($admin)->put('/admin/settings', $settings + ['rajaongkir_api_key' => 'rahasia-123'])->assertSessionHasNoErrors();
        $this->assertNotSame('rahasia-123', Setting::get('rajaongkir_api_key'));
        $this->assertSame('rahasia-123', app(RajaOngkir::class)->apiKey());
        $this->assertSame(['jne', 'jnt'], app(RajaOngkir::class)->couriers());
        $this->assertTrue(app(RajaOngkir::class)->enabled());

        $this->actingAs($admin)->put('/admin/settings', $settings + ['rajaongkir_api_key' => ''])->assertSessionHasNoErrors();
        $this->assertSame('rahasia-123', app(RajaOngkir::class)->apiKey());

        $this->actingAs($admin)->get('/admin/settings')->assertOk()
            ->assertSee('Pengiriman Kurir (RajaOngkir)')->assertSee('PAKULONAN')->assertDontSee('rahasia-123');

        // Kurir tidak dikenal ditolak
        $this->actingAs($admin)->put('/admin/settings', array_merge($settings, ['rajaongkir_couriers' => ['kurirpalsu']]))
            ->assertSessionHasErrors('rajaongkir_couriers.0');
    }
}
