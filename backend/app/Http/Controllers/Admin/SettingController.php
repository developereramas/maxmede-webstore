<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\Accurate;
use App\Services\AccurateStockSync;
use App\Services\Fonnte;
use App\Services\MailSettings;
use App\Services\RajaOngkir;
use App\Services\ShippingException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Throwable;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        $settings = Setting::pluck('value', 'key');

        $rajaOngkir = app(RajaOngkir::class);

        return view('admin.settings.edit', [
            'settings' => $settings,
            'couriers' => RajaOngkir::COURIERS,
            'activeCouriers' => $rajaOngkir->couriers(),
            'hasApiKey' => (bool) $rajaOngkir->apiKey(),
            'shippingEnabled' => $rajaOngkir->enabled(),
            'hasFonnteToken' => (bool) app(Fonnte::class)->token(),
            'hasSmtpPassword' => ! empty($settings['smtp_password']),
            'mailer' => app(MailSettings::class)->mailer(),
            'encryptions' => MailSettings::ENCRYPTIONS,
            'hasAccurateToken' => ! empty($settings['accurate_api_token']),
            'hasAccurateSecret' => ! empty($settings['accurate_signature_secret']),
            'accurateConfigured' => app(Accurate::class)->configured(),
            'accurateIntervals' => AccurateStockSync::INTERVALS,
            'accurateLastSync' => app(AccurateStockSync::class)->lastResult(),
        ]);
    }

    /** Cari kecamatan asal pengiriman (dipakai form pengaturan). */
    public function shippingDestinations(Request $request, RajaOngkir $rajaOngkir): JsonResponse
    {
        $data = $request->validate(['search' => ['required', 'string', 'min:3', 'max:100']]);

        if (! $rajaOngkir->apiKey()) {
            return response()->json(['message' => 'Isi dan simpan API key RajaOngkir terlebih dahulu.'], 422);
        }

        try {
            return response()->json(['data' => $rajaOngkir->searchDestinations($data['search'])]);
        } catch (ShippingException $e) {
            return response()->json(['message' => $e->getMessage()], 503);
        }
    }

    public function update(Request $request): RedirectResponse
    {
        // Peta Google Maps: boleh tempel kode <iframe> dari Google Maps (Bagikan > Sematkan peta) atau link embed-nya.
        $request->merge(['store_map_embed' => self::mapEmbedUrl($request->input('store_map_embed'))]);
        // Kredensial yang ditempel sering ikut membawa spasi / baris baru dari kotak teks sumbernya
        foreach (['accurate_api_token', 'accurate_signature_secret', 'rajaongkir_api_key', 'fonnte_token'] as $field) {
            if ($request->filled($field)) {
                $request->merge([$field => preg_replace('/\s+/', '', (string) $request->input($field))]);
            }
        }

        $data = $request->validate([
            'store_name' => ['required', 'string', 'max:100'],
            'store_tagline' => ['nullable', 'string', 'max:255'],
            'store_email' => ['nullable', 'email'],
            'store_phone' => ['nullable', 'string', 'max:30'],
            'store_whatsapp' => ['nullable', 'string', 'max:30'],
            'store_address' => ['nullable', 'string', 'max:500'],
            'currency' => ['required', 'string', 'max:10'],
            'shipping_flat_rate' => ['nullable', 'numeric', 'min:0'],
            'free_shipping_min' => ['nullable', 'numeric', 'min:0'],
            'bank_accounts' => ['nullable', 'string', 'max:1000'],
            'store_map_embed' => ['nullable', 'string', 'max:2000', 'regex:#^https://(www\.)?google\.[a-z.]+/maps/embed\?#i'],
            // Tampilan share link (Open Graph)
            'seo_description' => ['nullable', 'string', 'max:300'],
            'seo_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            // Pengiriman kurir (RajaOngkir)
            'rajaongkir_api_key' => ['nullable', 'string', 'max:1000'],
            'rajaongkir_origin_id' => ['nullable', 'integer', 'min:1'],
            'rajaongkir_origin_label' => ['nullable', 'string', 'max:255'],
            'rajaongkir_couriers' => ['nullable', 'array'],
            'rajaongkir_couriers.*' => ['string', 'in:'.implode(',', array_keys(RajaOngkir::COURIERS))],
            'shipping_default_weight' => ['nullable', 'integer', 'min:1', 'max:100000'],
            // Notifikasi pesanan
            'fonnte_token' => ['nullable', 'string', 'max:1000'],
            'fonnte_group_id' => ['nullable', 'string', 'max:100', 'regex:/^[0-9-]+@g\.us$/'],
            'fonnte_group_name' => ['nullable', 'string', 'max:255'],
            'smtp_host' => ['nullable', 'string', 'max:255'],
            'smtp_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'smtp_encryption' => ['nullable', 'in:'.implode(',', array_keys(MailSettings::ENCRYPTIONS))],
            'smtp_username' => ['nullable', 'string', 'max:255'],
            'smtp_password' => ['nullable', 'string', 'max:255'],
            'mail_from_address' => ['nullable', 'email', 'max:255'],
            'mail_from_name' => ['nullable', 'string', 'max:100'],
            // Accurate Online
            'accurate_api_token' => ['nullable', 'string', 'max:4000', 'starts_with:aat.'],
            'accurate_signature_secret' => ['nullable', 'string', 'max:255', 'alpha_num'],
            'accurate_warehouse' => ['nullable', 'string', 'max:100'],
            'accurate_sync_interval' => ['nullable', 'in:'.implode(',', array_keys(AccurateStockSync::INTERVALS))],
        ], [
            'fonnte_group_id.regex' => 'ID grup WhatsApp harus berformat seperti 120363xxxxxxxx@g.us.',
            'accurate_api_token.starts_with' => 'API Token Accurate diawali "aat." — salin dari Accurate Store → API Token (tombol Copy to Clipboard).',
            'accurate_api_token.max' => 'API Token Accurate terlalu panjang (maks. 4000 karakter).',
            'accurate_signature_secret.alpha_num' => 'Signature Secret hanya berisi huruf dan angka — salin dari Area Developer → Aplikasi → API Token.',
            'store_map_embed.regex' => 'Peta harus berupa kode sematan (<iframe>) atau link embed dari Google Maps (diawali https://www.google.com/maps/embed?...). Link "maps.app.goo.gl" tidak bisa disematkan.',
        ]);

        // API key hanya diganti bila diisi (kolom dikosongkan = tetap), disimpan terenkripsi
        $apiKey = trim((string) ($data['rajaongkir_api_key'] ?? ''));
        unset($data['rajaongkir_api_key']);
        if ($request->boolean('rajaongkir_remove_key')) {
            $data['rajaongkir_api_key'] = null;
        } elseif ($apiKey !== '') {
            $data['rajaongkir_api_key'] = RajaOngkir::encryptKey($apiKey);
        }
        $data['rajaongkir_couriers'] = implode(',', $data['rajaongkir_couriers'] ?? []);
        if (empty($data['rajaongkir_origin_id'])) {
            $data['rajaongkir_origin_id'] = null;
            $data['rajaongkir_origin_label'] = null;
        }
        $data['shipping_default_weight'] = $data['shipping_default_weight'] ?? 1000;

        // Notifikasi: token & password hanya diganti bila diisi, disimpan terenkripsi
        foreach ([
            'fonnte_token' => 'fonnte_remove_token',
            'smtp_password' => 'smtp_remove_password',
            'accurate_api_token' => 'accurate_remove_credentials',
            'accurate_signature_secret' => 'accurate_remove_credentials',
        ] as $field => $remove) {
            $secret = trim((string) ($data[$field] ?? ''));
            unset($data[$field]);
            if ($request->boolean($remove)) {
                $data[$field] = null;
            } elseif ($secret !== '') {
                $data[$field] = Crypt::encryptString($secret);
            }
        }
        $data['notify_email_enabled'] = $request->boolean('notify_email_enabled') ? '1' : '0';
        $data['notify_whatsapp_enabled'] = $request->boolean('notify_whatsapp_enabled') ? '1' : '0';
        if (empty($data['fonnte_group_id'])) {
            $data['fonnte_group_name'] = null;
        }
        $data['smtp_encryption'] = $data['smtp_encryption'] ?? 'tls';
        $data['accurate_sync_enabled'] = $request->boolean('accurate_sync_enabled') ? '1' : '0';
        $data['accurate_subtract_open_orders'] = $request->boolean('accurate_subtract_open_orders') ? '1' : '0';
        $data['accurate_warehouse'] = trim((string) ($data['accurate_warehouse'] ?? '')) ?: Accurate::DEFAULT_WAREHOUSE;
        $data['accurate_sync_interval'] = $data['accurate_sync_interval'] ?? 15;

        // Gambar share link: unggahan baru menggantikan yang lama
        unset($data['seo_image']);
        $oldImage = Setting::get('seo_image');
        if ($request->hasFile('seo_image')) {
            $data['seo_image'] = $request->file('seo_image')->store('settings', 'public');
        } elseif ($request->boolean('seo_remove_image')) {
            $data['seo_image'] = null;
        }
        if (array_key_exists('seo_image', $data) && $oldImage && $oldImage !== $data['seo_image']) {
            Storage::disk('public')->delete($oldImage);
        }

        Setting::put($data);

        return back()->with('success', 'Pengaturan toko disimpan.');
    }

    /** Daftar grup WhatsApp perangkat Fonnte (refresh=1 memperbarui daftar di Fonnte dulu). */
    public function whatsappGroups(Request $request, Fonnte $fonnte): JsonResponse
    {
        try {
            return response()->json(['data' => $fonnte->groups($request->boolean('refresh'))]);
        } catch (Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /** Kirim pesan tes ke grup WhatsApp yang tersimpan. */
    public function testWhatsapp(Fonnte $fonnte): JsonResponse
    {
        if (! $fonnte->enabled()) {
            return response()->json(['message' => 'Isi token Fonnte & pilih grup WhatsApp, lalu Simpan terlebih dahulu.'], 422);
        }
        try {
            $fonnte->send($fonnte->groupId(), '✅ Tes notifikasi dari '.Setting::get('store_name', config('app.name'))
                ."\nPesan pesanan baru akan dikirim ke grup ini.");

            return response()->json(['message' => 'Pesan tes terkirim ke grup '.(Setting::get('fonnte_group_name') ?: $fonnte->groupId()).'.']);
        } catch (Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /** Kirim email tes ke email admin yang sedang login. */
    public function testEmail(Request $request, MailSettings $mail): JsonResponse
    {
        $to = $request->user()->email;
        try {
            $mail->apply();
            Mail::raw('Ini email tes dari '.Setting::get('store_name', config('app.name')).'. Bila Anda menerima email ini, pengaturan email sudah benar.',
                fn ($m) => $m->to($to)->subject('Tes email '.Setting::get('store_name', config('app.name'))));

            return response()->json(['message' => $mail->mailer() === 'log'
                ? 'SMTP belum diatur: email hanya ditulis ke log (storage/logs/laravel.log), tidak benar-benar terkirim.'
                : "Email tes terkirim ke {$to}. Periksa inbox / folder spam."]);
        } catch (Throwable $e) {
            return response()->json(['message' => 'Gagal mengirim email: '.$e->getMessage()], 422);
        }
    }

    /** Tes koneksi Accurate: data usaha, gudang, dan contoh stok satu produk. */
    public function testAccurate(Accurate $accurate): JsonResponse
    {
        if (! $accurate->configured()) {
            return response()->json(['message' => 'Isi API token & signature secret Accurate, lalu Simpan terlebih dahulu.'], 422);
        }
        try {
            $db = $accurate->database(fresh: true);
            $warehouse = $accurate->warehouse();
            $found = $accurate->findWarehouse($warehouse);
            $message = "Terhubung ke data usaha \"{$db['alias']}\". ";
            if (! $found) {
                return response()->json(['message' => $message."Tetapi gudang \"{$warehouse}\" tidak ditemukan. Periksa penulisan nama gudang."], 422);
            }
            $message .= "Gudang \"{$found['name']}\" ditemukan.";
            $sample = \App\Models\Product::whereNotNull('sku')->where('sku', '!=', '')->orderBy('id')->first();
            if ($sample) {
                $stock = $accurate->availableStock($sample->sku, $warehouse);
                $message .= " Contoh: {$sample->sku} ({$sample->name}) stok ".rtrim(rtrim(number_format($stock, 2, ',', '.'), '0'), ',').'.';
            }

            return response()->json(['message' => $message]);
        } catch (Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /** Sinkron stok semua produk dari Accurate sekarang. */
    public function syncAccurate(Accurate $accurate, AccurateStockSync $sync): RedirectResponse
    {
        if (! $accurate->configured()) {
            return back()->with('error', 'Isi API token & signature secret Accurate di Pengaturan Toko terlebih dahulu.');
        }
        $r = $sync->sync();
        $text = "Sinkron stok Accurate ({$r['warehouse']}): {$r['updated']} produk diperbarui"
            .($r['changes'] ? ', '.count($r['changes']).' stok berubah' : '')
            .($r['failed'] ? ", {$r['failed']} gagal: ".implode(' · ', array_slice($r['errors'], 0, 3)) : '.');

        return back()->with($r['failed'] && ! $r['updated'] ? 'error' : 'success', $text);
    }

    /** Ambil URL dari kode <iframe ... src="..."> atau kembalikan teks apa adanya (sudah berupa URL). */
    public static function mapEmbedUrl(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        if (preg_match('/<iframe[^>]*\ssrc=["\']([^"\']+)["\']/i', $value, $m)) {
            $value = $m[1];
        }

        return html_entity_decode($value, ENT_QUOTES | ENT_HTML5);
    }
}
