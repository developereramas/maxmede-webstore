<?php

namespace App\Http\Controllers;

use App\Services\ShareMeta;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Menyajikan index.html webstore (hasil build React) dengan meta Open Graph per halaman,
 * agar link yang dibagikan ke WhatsApp/Facebook/Telegram tampil dengan judul, deskripsi & gambar.
 *
 * Di VPS, nginx meneruskan semua halaman webstore (yang bukan file statis) ke
 * /_storefront/{path} — lihat docker/nginx.conf.
 */
class StorefrontController extends Controller
{
    public function __invoke(Request $request, ShareMeta $share, ?string $path = null): Response
    {
        $file = config('app.frontend_index');
        $html = is_file($file) ? file_get_contents($file) : null;
        if (! $html) {
            abort(404);
        }

        try {
            $html = $share->render($html, $share->forPath((string) $path, $request->query()));
        } catch (Throwable $e) {
            // Gagal menyusun meta tidak boleh membuat webstore tidak bisa dibuka
            Log::warning('Meta share link gagal: '.$e->getMessage(), ['path' => $path]);
        }

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Cache-Control' => 'no-cache',
        ]);
    }
}
