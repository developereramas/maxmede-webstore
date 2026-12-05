<?php

namespace App\Services;

use App\Models\Banner;
use App\Models\Brand;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Meta Open Graph untuk halaman webstore (React/SPA).
 *
 * Bot WhatsApp, Facebook, Telegram, X, dll. tidak menjalankan JavaScript, jadi judul,
 * deskripsi & gambar pratinjau link harus sudah ada di HTML yang dikirim server.
 * Server menyisipkannya ke index.html hasil build React sesuai halaman yang dibuka.
 */
class ShareMeta
{
    public const START = '<!-- share-meta -->';

    public const END = '<!-- /share-meta -->';

    /** Lebar maksimum gambar pratinjau (px). */
    public const IMAGE_WIDTH = 1200;

    /**
     * @return array{title:string, description:string, url:string, type:string, image:?array, price:?float}
     */
    public function forPath(string $path, array $query = []): array
    {
        $store = Setting::get('store_name') ?: config('app.name');
        $tagline = Setting::get('store_tagline');
        $path = trim($path, '/');
        $meta = [
            'title' => $store.($tagline ? ' - '.$tagline : ''),
            'description' => $this->defaultDescription($store, $tagline),
            'url' => $this->url($path),
            'type' => 'website',
            'image' => null,
            'price' => null,
        ];

        if (preg_match('#^product/([^/]+)$#', $path, $m) && $product = Product::published()->with('images')->where('slug', urldecode($m[1]))->first()) {
            $price = $product->finalPrice();
            $off = $product->price > 0 && $price < $product->price ? (int) round(100 - $price / $product->price * 100) : 0;
            $about = $this->clean($product->short_description ?: $product->description);

            return array_merge($meta, [
                'title' => $product->name.' | '.$store,
                'description' => Str::limit(rupiah($price).($off ? " (hemat {$off}%)" : '').' - '.($about ?: "Beli {$product->name} di {$store}."), 200),
                'type' => 'product',
                'image' => $this->image($product->thumbnail ?: $product->images->sortBy('sort_order')->first()?->path, $product->name),
                'price' => $price,
            ]);
        }

        if (preg_match('#^brands/([^/]+)$#', $path, $m) && $brand = Brand::where('is_active', true)->where('slug', urldecode($m[1]))
            ->withCount(['products' => fn ($q) => $q->where('status', 'published')])->first()) {
            return array_merge($meta, [
                'title' => $brand->name.' | '.$store,
                'description' => "Belanja produk {$brand->name} ({$brand->products_count} produk) di {$store}. Pesan online, kirim ke seluruh Indonesia.",
                'image' => $this->image($brand->logo, $brand->name) ?? $this->defaultImage($store),
            ]);
        }

        $page = match ($path) {
            'shop' => ! empty($query['q']) ? 'Hasil pencarian "'.Str::limit($this->clean($query['q']), 60).'"' : 'Belanja',
            'flash-sale' => 'Flash Sale',
            'brands' => 'Brand',
            'contact' => 'Hubungi Kami',
            'cart' => 'Keranjang',
            'wishlist' => 'Wishlist',
            'login' => 'Masuk',
            'register' => 'Daftar',
            default => null,
        };
        if ($page) {
            $meta['title'] = $page.' | '.$store;
        }
        $meta['image'] = $this->defaultImage($store);

        return $meta;
    }

