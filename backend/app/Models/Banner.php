<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['type', 'tag', 'badge', 'title', 'highlight', 'subtitle', 'description', 'button_text', 'link_url',
    'image', 'text_theme', 'sort_order', 'is_active', 'starts_at', 'ends_at'])]
class Banner extends Model
{
    public const TYPES = [
        'main' => 'Main Slider',
        'promo' => 'Special Promotion',
    ];

    /** Ukuran gambar yang disarankan per jenis banner. */
    public const IMAGE_SIZES = [
        'main' => '1155 × 670 px (landscape). Biarkan sisi kiri gambar cukup polos untuk teks.',
        'promo' => '415 × 415 px (hampir persegi). Biarkan bagian kiri atas polos untuk teks.',
    ];

    public const TEXT_THEMES = [
        'dark' => 'Teks gelap (untuk gambar terang)',
        'light' => 'Teks putih (untuk gambar gelap)',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /** Banner aktif yang sedang dalam periode tayang. */
    public function scopeLive(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()));
    }

    public function imageUrl(): ?string
    {
        return $this->image ? asset('storage/'.$this->image) : null;
    }

    /** Status untuk ditampilkan di admin: Tayang, Terjadwal, Berakhir, Nonaktif. */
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
