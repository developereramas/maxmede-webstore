<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

#[Fillable(['flash_sale_id', 'product_id', 'flash_price', 'quota', 'sold', 'sort_order'])]
class FlashSaleItem extends Model
{
    protected function casts(): array
    {
        return [
            'flash_price' => 'decimal:2',
            'quota' => 'integer',
            'sold' => 'integer',
        ];
    }

    public function flashSale(): BelongsTo
    {
        return $this->belongsTo(FlashSale::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    /** Sisa kuota; null = tanpa batas. */
    public function quotaLeft(): ?int
    {
        return $this->quota === null ? null : max(0, $this->quota - $this->sold);
    }

    public function isAvailable(): bool
    {
        return $this->quota === null || $this->quotaLeft() > 0;
    }

    /**
     * Item flash sale yang sedang berlaku per produk (harga termurah bila produk ada di beberapa flash sale).
     * Item yang kuotanya habis diabaikan, sehingga produk kembali ke harga biasa.
     *
     * @return Collection<int, FlashSaleItem> keyed by product_id
     */
    public static function liveFor(iterable $productIds, bool $lock = false): Collection
    {
        $ids = collect($productIds)->unique()->values();
        if ($ids->isEmpty()) {
            return collect();
        }

        $query = static::query()->with('flashSale')
            ->whereIn('product_id', $ids)
            ->whereHas('flashSale', fn ($q) => $q->live());
        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->get()
            ->filter(fn (self $i) => $i->isAvailable())
            ->sortBy(fn (self $i) => (float) $i->flash_price)
            ->unique('product_id')
            ->keyBy('product_id');
    }
}
