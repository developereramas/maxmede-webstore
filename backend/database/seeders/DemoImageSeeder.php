<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Memberi gambar contoh (dari template Fastkart) ke produk & kategori yang BELUM punya gambar.
 * Data yang sudah punya gambar tidak disentuh.
 *
 * php artisan db:seed --class=DemoImageSeeder
 */
class DemoImageSeeder extends Seeder
{
    public function run(): void
    {
        $template = base_path('../template-fastkart/assets');
        if (! File::isDirectory($template)) {
            $this->command?->warn('Folder template-fastkart tidak ditemukan, gambar demo dilewati.');

            return;
        }

        $disk = Storage::disk('public');

        $productImages = collect(File::files($template.'/images/vegetable/product'))
            ->sortBy(fn ($f) => (int) $f->getFilenameWithoutExtension())->values();

        foreach (Product::whereNull('thumbnail')->orderBy('id')->get() as $i => $product) {
            $file = $productImages[$i % $productImages->count()];
            $path = 'demo/products/'.$file->getFilename();
            if (! $disk->exists($path)) {
                $disk->put($path, File::get($file->getPathname()));
            }
            $product->update(['thumbnail' => $path]);
        }

        $icons = [
            'sayur' => 'vegetable', 'buah' => 'vegetable', 'minum' => 'cup', 'daging' => 'meats',
            'seafood' => 'meats', 'sarapan' => 'breakfast', 'susu' => 'milk', 'snack' => 'biscuit',
            'beku' => 'frozen', 'hewan' => 'pet',
        ];
        foreach (Category::whereNull('image')->get() as $category) {
            $icon = collect($icons)->first(fn ($svg, $word) => str_contains(strtolower($category->name), $word)) ?? 'grocery';
            $path = "demo/categories/{$icon}.svg";
            if (! $disk->exists($path)) {
                $disk->put($path, File::get("{$template}/svg/1/{$icon}.svg"));
            }
            $category->update(['image' => $path]);
        }
    }
}
