<?php

namespace Tests\Feature;

use App\Mail\OrderPlaced;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Notifikasi pesanan baru: email ke pelanggan & WhatsApp grup via Fonnte (API tiruan). */
class OrderNotificationTest extends TestCase
{
    use RefreshDatabase;

    private const GROUP = '120363025555555555@g.us';

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName(), 'Jalankan "php artisan config:clear" sebelum tes.');
        Setting::put(['store_name' => 'Max Mede', 'shipping_flat_rate' => 10000, 'free_shipping_min' => 0, 'bank_accounts' => 'BCA 5495957222 a.n. Eramas']);
        Mail::fake();
    }

    private function enableWhatsapp(array $sendResponse = ['status' => true, 'detail' => 'success! message in queue', 'id' => ['1']]): void
    {
        Setting::put(['fonnte_token' => Crypt::encryptString('tok-123'), 'fonnte_group_id' => self::GROUP, 'fonnte_group_name' => 'Tim Max Mede']);
        Http::fake([
            'api.fonnte.com/send' => Http::response($sendResponse),
            'api.fonnte.com/fetch-group' => Http::response(['status' => true]),
            'api.fonnte.com/get-whatsapp-group' => Http::response(['status' => true, 'data' => [
                ['id' => self::GROUP, 'name' => 'Tim Max Mede'], ['id' => '120363000000000001@g.us', 'name' => 'Admin Gudang'],
            ]]),
        ]);
    }

    private function checkout()
    {
        $product = Product::create(['name' => 'Almond Mentah Utuh 1 Kg', 'slug' => 'almond', 'sku' => 'ALM-1', 'price' => 200000, 'stock' => 10, 'status' => 'published']);
        Sanctum::actingAs(User::factory()->create(['role' => 'customer', 'email' => 'budi@example.com', 'name' => 'Budi']));

        return $this->postJson('/api/v1/orders', [
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
            'customer_name' => 'Budi', 'customer_phone' => '0812', 'shipping_address' => 'Jl. Mede 1',
            'shipping_city' => 'Tangerang Selatan', 'payment_method' => 'Transfer Bank', 'notes' => 'Tolong dibungkus rapi',
        ]);
    }

    public function test_checkout_emails_the_customer_and_posts_to_the_whatsapp_group(): void
    {
        $this->enableWhatsapp();

        $number = $this->checkout()->assertCreated()->json('data.order_number');

        Mail::assertSent(OrderPlaced::class, fn (OrderPlaced $m) => $m->hasTo('budi@example.com') && $m->order->order_number === $number);

        Http::assertSent(function (HttpRequest $r) use ($number) {
            return $r->url() === 'https://api.fonnte.com/send'
                && $r->hasHeader('Authorization', 'tok-123')
                && $r['target'] === self::GROUP
                && str_contains($r['message'], "*{$number}*")
                && str_contains($r['message'], 'Almond Mentah Utuh 1 Kg x2 = Rp 400.000')
                && str_contains($r['message'], '*Total    : Rp 410.000*')
                && str_contains($r['message'], 'Tolong dibungkus rapi');
        });
    }

    public function test_notification_failures_never_break_the_checkout(): void
    {
        $this->enableWhatsapp(['status' => false, 'reason' => 'insufficient quota']);

        $this->checkout()->assertCreated();
        $this->assertSame(1, Order::count());
        Mail::assertSent(OrderPlaced::class);
    }

    public function test_channels_can_be_switched_off(): void
    {
        $this->enableWhatsapp();
        Setting::put(['notify_email_enabled' => '0', 'notify_whatsapp_enabled' => '0']);

        $this->checkout()->assertCreated();

        Mail::assertNothingSent();
        Http::assertNothingSent();
    }

    public function test_whatsapp_is_skipped_until_fonnte_is_configured(): void
    {
        Http::fake();
        $this->checkout()->assertCreated();
        Http::assertNothingSent();
        Mail::assertSent(OrderPlaced::class);
    }

    public function test_order_email_shows_items_totals_and_bank_accounts(): void
    {
        $this->checkout()->assertCreated();
        $html = (new OrderPlaced(Order::first()))->render();

        $this->assertStringContainsString(Order::first()->order_number, $html);
        $this->assertStringContainsString('Almond Mentah Utuh 1 Kg', $html);
        $this->assertStringContainsString('Rp 410.000', $html);
        $this->assertStringContainsString('BCA 5495957222 a.n. Eramas', $html);
        $this->assertStringContainsString('/account/orders/'.Order::first()->order_number, $html);
    }

    public function test_admin_configures_fonnte_lists_groups_and_sends_a_test_message(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->enableWhatsapp();
        Setting::put(['fonnte_token' => null]);

        $base = ['store_name' => 'Max Mede', 'currency' => 'IDR', 'notify_whatsapp_enabled' => '1', 'notify_email_enabled' => '1'];
        $this->actingAs($admin)->put('/admin/settings', $base + ['fonnte_token' => 'tok-123', 'fonnte_group_id' => 'grup-salah'])
            ->assertSessionHasErrors('fonnte_group_id');

        $this->actingAs($admin)->put('/admin/settings', $base + [
            'fonnte_token' => 'tok-123', 'fonnte_group_id' => self::GROUP, 'fonnte_group_name' => 'Tim Max Mede',
            'smtp_host' => 'smtp.example.com', 'smtp_port' => 587, 'smtp_encryption' => 'tls', 'smtp_username' => 'toko', 'smtp_password' => 'sandi-rahasia',
        ])->assertSessionHasNoErrors();
        $this->assertNotSame('tok-123', Setting::get('fonnte_token'));
        $this->assertSame('tok-123', Crypt::decryptString(Setting::get('fonnte_token')));
        $this->assertSame('sandi-rahasia', Crypt::decryptString(Setting::get('smtp_password')));

        $this->actingAs($admin)->get('/admin/settings')->assertOk()
            ->assertSee('Notifikasi Pesanan Baru')->assertSee('Tim Max Mede')
            ->assertDontSee('tok-123')->assertDontSee('sandi-rahasia');

        $this->actingAs($admin)->getJson('/admin/settings/whatsapp-groups?refresh=1')
            ->assertOk()->assertJsonPath('data.0.name', 'Admin Gudang')->assertJsonCount(2, 'data');
        Http::assertSent(fn (HttpRequest $r) => $r->url() === 'https://api.fonnte.com/fetch-group');

        $this->actingAs($admin)->postJson('/admin/settings/test-whatsapp')
            ->assertOk()->assertJsonPath('message', 'Pesan tes terkirim ke grup Tim Max Mede.');

        // Password kosong saat simpan ulang = tidak diganti
        $this->actingAs($admin)->put('/admin/settings', $base + ['smtp_host' => 'smtp.example.com'])->assertSessionHasNoErrors();
        $this->assertSame('sandi-rahasia', Crypt::decryptString(Setting::get('smtp_password')));
    }

    public function test_admin_can_send_a_test_email_with_the_saved_smtp_settings(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true, 'email' => 'admin@example.com']);
        Setting::put(['smtp_host' => 'smtp.example.com', 'smtp_port' => 465, 'smtp_encryption' => 'ssl', 'mail_from_address' => 'toko@example.com']);

        $this->actingAs($admin)->postJson('/admin/settings/test-email')
            ->assertOk()->assertJsonPath('message', 'Email tes terkirim ke admin@example.com. Periksa inbox / folder spam.');

        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('smtps', config('mail.mailers.smtp.scheme'));
        $this->assertSame('toko@example.com', config('mail.from.address'));
    }
}
