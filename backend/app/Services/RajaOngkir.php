<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Ongkos kirim kurir via RajaOngkir (Komerce) API V2.
 *
 * Pengaturan (admin > Pengaturan Toko > Pengiriman):
 *  - rajaongkir_api_key   API key "Shipping Cost" dari dashboard Komerce (disimpan terenkripsi;
 *                         bisa juga lewat .env RAJAONGKIR_API_KEY)
 *  - rajaongkir_origin_id ID kecamatan/kelurahan asal pengiriman (gudang toko)
 *  - rajaongkir_couriers  kode kurir yang ditawarkan, dipisah koma (jne,sicepat,jnt,...)
 *  - shipping_default_weight  berat (gram) untuk produk yang beratnya belum diisi
 *
 * Bila belum lengkap, toko memakai ongkir flat seperti sebelumnya.
 * Hasil pencarian tujuan & tarif disimpan di cache agar kuota API hemat.
 */
class RajaOngkir
{
    public const BASE_URL = 'https://rajaongkir.komerce.id/api/v1';

    public const COURIERS = [
        'jne' => 'JNE',
        'sicepat' => 'SiCepat',
        'jnt' => 'J&T Express',
        'tiki' => 'TIKI',
        'pos' => 'POS Indonesia',
        'ninja' => 'Ninja Xpress',
        'lion' => 'Lion Parcel',
        'ide' => 'ID Express',
        'sap' => 'SAP Express',
        'spx' => 'SPX Express',
        'wahana' => 'Wahana',
        'sentral' => 'Sentral Cargo',
        'rex' => 'REX',
    ];

    public const DEFAULT_COURIERS = ['jne', 'sicepat', 'jnt', 'pos', 'tiki'];

    public function apiKey(): ?string
    {
        $stored = Setting::get('rajaongkir_api_key');
        if ($stored) {
            try {
                return Crypt::decryptString($stored);
            } catch (DecryptException) {
                return null;
            }
        }

        return config('services.rajaongkir.key') ?: null;
    }

    public static function encryptKey(string $key): string
    {
        return Crypt::encryptString($key);
    }

    public function originId(): ?int
    {
        $id = (int) Setting::get('rajaongkir_origin_id');

        return $id > 0 ? $id : null;
    }

    /** @return array<int, string> kode kurir aktif */
    public function couriers(): array
    {
        $saved = Setting::get('rajaongkir_couriers');
        $codes = $saved === null ? self::DEFAULT_COURIERS : array_filter(explode(',', $saved));

        return array_values(array_intersect($codes, array_keys(self::COURIERS)));
    }

    /** Siap dipakai bila API key, asal pengiriman dan minimal satu kurir sudah diatur. */
    public function enabled(): bool
    {
        return $this->apiKey() && $this->originId() && $this->couriers();
    }

    public function defaultWeight(): int
    {
        return max(1, (int) Setting::get('shipping_default_weight', 1000));
    }

    /**
     * Cari kecamatan/kelurahan tujuan, mis. "serpong".
     *
     * @return array<int, array{id:int, label:string, province:?string, city:?string, district:?string, subdistrict:?string, zip_code:?string}>
     */
    public function searchDestinations(string $search, int $limit = 10): array
    {
        $search = trim(preg_replace('/\s+/', ' ', $search));

        return Cache::remember('rajaongkir:dest:'.md5(mb_strtolower($search).'|'.$limit), now()->addDay(), function () use ($search, $limit) {
            $data = $this->request('get', '/destination/domestic-destination', ['search' => $search, 'limit' => $limit, 'offset' => 0]);

            return collect($data)->map(fn ($d) => [
                'id' => (int) ($d['id'] ?? 0),
                'label' => (string) ($d['label'] ?? collect([
                    $d['subdistrict_name'] ?? null, $d['district_name'] ?? null, $d['city_name'] ?? null,
                    $d['province_name'] ?? null, $d['zip_code'] ?? null,
                ])->filter()->implode(', ')),
                'province' => $d['province_name'] ?? null,
                'city' => $d['city_name'] ?? null,
                'district' => $d['district_name'] ?? null,
                'subdistrict' => $d['subdistrict_name'] ?? null,
                'zip_code' => isset($d['zip_code']) && $d['zip_code'] !== '0' ? (string) $d['zip_code'] : null,
            ])->filter(fn ($d) => $d['id'] > 0)->values()->all();
        });
    }

