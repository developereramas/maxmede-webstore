<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\FlashSaleItem;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Support\Collection;

/**
 * Menghitung harga keranjang di server. Harga, stok, pajak, kupon, dan ongkir
 * selalu diambil dari database, tidak pernah dari kiriman browser.
 *
 * Aturan:
 *  - harga baris = harga diskon produk (bila ada) x qty
 *  - baris yang dibeli lewat Flash Sale (flash = true) memakai harga flash sale selama
 *    berlangsung & kuota cukup; kuota flash sale tidak berlaku untuk pembelian biasa
 *  - voucher (kupon) ada 3 jenis:
 *      product  = potongan harga produk tertentu (atau semua produk), tidak berlaku untuk baris flash sale
 *      order    = potongan dari subtotal belanja
 *      shipping = potongan ongkos kirim
 *  - pajak = tarif pajak produk x subtotal baris, dikurangi proporsional dengan diskon belanja
 *  - ongkir = tarif kurir RajaOngkir yang dipilih (bila sudah diatur di admin), atau ongkir flat;
 *    gratis bila subtotal >= batas gratis ongkir
 */
class CartPricing
{
    public function __construct(private RajaOngkir $rajaOngkir) {}

    /**
     * @param  array<int, array{product_id:int, quantity:int, flash?:bool}>  $items
     *         flash = true bila produk dimasukkan ke keranjang dari halaman/bagian Flash Sale.
     *         Hanya baris flash yang mendapat harga flash sale dan memakai kuota flash sale;
     *         baris biasa selalu memakai harga normal produk.
     * @param  bool  $lockStock  kunci baris produk (dipakai saat checkout di dalam transaksi)
     * @param  array{destination_id?:int, courier?:string, service?:string}|null  $shipping  layanan kurir pilihan pembeli
     */
    public function quote(array $items, ?string $couponCode = null, bool $lockStock = false, ?array $shipping = null): array
    {
        // Satu baris per (produk, flash/biasa)
        $rows = collect($items)
            ->filter(fn ($i) => isset($i['product_id'], $i['quantity']) && (int) $i['quantity'] > 0)
            ->groupBy(fn ($i) => (int) $i['product_id'].':'.(empty($i['flash']) ? 0 : 1))
            ->map(fn (Collection $g, string $key) => [
                'product_id' => (int) explode(':', $key)[0],
                'flash' => str_ends_with($key, ':1'),
                'quantity' => (int) $g->sum('quantity'),
            ])
            ->values();

        $ids = $rows->pluck('product_id')->unique();
        $query = Product::published()->with('tax')->whereIn('id', $ids);
        if ($lockStock) {
            $query->lockForUpdate();
        }
        $products = $query->get()->keyBy('id');
        $flash = $rows->contains('flash', true)
            ? FlashSaleItem::liveFor($rows->where('flash', true)->pluck('product_id'), $lockStock)
            : collect();
        $qtyByProduct = $rows->groupBy('product_id')->map(fn ($g) => $g->sum('quantity'));

        $lines = [];
        $errors = [];
        $notices = [];
        $subtotal = 0.0;
        $taxBase = 0.0;
        $weight = 0;
        $stockChecked = [];
        $defaultWeight = $this->rajaOngkir->defaultWeight();

        foreach ($rows as $row) {
            $id = $row['product_id'];
            $qty = $row['quantity'];
            $product = $products->get($id);
            if (! $product) {
                $errors[] = ['product_id' => $id, 'message' => 'Produk tidak tersedia lagi.'];

                continue;
            }

            // Stok dicek per produk (gabungan baris flash + biasa)
            $totalQty = $qtyByProduct[$id];
            if ($product->stock < $totalQty && ! isset($stockChecked[$id])) {
                $stockChecked[$id] = true;
                $errors[] = [
                    'product_id' => $id,
                    'message' => $product->stock > 0
                        ? "Stok {$product->name} tinggal {$product->stock}."
                        : "{$product->name} sedang habis.",
                ];
            }

            $flashItem = $row['flash'] ? $flash->get($id) : null;
            if ($row['flash'] && ! $flashItem) {
                $notices[] = "Flash sale {$product->name} sudah berakhir atau kuotanya habis, harga kembali normal.";
            }
            $quotaLeft = $flashItem?->quotaLeft();
            if ($flashItem && $quotaLeft !== null && $quotaLeft < $qty) {
                $errors[] = [
                    'product_id' => $id,
                    'flash' => true,
                    'message' => "Kuota flash sale {$product->name} tinggal {$quotaLeft}. Kurangi jumlahnya.",
                ];
            }

            $price = $flashItem ? min((float) $flashItem->flash_price, $product->finalPrice()) : $product->finalPrice();
            $lineTotal = round($price * $qty, 2);
            $subtotal += $lineTotal;
            $taxBase += $lineTotal * ((float) ($product->tax?->is_active ? $product->tax->rate : 0) / 100);
            $weight += ($product->weight > 0 ? $product->weight : $defaultWeight) * $qty;

            $lines[] = [
                'product_id' => $product->id,
                'flash' => $row['flash'],
                'name' => $product->name,
                'slug' => $product->slug,
                'sku' => $product->sku,
                'unit' => $product->unit,
                'thumbnail' => $product->thumbnailUrl(),
                'price' => (float) $product->price,
                'final_price' => $price,
                'flash_sale_item_id' => $flashItem?->id,
                'flash_sale' => (bool) $flashItem,
                'flash_quota_left' => $quotaLeft,
                'quantity' => $qty,
                'stock' => $product->stock,
                'subtotal' => $lineTotal,
            ];
        }

        // Ongkos kirim
        $ship = $this->shipping($subtotal, $weight, $shipping);

        // Voucher
        $coupon = null;
        $discount = 0.0;          // potongan belanja (produk / total transaksi)
        $shippingDiscount = 0.0;  // potongan ongkir
        $couponMessage = null;
        if ($couponCode) {
            $coupon = Coupon::with('products:id')->where('code', strtoupper(trim($couponCode)))->first();
            if (! $coupon) {
                $couponMessage = 'Kode kupon tidak ditemukan.';
            } elseif (! $coupon->isValidFor($subtotal)) {
                $couponMessage = $subtotal < (float) $coupon->min_purchase
                    ? 'Minimal belanja untuk kupon ini '.rupiah($coupon->min_purchase).'.'
                    : 'Kupon sudah tidak berlaku.';
                $coupon = null;
            } else {
                [$discount, $shippingDiscount, $couponMessage, $valid] = $this->applyCoupon($coupon, $lines, $subtotal, $ship);
                if (! $valid) {
                    $coupon = null;
                }
            }
        }

        $taxRatio = $subtotal > 0 ? ($subtotal - $discount) / $subtotal : 0;
        $tax = round($taxBase * $taxRatio, 2);
        $shippingCost = $ship['cost'] ?? 0.0;

        return [
            'lines' => $lines,
            'errors' => $errors,
            'notices' => $notices,
            'coupon' => $coupon ? [
                'id' => $coupon->id,
                'code' => $coupon->code,
                'title' => $coupon->title,
                'scope' => $coupon->scope,
                'scope_label' => $coupon->scopeLabel(),
            ] : null,
            'coupon_message' => $couponMessage,
            'subtotal' => round($subtotal, 2),
            'discount' => $discount,
            'tax' => $tax,
            'shipping' => $ship['cost'],              // null = kurir belum dipilih
            'shipping_discount' => $shippingDiscount,
            'shipping_info' => $ship,
            'weight' => $weight,
            'total' => round($subtotal - $discount + $tax + $shippingCost - $shippingDiscount, 2),
            'free_shipping_min' => $ship['free_min'],
        ];
    }

