<?php

namespace Database\Seeders;

use App\Models\Banner;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Slide awal untuk Main Slider dan Special Promotion.
 * Hanya mengisi bila tabel ws_banners masih kosong, jadi aman dijalankan ulang.
 * Gambar diambil dari database/seeders/assets/banners.
 */
class BannerSeeder extends Seeder
{
    public function run(): void
    {
        if (Banner::exists()) {
            $this->command?->info('Banner sudah ada, dilewati.');

            return;
        }

        $slides = [
            ['main', 'main-1.jpg', [
                'title' => 'Belanja kebutuhan harian',
                'button_text' => 'Belanja Sekarang', 'link_url' => '/shop',
            ]],
            ['main', 'main-2.jpg', [
                'title' => 'Kacang & biji pilihan untuk camilan sehat',
                'button_text' => 'Lihat Produk', 'link_url' => '/shop',
            ]],
            ['promo', 'promo-1.jpg', [
                'title' => 'PROMO', 'subtitle' => 'Harga Spesial',
                'description' => 'Produk pilihan dengan harga diskon',
                'button_text' => 'Lihat Promo', 'link_url' => '/shop?on_sale=1',
            ]],
            ['promo', 'promo-2.jpg', [
                'title' => 'Produk Unggulan', 'subtitle' => 'Pilihan Terbaik',
                'description' => 'Paling banyak dicari pelanggan kami',
                'button_text' => 'Belanja', 'link_url' => '/shop?featured=1',
            ]],
        ];

        $order = ['main' => 0, 'promo' => 0];
        foreach ($slides as [$type, $file, $fields]) {
            $path = 'banners/seed-'.$file;
            Storage::disk('public')->put($path, file_get_contents(__DIR__.'/assets/banners/'.$file));

            Banner::create($fields + [
                'type' => $type,
                'image' => $path,
                'text_theme' => 'dark',
                'sort_order' => ++$order[$type],
                'is_active' => true,
            ]);
        }

        $this->command?->info('4 slide banner dibuat.');
    }
}
