<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'category_id', 'brand_id', 'tax_id', 'name', 'slug', 'sku', 'unit', 'short_description', 'description',
    'price', 'sale_price', 'stock', 'weight', 'thumbnail', 'tags', 'shopee_url', 'tiktok_url', 'status', 'is_featured',
])]
class Product extends Model
{
    use SoftDeletes;

    public const STATUSES = ['draft' => 'Draft', 'published' => 'Published', 'archived' => 'Archived'];

    protected function casts(): array
    {
        return [
            'accurate_synced_at' => 'datetime',
            'price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'is_featured' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function tax(): BelongsTo
    {
        return $this->belongsTo(Tax::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    /** Harga yang berlaku (harga diskon bila ada). */
    public function finalPrice(): float
    {
        return (float) ($this->sale_price !== null && $this->sale_price > 0 ? $this->sale_price : $this->price);
    }

    public function thumbnailUrl(): string
    {
        return $this->thumbnail
            ? asset('storage/'.$this->thumbnail)
            : asset('admin-assets/images/product/1.png');
    }
}
