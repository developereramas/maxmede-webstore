<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'order_number', 'user_id', 'coupon_id', 'customer_name', 'customer_email', 'customer_phone',
    'shipping_address', 'shipping_city', 'shipping_postal_code', 'shipping_courier', 'shipping_service',
    'shipping_etd', 'shipping_destination_id', 'shipping_weight', 'tracking_number',
    'subtotal', 'discount', 'tax', 'shipping_cost', 'shipping_discount', 'total', 'status', 'payment_status',
    'payment_method', 'paid_at', 'notes',
])]
class Order extends Model
{
    public const STATUSES = [
        'pending' => 'Pending',
        'processing' => 'Diproses',
        'shipped' => 'Dikirim',
        'delivered' => 'Selesai',
        'cancelled' => 'Dibatalkan',
    ];

    public const PAYMENT_STATUSES = ['unpaid' => 'Belum Bayar', 'paid' => 'Lunas', 'refunded' => 'Refund'];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'tax' => 'decimal:2',
            'shipping_cost' => 'decimal:2',
            'total' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public static function generateNumber(): string
    {
        do {
            $number = 'WS'.now()->format('ymd').strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
        } while (static::where('order_number', $number)->exists());

        return $number;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(OrderHistory::class)->latest();
    }

    /** Kelas badge (template Fastkart) untuk status pesanan. */
    public function statusBadge(): string
    {
        return match ($this->status) {
            "pending" => "badge-light-warning",
            "processing" => "badge-light-info",
            "shipped" => "badge-light-primary",
            "delivered" => "badge-light-success",
            default => "badge-light-danger",
        };
    }

    public function paymentBadge(): string
    {
        return match ($this->payment_status) {
            "paid" => "badge-light-success",
            "refunded" => "badge-light-secondary",
            default => "badge-light-danger",
        };
    }
}