    /** Sisipkan meta ke index.html (menggantikan blok bawaan & <title>). */
    public function render(string $html, array $meta): string
    {
        $e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $tags = [
            '<meta name="description" content="'.$e($meta['description']).'" />',
            '<link rel="canonical" href="'.$e($meta['url']).'" />',
            '<meta property="og:site_name" content="'.$e(Setting::get('store_name') ?: config('app.name')).'" />',
            '<meta property="og:locale" content="id_ID" />',
            '<meta property="og:type" content="'.$e($meta['type']).'" />',
            '<meta property="og:title" content="'.$e($meta['title']).'" />',
            '<meta property="og:description" content="'.$e($meta['description']).'" />',
            '<meta property="og:url" content="'.$e($meta['url']).'" />',
            '<meta name="twitter:card" content="'.($meta['image'] ? 'summary_large_image' : 'summary').'" />',
            '<meta name="twitter:title" content="'.$e($meta['title']).'" />',
            '<meta name="twitter:description" content="'.$e($meta['description']).'" />',
        ];
        if ($img = $meta['image']) {
            array_push($tags,
                '<meta property="og:image" content="'.$e($img['url']).'" />',
                '<meta property="og:image:secure_url" content="'.$e($img['url']).'" />',
                '<meta property="og:image:alt" content="'.$e($img['alt']).'" />',
                '<meta name="twitter:image" content="'.$e($img['url']).'" />',
            );
            if (! empty($img['width'])) {
                array_push($tags,
                    '<meta property="og:image:type" content="'.$e($img['type']).'" />',
                    '<meta property="og:image:width" content="'.(int) $img['width'].'" />',
                    '<meta property="og:image:height" content="'.(int) $img['height'].'" />',
                );
            }
        }
        if ($meta['price'] !== null) {
            array_push($tags,
                '<meta property="product:price:amount" content="'.round($meta['price']).'" />',
                '<meta property="product:price:currency" content="IDR" />',
            );
        }
        $block = self::START."\n  ".implode("\n  ", $tags)."\n  ".self::END;

        $html = preg_replace('#<title>.*?</title>#s', '<title>'.$e($meta['title']).'</title>', $html, 1);
        $start = strpos($html, self::START);
        $end = strpos($html, self::END);
        if ($start !== false && $end !== false && $end > $start) {
            return substr($html, 0, $start).$block.substr($html, $end + strlen(self::END));
        }

        return str_replace('</head>', '  '.$block."\n</head>", $html);
    }

    /**
     * Gambar pratinjau: dikonversi sekali ke JPG (WhatsApp tidak selalu menampilkan WebP)
     * dan disimpan di storage/app/public/share/.
     *
     * @return array{url:string, alt:string, type?:string, width?:int, height?:int}|null
     */
    public function image(?string $storagePath, string $alt): ?array
    {
        if (! $storagePath) {
            return null;
        }
        $disk = Storage::disk('public');
        if (! $disk->exists($storagePath)) {
            return null;
        }
        $original = ['url' => $this->absolute($disk->url($storagePath)), 'alt' => $alt];

        try {
            $target = 'share/'.sha1($storagePath.'|'.$disk->lastModified($storagePath)).'.jpg';
            if (! $disk->exists($target)) {
                if (! $this->convert($disk->path($storagePath), $disk->path($target))) {
                    return $original;
                }
            }
            [$w, $h] = getimagesize($disk->path($target));

            return ['url' => $this->absolute($disk->url($target)), 'alt' => $alt, 'type' => 'image/jpeg', 'width' => $w, 'height' => $h];
        } catch (Throwable) {
            return $original;
        }
    }

    private function convert(string $source, string $target): bool
    {
        if (! function_exists('imagecreatefromstring') || ! ($data = @file_get_contents($source)) || ! ($src = @imagecreatefromstring($data))) {
            return false;
        }
        $w = imagesx($src);
        $h = imagesy($src);
        $scale = min(1, self::IMAGE_WIDTH / max(1, $w));
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));
        $dst = imagecreatetruecolor($nw, $nh);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255)); // latar putih untuk gambar transparan
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        if (! is_dir(dirname($target))) {
            mkdir(dirname($target), 0775, true);
        }
        $ok = imagejpeg($dst, $target, 85);
        imagedestroy($src);
        imagedestroy($dst);

        return $ok;
    }

    private function defaultImage(string $store): ?array
    {
        $path = Setting::get('seo_image');
        if (! $path) {
            $banner = Banner::live()->ordered()->whereNotNull('image')->first();
            $path = $banner?->image;
        }

        return $this->image($path, $store);
    }

    private function defaultDescription(string $store, ?string $tagline): string
    {
        $custom = $this->clean(Setting::get('seo_description'));

        return $custom ?: "Belanja kacang mede, almond & camilan sehat berkualitas di {$store}".($tagline ? " - {$tagline}" : '').'. Pesan online, kirim ke seluruh Indonesia.';
    }

    private function url(string $path): string
    {
        $base = rtrim((string) config('app.frontend_url'), '/');

        return $base.($path === '' ? '/' : '/'.$path);
    }

    /** og:image wajib URL lengkap (https://...), bukan /storage/... */
    private function absolute(string $url): string
    {
        return preg_match('#^https?://#i', $url) ? $url : url($url);
    }

    private function clean(?string $text): string
    {
        return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }
}
