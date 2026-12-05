<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Pesan promosi di pojok kiri atas header webstore. */
#[Fillable(['highlight', 'message', 'link_url', 'link_text', 'is_active', 'starts_at', 'ends_at', 'sort_order'])]
class Announcement extends Model
{
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /** Aktif dan sedang dalam periode tayang. */
    public function scopeLive(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()));
    }

    /** Status untuk admin: Tayang, Terjadwal, Berakhir, Nonaktif. */
    public function statusLabel(): array
    {
        if (! $this->is_active) {
            return ['Nonaktif', 'badge-light-danger'];
        }
        if ($this->starts_at && $this->starts_at->isFuture()) {
            return ['Terjadwal', 'badge-light-warning'];
        }
        if ($this->ends_at && $this->ends_at->isPast()) {
            return ['Berakhir', 'badge-light-secondary'];
        }

        return ['Tayang', 'badge-light-success'];
    }
}
