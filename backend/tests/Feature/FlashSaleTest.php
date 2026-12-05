<?php

namespace Tests\Feature;

use App\Models\FlashSale;
use App\Models\FlashSaleItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Flash sale: admin, API katalog, harga di keranjang/checkout, kuota, dan pembatalan. */
class FlashSaleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName(), 'Jalankan "php artisan config:clear" sebelum tes.');
    }

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role, 'is_active' => true]);
    }

    private function product(string $name, float $price, ?float $sale = null, int $stock = 50): Product
    {
        static $n = 0;
        $n++;

        return Product::create([
            'name' => $name, 'slug' => "produk-$n", 'sku' => "SKU-$n", 'price' => $price, 'sale_price' => $sale,
            'stock' => $stock, 'status' => 'published',
        ]);
    }

    private function sale(array $items, array $attrs = []): FlashSale
    {
        $sale = FlashSale::create($attrs + [
            'title' => 'Flash Sale Gajian', 'starts_at' => now()->subHour(), 'ends_at' => now()->addHours(3), 'is_active' => true,
        ]);
        foreach ($items as $i => [$product, $price, $quota]) {
            $sale->items()->create(['product_id' => $product->id, 'flash_price' => $price, 'quota' => $quota, 'sort_order' => $i]);
        }

        return $sale;
    }

    private function checkout(Product $product, int $qty, bool $flash = false)
    {
        return $this->postJson('/api/v1/orders', [
            'items' => [['product_id' => $product->id, 'quantity' => $qty, 'flash' => $flash]],
            'customer_name' => 'Budi', 'customer_phone' => '0812', 'shipping_address' => 'Jl. Mede 1',
            'shipping_city' => 'Jakarta', 'payment_method' => 'COD',
        ]);
    }

    public function test_admin_can_create_edit_toggle_and_delete_a_flash_sale(): void
    {
        $admin = $this->user('admin');
        $almond = $this->product('Almond Panggang', 100000);
        $mede = $this->product('Mede Original', 80000, 75000);

        $this->actingAs($admin)->get('/admin/flash-sales')->assertOk()->assertSee('Belum ada flash sale');
        $this->actingAs($admin)->get('/admin/flash-sales/create')->assertOk()->assertSee('Buat Flash Sale')->assertSee('Almond Panggang');

        $this->actingAs($admin)->post('/admin/flash-sales', [
            'title' => 'Flash Sale Gajian',
            'starts_at' => now()->subMinute()->format('Y-m-d\TH:i'),
            'ends_at' => now()->addHours(2)->format('Y-m-d\TH:i'),
            'is_active' => '1',
            'items' => [
                ['product_id' => $almond->id, 'flash_price' => 79000, 'quota' => 10],
                ['product_id' => $mede->id, 'flash_price' => 60000, 'quota' => ''],
            ],
        ])->assertSessionHasNoErrors()->assertRedirect('/admin/flash-sales');

        $sale = FlashSale::firstOrFail();
        $this->assertCount(2, $sale->items);
        $this->assertNull($sale->items[1]->quota);

        $this->actingAs($admin)->get('/admin/flash-sales')->assertOk()->assertSee('Flash Sale Gajian')->assertSee('Berlangsung');
        $this->actingAs($admin)->get("/admin/flash-sales/{$sale->id}/edit")->assertOk()->assertSee('Edit Flash Sale')->assertSee('Terjual');

        // Edit: hapus mede, ubah harga almond; jumlah terjual dipertahankan
        $sale->items()->where('product_id', $almond->id)->update(['sold' => 3]);
        $this->actingAs($admin)->put("/admin/flash-sales/{$sale->id}", [
            'title' => 'Flash Sale Baru',
            'starts_at' => $sale->starts_at->format('Y-m-d\TH:i'),
            'ends_at' => $sale->ends_at->format('Y-m-d\TH:i'),
            'is_active' => '1',
            'items' => [['product_id' => $almond->id, 'flash_price' => 70000, 'quota' => 10]],
        ])->assertSessionHasNoErrors()->assertRedirect('/admin/flash-sales');
        $sale->refresh();
        $this->assertSame('Flash Sale Baru', $sale->title);
        $this->assertCount(1, $sale->items);
        $this->assertSame(3, $sale->items[0]->sold);
        $this->assertEquals(70000, $sale->items[0]->flash_price);

        $this->actingAs($admin)->patch("/admin/flash-sales/{$sale->id}/toggle")->assertRedirect();
        $this->assertFalse($sale->fresh()->is_active);

        $this->actingAs($admin)->delete("/admin/flash-sales/{$sale->id}")->assertRedirect();
        $this->assertDatabaseCount('flash_sales', 0);
        $this->assertDatabaseCount('flash_sale_items', 0);
    }

    public function test_validation_rules(): void
    {
        $admin = $this->user('admin');
        $almond = $this->product('Almond Panggang', 100000, 90000);
        $base = [
            'title' => 'FS', 'is_active' => '1',
            'starts_at' => now()->format('Y-m-d\TH:i'), 'ends_at' => now()->addHour()->format('Y-m-d\TH:i'),
        ];

        // tanpa produk
        $this->actingAs($admin)->post('/admin/flash-sales', $base)->assertSessionHasErrors('items');
        // harga flash tidak lebih murah dari harga jual (harga diskon 90.000)
        $this->actingAs($admin)->post('/admin/flash-sales', $base + ['items' => [['product_id' => $almond->id, 'flash_price' => 90000]]])
            ->assertSessionHasErrors('items.0.flash_price');
        // selesai sebelum mulai
        $this->actingAs($admin)->post('/admin/flash-sales', array_merge($base, ['ends_at' => now()->subHour()->format('Y-m-d\TH:i'), 'items' => [['product_id' => $almond->id, 'flash_price' => 50000]]]))
            ->assertSessionHasErrors('ends_at');
        // produk ganda
        $this->actingAs($admin)->post('/admin/flash-sales', $base + ['items' => [['product_id' => $almond->id, 'flash_price' => 50000], ['product_id' => $almond->id, 'flash_price' => 40000]]])
            ->assertSessionHasErrors('items.0.product_id');
        $this->assertDatabaseCount('flash_sales', 0);

        // produk sudah ada di flash sale aktif lain yang periodenya bertabrakan
        $this->sale([[$almond, 50000, null]], ['title' => 'Lain']);
        $this->actingAs($admin)->post('/admin/flash-sales', $base + ['items' => [['product_id' => $almond->id, 'flash_price' => 50000]]])
            ->assertSessionHasErrors('items.0.product_id');
        // ...tapi boleh bila flash sale baru dibuat nonaktif
        $this->actingAs($admin)->post('/admin/flash-sales', array_merge($base, ['is_active' => '0', 'items' => [['product_id' => $almond->id, 'flash_price' => 50000]]]))
            ->assertSessionHasNoErrors();
    }

    public function test_flash_price_and_quota_only_apply_to_purchases_through_flash_sale(): void
    {
        $almond = $this->product('Almond Panggang', 100000, 90000, stock: 50);
        $mede = $this->product('Mede Original', 80000);
        $this->sale([[$almond, 70000, 3], [$mede, 60000, null]]);

        // Endpoint Flash Sale: harga flash + kuota
        $this->getJson('/api/v1/flash-sale')->assertOk()
            ->assertJsonPath('data.title', 'Flash Sale Gajian')
            ->assertJsonPath('data.is_live', true)
            ->assertJsonPath('data.products.0.name', 'Almond Panggang')
            ->assertJsonPath('data.products.0.final_price', 70000)
            ->assertJsonPath('data.products.0.discount_percent', 30)
            ->assertJsonPath('data.products.0.flash_sale.quota_left', 3);

        // Daftar & detail produk biasa: tetap harga normal, kuota flash tidak tampil
        $list = collect($this->getJson('/api/v1/products')->json('data'))->keyBy('name');
        $this->assertEquals(90000, $list['Almond Panggang']['final_price']);
        $this->assertNull($list['Almond Panggang']['flash_sale']);
        $this->getJson("/api/v1/products/{$almond->slug}")
            ->assertJsonPath('data.final_price', 90000)
            ->assertJsonPath('data.flash_sale', null)
            ->assertJsonPath('data.flash_offer.price', 70000)
            ->assertJsonPath('data.flash_offer.quota_left', 3);

        // Keranjang: baris flash = harga flash, baris biasa = harga normal (produk sama boleh dua baris)
        $this->postJson('/api/v1/cart/quote', ['items' => [
            ['product_id' => $almond->id, 'quantity' => 2, 'flash' => true],
            ['product_id' => $almond->id, 'quantity' => 1],
        ]])->assertOk()
            ->assertJsonPath('data.lines.0.final_price', 70000)
            ->assertJsonPath('data.lines.0.flash_sale', true)
            ->assertJsonPath('data.lines.1.final_price', 90000)
            ->assertJsonPath('data.lines.1.flash_sale', false)
            ->assertJsonPath('data.subtotal', 230000);

        Sanctum::actingAs($this->user('customer'));

        // Pembelian biasa tidak dibatasi kuota flash sale & tidak memakai kuota
        $this->checkout($almond, 10)->assertCreated();
        $flashItem = FlashSaleItem::where('product_id', $almond->id)->first();
        $this->assertSame(0, $flashItem->fresh()->sold);
        $this->assertEquals(90000, Order::latest('id')->first()->items()->first()->price);

        // Lewat flash sale melebihi kuota ditolak
        $this->checkout($almond, 4, flash: true)->assertStatus(422)
            ->assertJsonFragment(['Kuota flash sale Almond Panggang tinggal 3. Kurangi jumlahnya.']);

        // Lewat flash sale 3 -> harga flash, kuota terpakai
        $this->checkout($almond, 3, flash: true)->assertCreated();
        $order = Order::latest('id')->first();
        $item = $order->items()->firstOrFail();
        $this->assertEquals(70000, $item->price);
        $this->assertNotNull($item->flash_sale_item_id);
        $this->assertSame(3, $flashItem->fresh()->sold);
        $this->assertSame(37, $almond->fresh()->stock);

        // Kuota habis -> baris flash kembali ke harga normal dengan pemberitahuan; flash sale tidak menampilkan sisa
        $this->postJson('/api/v1/cart/quote', ['items' => [['product_id' => $almond->id, 'quantity' => 1, 'flash' => true]]])
            ->assertJsonPath('data.lines.0.final_price', 90000)
            ->assertJsonPath('data.lines.0.flash_sale', false)
            ->assertJsonPath('data.notices.0', 'Flash sale Almond Panggang sudah berakhir atau kuotanya habis, harga kembali normal.');
        $this->getJson('/api/v1/flash-sale')->assertJsonPath('data.products.0.flash_sale.quota_left', 0)
            ->assertJsonPath('data.products.0.final_price', 90000);

        // Customer membatalkan -> kuota dikembalikan
        $this->postJson("/api/v1/orders/{$order->order_number}/cancel")->assertOk();
        $this->assertSame(0, $flashItem->fresh()->sold);

        // Admin membuka kembali lalu membatalkan -> kuota ikut berubah
        $admin = $this->user('admin');
        $this->actingAs($admin)->put("/admin/orders/{$order->id}", ['status' => 'pending', 'payment_status' => 'unpaid'])->assertRedirect();
        $this->assertSame(3, $flashItem->fresh()->sold);
        $this->actingAs($admin)->put("/admin/orders/{$order->id}", ['status' => 'cancelled', 'payment_status' => 'unpaid'])->assertRedirect();
        $this->assertSame(0, $flashItem->fresh()->sold);
    }

    public function test_stock_is_checked_across_flash_and_regular_lines(): void
    {
        $almond = $this->product('Almond Panggang', 100000, null, stock: 5);
        $this->sale([[$almond, 70000, null]]);

        $this->postJson('/api/v1/cart/quote', ['items' => [
            ['product_id' => $almond->id, 'quantity' => 3, 'flash' => true],
            ['product_id' => $almond->id, 'quantity' => 3],
        ]])->assertJsonCount(1, 'data.errors')->assertJsonPath('data.errors.0.message', 'Stok Almond Panggang tinggal 5.');
    }

    public function test_upcoming_ended_and_inactive_sales_do_not_change_prices(): void
    {
        $almond = $this->product('Almond Panggang', 100000);
        $this->sale([[$almond, 50000, null]], ['title' => 'Nanti', 'starts_at' => now()->addDay(), 'ends_at' => now()->addDays(2)]);

        $this->getJson('/api/v1/flash-sale')->assertOk()
            ->assertJsonPath('data.title', 'Nanti')
            ->assertJsonPath('data.is_live', false)
            ->assertJsonPath('data.products.0.final_price', 100000)
            ->assertJsonPath('data.products.0.flash_sale.price', 50000);
        $this->postJson('/api/v1/cart/quote', ['items' => [['product_id' => $almond->id, 'quantity' => 1, 'flash' => true]]])
            ->assertJsonPath('data.lines.0.final_price', 100000);

        FlashSale::query()->delete();
        $this->sale([[$almond, 50000, null]], ['starts_at' => now()->subDays(2), 'ends_at' => now()->subDay()]);
        $this->sale([[$almond, 40000, null]], ['is_active' => false]);
        $this->getJson('/api/v1/flash-sale')->assertJsonPath('data', null);
        $this->getJson("/api/v1/products/{$almond->slug}")->assertJsonPath('data.final_price', 100000)->assertJsonPath('data.flash_sale', null);
    }

    public function test_staff_can_manage_but_customers_and_guests_cannot(): void
    {
        $this->actingAs($this->user('staff'))->get('/admin/flash-sales')->assertOk();
        $this->actingAs($this->user('customer'))->get('/admin/flash-sales')->assertRedirect();
        auth()->logout();
        $this->get('/admin/flash-sales')->assertRedirect('/admin/login');
    }
}
