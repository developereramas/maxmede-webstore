<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Kirim pesan WhatsApp via Fonnte (https://docs.fonnte.com).
 *
 * Pengaturan (admin > Pengaturan Toko > Notifikasi Pesanan):
 *  - fonnte_token     token perangkat Fonnte (disimpan terenkripsi; bisa juga .env FONNTE_TOKEN)
 *  - fonnte_group_id  ID grup WhatsApp tujuan, mis. 120363xxxx@g.us
 */
class Fonnte
{
    public const BASE_URL = 'https://api.fonnte.com';

    public function token(): ?string
    {
        $stored = Setting::get('fonnte_token');
        if ($stored) {
            try {
                return Crypt::decryptString($stored);
            } catch (DecryptException) {
                return null;
            }
        }

        return config('services.fonnte.token') ?: null;
    }

    public function groupId(): ?string
    {
        return Setting::get('fonnte_group_id') ?: null;
    }

    public function enabled(): bool
    {
        return (bool) ($this->token() && $this->groupId());
    }

    /** Kirim pesan teks ke nomor / ID grup. */
    public function send(string $target, string $message): array
    {
        $res = $this->post('/send', ['target' => $target, 'message' => $message, 'countryCode' => '62']);

        if (! ($res['status'] ?? $res['Status'] ?? false)) {
            throw new RuntimeException('Fonnte: '.($res['reason'] ?? $res['detail'] ?? 'pesan gagal dikirim'));
        }

        return $res;
    }

    /**
     * Daftar grup WhatsApp perangkat. refresh = perbarui dulu daftar di server Fonnte
     * (perlu setelah perangkat masuk grup baru).
     *
     * @return array<int, array{id:string, name:string}>
     */
    public function groups(bool $refresh = false): array
    {
        if ($refresh) {
            $this->post('/fetch-group');
        }
        $res = $this->post('/get-whatsapp-group');

        if (! ($res['status'] ?? false)) {
            $reason = $res['detail'] ?? $res['reason'] ?? 'gagal mengambil daftar grup';
            throw new RuntimeException($reason === 'you have no whatsapp group yet'
                ? 'Perangkat belum tergabung di grup WhatsApp mana pun (atau klik "Perbarui daftar grup").'
                : 'Fonnte: '.$reason);
        }

        return collect($res['data'] ?? [])
            ->map(fn ($g) => ['id' => (string) ($g['id'] ?? ''), 'name' => (string) ($g['name'] ?? $g['id'] ?? '')])
            ->filter(fn ($g) => $g['id'] !== '')
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->all();
    }

    private function post(string $path, array $data = []): array
    {
        $token = $this->token();
        if (! $token) {
            throw new RuntimeException('Token Fonnte belum diisi.');
        }

        try {
            $response = Http::baseUrl(self::BASE_URL)
                ->withHeaders(['Authorization' => $token])
                ->acceptJson()
                ->timeout(20)
                ->asForm()
                ->post($path, $data);
        } catch (ConnectionException $e) {
            throw new RuntimeException('Fonnte tidak bisa dihubungi: '.$e->getMessage());
        }

        $json = $response->json();
        if (! is_array($json)) {
            throw new RuntimeException("Fonnte: respons tidak dikenal (HTTP {$response->status()}).");
        }

        return $json;
    }
}