    /**
     * Semua layanan kurir aktif dari asal toko ke tujuan, termurah dulu.
     *
     * @return array<int, array{code:string, courier:string, service:string, description:string, cost:float, etd:?string}>
     */
    public function rates(int $destinationId, int $weight): array
    {
        $origin = $this->originId();
        $couriers = $this->couriers();
        $weight = max(1, $weight);
        $key = 'rajaongkir:cost:'.md5(implode('|', [$origin, $destinationId, $weight, implode(':', $couriers)]));

        return Cache::remember($key, now()->addMinutes(30), function () use ($origin, $destinationId, $weight, $couriers) {
            $data = $this->request('post', '/calculate/domestic-cost', [
                'origin' => $origin,
                'destination' => $destinationId,
                'weight' => $weight,
                'courier' => implode(':', $couriers),
                'price' => 'lowest',
            ]);

            return collect($data)
                ->map(function ($r) {
                    $code = strtolower((string) ($r['code'] ?? ''));

                    return [
                        'code' => $code,
                        'courier' => self::COURIERS[$code] ?? (string) ($r['name'] ?? strtoupper($code)),
                        'service' => (string) ($r['service'] ?? ''),
                        'description' => (string) ($r['description'] ?? ''),
                        'cost' => (float) ($r['cost'] ?? 0),
                        'etd' => self::formatEtd($r['etd'] ?? null),
                    ];
                })
                ->filter(fn ($r) => $r['code'] !== '' && $r['service'] !== '' && $r['cost'] > 0)
                ->unique(fn ($r) => $r['code'].'|'.$r['service'])
                ->sortBy('cost')
                ->values()
                ->all();
        });
    }

    /** Satu layanan kurir tertentu (dipakai server untuk menghitung ongkir saat checkout). */
    public function rate(int $destinationId, int $weight, string $courier, string $service): ?array
    {
        return collect($this->rates($destinationId, $weight))
            ->first(fn ($r) => $r['code'] === strtolower($courier) && strcasecmp($r['service'], $service) === 0);
    }

    /** "2-3 day" / "2-3" -> "2-3 hari". */
    public static function formatEtd(mixed $etd): ?string
    {
        $etd = trim((string) $etd);
        if ($etd === '') {
            return null;
        }
        $etd = trim(preg_replace('/\b(days?|hari)\b/i', '', $etd));

        return $etd === '' ? null : $etd.' hari';
    }

    /** @return array<int, mixed> isi "data" dari respons API */
    private function request(string $method, string $path, array $params): array
    {
        $key = $this->apiKey();
        if (! $key) {
            throw new ShippingException('Pengiriman kurir belum diatur.');
        }

        try {
            $http = Http::baseUrl(self::BASE_URL)->withHeaders(['key' => $key])->acceptJson()->timeout(15);
            $response = $method === 'get' ? $http->get($path, $params) : $http->asForm()->post($path, $params);
        } catch (ConnectionException $e) {
            Log::warning('RajaOngkir tidak bisa dihubungi: '.$e->getMessage());
            throw new ShippingException('Layanan cek ongkir sedang tidak bisa dihubungi. Coba lagi sebentar.');
        }

        $message = (string) $response->json('meta.message', '');

        // "Data tidak ditemukan" dikembalikan sebagai 404: anggap hasil kosong
        if ($response->status() === 404) {
            return [];
        }
        if ($response->failed()) {
            Log::warning("RajaOngkir {$path} gagal ({$response->status()}): {$message}");
            throw new ShippingException(match (true) {
                in_array($response->status(), [401, 403]) => 'API key RajaOngkir tidak valid.',
                $response->status() === 429 => 'Batas pemakaian API RajaOngkir tercapai. Coba lagi nanti.',
                default => 'Ongkos kirim tidak bisa dihitung saat ini'.($message ? " ({$message})" : '').'.',
            });
        }

        $data = $response->json('data');

        return is_array($data) ? $data : [];
    }
}
