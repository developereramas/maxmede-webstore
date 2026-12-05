<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Klien Accurate Online (API token + signature).
 *
 * Pengaturan (admin > Pengaturan Toko > Integrasi Accurate Online):
 *  - accurate_api_token, accurate_signature_secret  dari account.accurate.id/developer > Aplikasi > API Token
 *    (disimpan terenkripsi; bisa juga .env ACCURATE_API_TOKEN / ACCURATE_SIGNATURE_SECRET)
 *  - accurate_warehouse  nama gudang stok webstore, default "Gudang Ecommerce"
 *
 * Header setiap permintaan:
 *   Authorization: Bearer <token>
 *   X-Api-Timestamp: <detik unix>
 *   X-Api-Signature: base64(HMAC-SHA256(timestamp, signature secret))
 * Host data usaha diambil dari api-token.do lalu disimpan di cache.
 */
class Accurate
{
    public const ACCOUNT_URL = 'https://account.accurate.id/api/api-token.do';

    public const DEFAULT_WAREHOUSE = 'Gudang Ecommerce';

    public function token(): ?string
    {
        return $this->secret('accurate_api_token') ?: (config('services.accurate.token') ?: null);
    }

    public function signatureSecret(): ?string
    {
        return $this->secret('accurate_signature_secret') ?: (config('services.accurate.signature_secret') ?: null);
    }

    public function warehouse(): string
    {
        return Setting::get('accurate_warehouse') ?: self::DEFAULT_WAREHOUSE;
    }

    public function configured(): bool
    {
        return (bool) ($this->token() && $this->signatureSecret());
    }

    /** Sinkron stok aktif: kredensial lengkap & sakelar di pengaturan dinyalakan. */
    public function stockSyncEnabled(): bool
    {
        return Setting::get('accurate_sync_enabled') === '1' && $this->configured();
    }

    /**
     * Data usaha yang dibuka token ini.
     *
     * @return array{id:mixed, alias:string, host:string}
     */
    public function database(bool $fresh = false): array
    {
        $key = 'accurate:db:'.md5((string) $this->token());
        if ($fresh) {
            Cache::forget($key);
        }

        return Cache::remember($key, now()->addHours(12), function () {
            $res = $this->send($this->request()->asForm(), 'post', self::ACCOUNT_URL);
            $db = $res['d']['database'] ?? null;
            if (! is_array($db) || empty($db['host'])) {
                throw new RuntimeException('Accurate: data usaha untuk token ini tidak ditemukan.');
            }

            return ['id' => $db['id'] ?? null, 'alias' => (string) ($db['alias'] ?? ''), 'host' => rtrim($db['host'], '/')];
        });
    }

    /** GET ke endpoint data usaha, mis. "item/get-stock.do". */
    public function get(string $endpoint, array $params = []): array
    {
        try {
            return $this->send($this->request(), 'get', $this->database()['host'].'/accurate/api/'.$endpoint, $params);
        } catch (AccurateHostException) {
            // host berpindah / sesi kedaluwarsa: ambil ulang host sekali
            return $this->send($this->request(), 'get', $this->database(fresh: true)['host'].'/accurate/api/'.$endpoint, $params);
        }
    }

    /** Stok tersedia satu barang di gudang webstore. */
    public function availableStock(string $itemNo, ?string $warehouse = null): float
    {
        $res = $this->get('item/get-stock.do', ['no' => $itemNo, 'warehouseName' => $warehouse ?? $this->warehouse()]);
        $stock = $res['d']['availableStock'] ?? null;
        if (! is_numeric($stock)) {
            throw new RuntimeException("Stok {$itemNo} tidak ada di respons Accurate.");
        }

        return (float) $stock;
    }

    /** Cari gudang dengan nama persis (untuk tes koneksi). */
    public function findWarehouse(string $name): ?array
    {
        $res = $this->get('warehouse/list.do', [
            'fields' => 'id,name,suspended',
            'filter.keywords.op' => 'CONTAIN',
            'filter.keywords.val' => $name,
            'sp.pageSize' => 50,
        ]);

        return collect($res['d'] ?? [])->first(fn ($w) => strcasecmp(trim($w['name'] ?? ''), trim($name)) === 0);
    }

    private function request(): PendingRequest
    {
        $token = $this->token();
        $secret = $this->signatureSecret();
        if (! $token || ! $secret) {
            throw new RuntimeException('API token & signature secret Accurate belum diisi.');
        }
        $timestamp = (string) time();

        return Http::withHeaders([
            'Authorization' => 'Bearer '.$token,
            'X-Api-Timestamp' => $timestamp,
            'X-Api-Signature' => base64_encode(hash_hmac('sha256', $timestamp, $secret, true)),
        ])->acceptJson()->timeout(30);
    }

    private function send(PendingRequest $http, string $method, string $url, array $data = []): array
    {
        try {
            $response = $method === 'get' ? $http->get($url, $data) : $http->post($url, $data);
        } catch (ConnectionException $e) {
            throw new RuntimeException('Accurate tidak bisa dihubungi: '.$e->getMessage());
        }

        $json = $response->json();
        $message = is_array($json) ? $this->message($json['d'] ?? null) : '';

        if (! is_array($json) || ! ($json['s'] ?? false)) {
            if (in_array($response->status(), [401, 403], true) && str_contains($url, '/accurate/api/')) {
                throw new AccurateHostException($message ?: 'Sesi Accurate kedaluwarsa.');
            }
            if ($response->status() === 429) {
                throw new RuntimeException('Accurate: terlalu banyak permintaan, coba lagi sebentar.');
            }

            throw new RuntimeException('Accurate: '.($message ?: "permintaan gagal (HTTP {$response->status()})."));
        }

        return $json;
    }

    private function message(mixed $d): string
    {
        if (is_string($d)) {
            return $d;
        }
        if (is_array($d)) {
            return collect($d)->flatten()->filter(fn ($v) => is_string($v))->implode(' ');
        }

        return '';
    }

    private function secret(string $key): ?string
    {
        $stored = Setting::get($key);
        if (! $stored) {
            return null;
        }
        try {
            return Crypt::decryptString($stored);
        } catch (DecryptException) {
            return null;
        }
    }
}
