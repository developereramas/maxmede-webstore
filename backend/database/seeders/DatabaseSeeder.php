<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\Setting;
use App\Models\Tax;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // --- Akun backend ---
        User::updateOrCreate(['email' => 'admin@maxmede.test'], [
            'name' => 'Administrator', 'role' => 'admin', 'is_active' => true,
            'password' => 'password', 'email_verified_at' => now(),
        ]);
        User::updateOrCreate(['email' => 'staff@maxmede.test'], [
            'name' => 'Staff Toko', 'role' => 'staff', 'is_active' => true,
            'password' => 'password', 'email_verified_at' => now(),
        ]);

        Setting::put([
            'store_name' => 'Max Mede',
            'store_tagline' => 'Belanja kebutuhan harian, cepat & hemat',
            'store_email' => 'cs@maxmede.test',
            'store_phone' => '021-0000000',
            'store_whatsapp' => '6281200000000',
            'store_address' => 'Jakarta, Indonesia',
            'currency' => 'IDR',
            'shipping_flat_rate' => 15000,
            'free_shipping_min' => 250000,
            'bank_accounts' => 'BCA 0000000000 a.n. Max Mede',
        ]);

        if (Product::exists()) {
            return; // data contoh hanya sekali
        }

        $ppn = Tax::create(['name' => 'PPN', 'rate' => 11, 'is_active' => true]);

        $catalog = [
            'Sayur & Buah' => ['Bayam Segar' => 8000, 'Wortel Lokal 500g' => 12000, 'Apel Fuji 1kg' => 45000, 'Pisang Cavendish' => 28000],
            'Minuman' => ['Kopi Susu Botol' => 15000, 'Teh Hijau 350ml' => 7000, 'Air Mineral 1.5L' => 6000],
            'Daging & Seafood' => ['Dada Ayam 1kg' => 55000, 'Udang Vaname 500g' => 70000, 'Daging Sapi Giling 500g' => 75000],
            'Sarapan' => ['Roti Gandum' => 22000, 'Sereal Cokelat 300g' => 38000, 'Selai Kacang' => 32000],
            'Susu & Olahan' => ['Susu UHT 1L' => 19000, 'Keju Cheddar 165g' => 27000, 'Yogurt Plain' => 16000],
        ];
        $brands = collect(['Segar Farm', 'Nusantara Food', 'Kopiku', 'DailyMilk'])
            ->map(fn ($b) => Brand::create(['name' => $b, 'slug' => Str::slug($b), 'is_active' => true]));

        $sort = 0;
        $products = collect();
        foreach ($catalog as $catName => $items) {
            $cat = Category::create(['name' => $catName, 'slug' => Str::slug($catName), 'sort_order' => ++$sort, 'is_active' => true]);
            foreach ($items as $name => $price) {
                $products->push(Product::create([
                    'category_id' => $cat->id,
                    'brand_id' => $brands->random()->id,
                    'tax_id' => $ppn->id,
                    'name' => $name,
                    'slug' => Str::slug($name),
                    'sku' => 'SKU-'.strtoupper(Str::random(6)),
                    'unit' => 'pcs',
                    'short_description' => $name.' kualitas terbaik.',
                    'description' => 'Deskripsi lengkap untuk '.$name.'.',
                    'price' => $price,
                    'sale_price' => fake()->boolean(30) ? round($price * 0.9, -2) : null,
                    'stock' => fake()->numberBetween(0, 120),
                    'weight' => fake()->numberBetween(100, 1500),
                    'status' => 'published',
                    'is_featured' => fake()->boolean(25),
                ]));
            }
        }

        Coupon::create([
            'code' => 'HEMAT10', 'title' => 'Diskon 10%', 'type' => 'percent', 'value' => 10,
            'min_purchase' => 100000, 'max_discount' => 25000, 'is_active' => true,
            'expires_at' => now()->addMonths(3),
        ]);

        // --- Customer, pesanan & ulasan contoh ---
        $customers = User::factory(12)->create(['role' => 'customer']);
        $statuses = array_keys(Order::STATUSES);

        foreach (range(1, 40) as $i) {
            $customer = $customers->random();
            $created = now()->subDays(fake()->numberBetween(0, 330));
            $status = fake()->randomElement($statuses);
            $paid = in_array($status, ['processing', 'shipped', 'delivered'], true);

            $lines = $products->random(fake()->numberBetween(1, 4));
            $subtotal = 0;
            $items = [];
            foreach ($lines as $p) {
                $qty = fake()->numberBetween(1, 3);
                $price = $p->finalPrice();
                $subtotal += $price * $qty;
                $items[] = ['product_id' => $p->id, 'product_name' => $p->name, 'sku' => $p->sku, 'price' => $price, 'quantity' => $qty, 'subtotal' => $price * $qty];
            }
            $tax = round($subtotal * 0.11, 2);
            $shipping = $subtotal >= 250000 ? 0 : 15000;

            $order = Order::create([
                'order_number' => Order::generateNumber(),
                'user_id' => $customer->id,
                'customer_name' => $customer->name,
                'customer_email' => $customer->email,
                'customer_phone' => '08'.fake()->numerify('##########'),
                'shipping_address' => fake()->streetAddress(),
                'shipping_city' => fake()->city(),
                'shipping_postal_code' => fake()->postcode(),
                'subtotal' => $subtotal,
                'tax' => $tax,
                'shipping_cost' => $shipping,
                'total' => $subtotal + $tax + $shipping,
                'status' => $status,
                'payment_status' => $paid ? 'paid' : 'unpaid',
                'payment_method' => 'Transfer Bank',
                'paid_at' => $paid ? $created : null,
            ]);
            $order->forceFill(['created_at' => $created, 'updated_at' => $created])->save();
            $order->items()->createMany($items);
            $order->histories()->create(['status' => 'pending', 'note' => 'Pesanan dibuat']);
        }

        foreach ($products->random(10) as $p) {
            Review::create([
                'product_id' => $p->id,
                'user_id' => $customers->random()->id,
                'rating' => fake()->numberBetween(3, 5),
                'comment' => fake()->randomElement(['Produk bagus, sesuai deskripsi.', 'Pengiriman cepat!', 'Kualitas oke, harga bersaing.', 'Akan beli lagi.']),
                'is_approved' => fake()->boolean(70),
            ]);
        }

        $this->call(DemoImageSeeder::class);
        $this->call(BannerSeeder::class);
    }
}