    /**
     * Ongkos kirim keranjang.
     *
     * @return array{mode:string, cost:?float, original_cost:?float, free:bool, free_min:float, selected:?array, error:?string}
     *         mode "courier" = tarif kurir RajaOngkir, "flat" = ongkir flat toko
     */
    private function shipping(float $subtotal, int $weight, ?array $choice): array
    {
        $freeMin = (float) Setting::get('free_shipping_min', 0);
        $free = $subtotal > 0 && $freeMin > 0 && $subtotal >= $freeMin;
        $info = ['mode' => 'flat', 'cost' => 0.0, 'original_cost' => 0.0, 'free' => $free, 'free_min' => $freeMin, 'selected' => null, 'error' => null];

        if ($subtotal <= 0) {
            return $info;
        }

        if (! $this->rajaOngkir->enabled()) {
            $flat = (float) Setting::get('shipping_flat_rate', 0);

            return array_merge($info, ['original_cost' => $flat, 'cost' => $free ? 0.0 : $flat]);
        }

        $info = array_merge($info, ['mode' => 'courier', 'cost' => null, 'original_cost' => null]);
        $destination = (int) ($choice['destination_id'] ?? 0);
        if ($destination <= 0 || empty($choice['courier']) || empty($choice['service'])) {
            return $info; // kurir belum dipilih
        }

        try {
            $rate = $this->rajaOngkir->rate($destination, $weight, (string) $choice['courier'], (string) $choice['service']);
        } catch (ShippingException $e) {
            return array_merge($info, ['error' => $e->getMessage()]);
        }
        if (! $rate) {
            return array_merge($info, ['error' => 'Layanan kurir yang dipilih tidak tersedia untuk alamat ini. Pilih kurir lain.']);
        }

        return array_merge($info, [
            'cost' => $free ? 0.0 : $rate['cost'],
            'original_cost' => $rate['cost'],
            'selected' => $rate + ['destination_id' => $destination],
        ]);
    }

    /**
     * Hitung potongan voucher sesuai jenisnya.
     *
     * @return array{0: float, 1: float, 2: string, 3: bool} [potongan belanja, potongan ongkir, pesan, berlaku?]
     */
    private function applyCoupon(Coupon $coupon, array $lines, float $subtotal, array $ship): array
    {
        $applied = 'Kupon '.$coupon->code.' ('.$coupon->scopeLabel().') dipakai.';

        if ($coupon->scope === 'product') {
            $productIds = $coupon->products->pluck('id')->all();
            $eligible = array_values(array_filter($lines, fn ($l) => ! $l['flash_sale']
                && (! $productIds || in_array($l['product_id'], $productIds, true))));
            if (! $eligible) {
                return [0.0, 0.0, $productIds
                    ? 'Kupon ini hanya berlaku untuk produk tertentu yang tidak ada di keranjang.'
                    : 'Kupon ini tidak berlaku untuk produk flash sale.', false];
            }

            return [$coupon->productDiscountFor($eligible), 0.0, $applied, true];
        }

        if ($coupon->scope === 'shipping') {
            if ($ship['cost'] === null) {
                return [0.0, 0.0, 'Kupon '.$coupon->code.' dipakai. Potongan ongkir dihitung setelah kurir dipilih.', true];
            }
            if ($ship['cost'] <= 0) {
                return [0.0, 0.0, 'Ongkos kirim sudah gratis, kupon potongan ongkir tidak diperlukan.', false];
            }

            return [0.0, $coupon->discountFor($ship['cost']), $applied, true];
        }

        return [$coupon->discountFor($subtotal), 0.0, $applied, true];
    }
}
