<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Video resep. Di admin bernama "Receipt"; tampil di posisi Special Promotion beranda. */
#[Fillable(['title', 'description', 'video', 'poster', 'button_text', 'link_url', 'sort_order', 'is_active'])]
class Recipe extends Model
{
    /** Batas ukuran video (KB). Harus <= upload_max_filesize & post_max_size di php.ini (40M). */
    public const MAX_VIDEO_KB = 38912; // 38 MB

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function videoUrl(): ?string
    {
        return $this->video ? asset('storage/'.$this->video) : null;
    }

    public function posterUrl(): ?string
    {
        return $this->poster ? asset('storage/'.$this->poster) : null;
    }
}
