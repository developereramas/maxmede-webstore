<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'code', 'title', 'description', 'type', 'scope', 'value', 'min_purchase', 'max_discount',
    'usage_limit', 'used_count', 'starts_at', 'expires_at', 'is_active',
])]
class Coupon extends Model
{
    public const TYPES = ['percent' => 'Persen (%)', 'fixed' => 'Nominal (Rp)'];

    /** Jenis voucher. */
    public const SCOPES = [
        'product' => 'Potongan Harga Produk',
        'order' => 'Potongan Total Transaksi',
        'shipping' => 'Potongan Ongkos Kirim',
    ];

    protected $attributes = ['scope' => 'order'];

    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
            'min_purchase' => 'decimal:2',
            'max_discount' => 'decimal:2',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** Produk yang mendapat potongan (khusus voucher potongan harga produk; kosong = semua produk). */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'coupon_product');
    }

    public function scopeLabel(): string
    {
        return self::SCOPES[$this->scope] ?? self::SCOPES['order'];
    }

    /** Ringkasan nilai, mis. "10%" atau "Rp 5.000 / produk". */
    public function valueLabel(): string
    {
        $value = $this->type === 'percent' ? (float) $this->value.'%' : rupiah($this->value);

        return $this->scope === 'product' && $this->type === 'fixed' ? $value.' / produk' : $value;
    }

    public function isValidFor(float $subtotal): bool
    {
        $now = now();

        return $this->is_active
            && (! $this->starts_at || $this->starts_at->lte($now))
            && (! $this->expires_at || $this->expires_at->gte($now))
            && ($this->usage_limit === null || $this->used_count < $this->usage_limit)
            && $subtotal >= (float) $this->min_purchase;
    }

    /**
     * Potongan dari sebuah nilai dasar (subtotal belanja atau ongkos kirim),
     * dibatasi maks. diskon dan tidak melebihi nilai dasarnya.
     */
    public function discountFor(float $base): float
    {
        $discount = $this->type === 'percent'
            ? $base * ((float) $this->value / 100)
            : (float) $this->value;

        return $this->capped($discount, $base);
    }

    /**
     * Potongan harga produk: persen dari subtotal baris, atau nominal per unit produk.
     *
     * @param  array<int, array{subtotal: float, quantity: int}>  $lines  baris yang berhak
     */
    public function productDiscountFor(array $lines): float
    {
        $discount = 0.0;
        $base = 0.0;
        foreach ($lines as $line) {
            $base += $line['subtotal'];
            $discount += $this->type === 'percent'
                ? $line['subtotal'] * ((float) $this->value / 100)
                : min((float) $this->value * $line['quantity'], $line['subtotal']);
        }

        return $this->capped($discount, $base);
    }

    private function capped(float $discount, float $base): float
    {
        if ($this->max_discount !== null) {
            $discount = min($discount, (float) $this->max_discount);
        }

        return round(max(0, min($discount, $base)), 2);
    }
}
