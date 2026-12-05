<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['title', 'description', 'starts_at', 'ends_at', 'is_active'])]
class FlashSale extends Model
{
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(FlashSaleItem::class)->orderBy('sort_order')->orderBy('id');
    }

    /** Sedang berlangsung. */
    public function scopeLive(Builder $query): Builder
    {
        return $query->where('is_active', true)->where('starts_at', '<=', now())->where('ends_at', '>=', now());
    }

    /** Aktif dan belum dimulai. */
    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->where('is_active', true)->where('starts_at', '>', now());
    }

    public function isLive(): bool
    {
        return $this->is_active && $this->starts_at->lte(now()) && $this->ends_at->gte(now());
    }

    /** Status untuk admin: [teks, kelas badge]. */
    public function statusLabel(): array
    {
        return match (true) {
            ! $this->is_active => ['Nonaktif', 'badge-light-danger'],
            $this->starts_at->isFuture() => ['Terjadwal', 'badge-light-warning'],
            $this->ends_at->isPast() => ['Berakhir', 'badge-light-secondary'],
            default => ['Berlangsung', 'badge-light-success'],
        };
    }
}
