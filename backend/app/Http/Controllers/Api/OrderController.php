<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\FlashSaleItem;
use App\Models\Order;
use App\Models\Product;
use App\Services\CartPricing;
use App\Services\OrderNotifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

use function Illuminate\Support\defer;

class OrderController extends Controller
{
    /** Layanan kurir pilihan pembeli (RajaOngkir). */
    private const SHIPPING_RULES = [
        'shipping' => ['nullable', 'array'],
        'shipping.destination_id' => ['nullable', 'integer', 'min:1'],
        'shipping.destination_label' => ['nullable', 'string', 'max:255'],
        'shipping.courier' => ['nullable', 'string', 'max:20'],
        'shipping.service' => ['nullable', 'string', 'max:50'],
    ];

    public function __construct(private CartPricing $pricing) {}

    /** Hitung ulang keranjang (dipakai halaman cart & checkout). Tidak perlu login. */
    public function quote(Request $request): JsonResponse
    {
        $data = $request->validate([
            'items' => ['present', 'array', 'max:100'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:999'],
            'items.*.flash' => ['nullable', 'boolean'],
            'coupon_code' => ['nullable', 'string', 'max:50'],
            ...self::SHIPPING_RULES,
        ]);

        return response()->json(['data' => $this->pricing->quote($data['items'], $data['coupon_code'] ?? null, shipping: $data['shipping'] ?? null)]);
    }

    public function index(Request $request): JsonResponse
    {
        $orders = $request->user()->orders()
            ->with('items.product:id,slug,thumbnail')
            ->latest()
            ->paginate(10);

        return response()->json([
            'data' => collect($orders->items())->map(fn (Order $o) => $this->orderData($o)),
            'meta' => ['current_page' => $orders->currentPage(), 'last_page' => $orders->lastPage(), 'total' => $orders->total()],
        ]);
    }

    public function show(Request $request, string $number): JsonResponse
    {
        $order = $request->user()->orders()->where('order_number', $number)
            ->with('items.product:id,slug,thumbnail', 'histories', 'coupon:id,code')
            ->firstOrFail();

        return response()->json(['data' => $this->orderData($order, true)]);
    }

    /** Checkout: buat pesanan dari keranjang. */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:999'],
            'items.*.flash' => ['nullable', 'boolean'],
            'coupon_code' => ['nullable', 'string', 'max:50'],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:30'],
            'shipping_address' => ['required', 'string', 'max:1000'],
            'shipping_city' => ['required', 'string', 'max:100'],
            'shipping_postal_code' => ['nullable', 'string', 'max:10'],
            'payment_method' => ['required', 'in:Transfer Bank,COD'],
            'notes' => ['nullable', 'string', 'max:500'],
            ...self::SHIPPING_RULES,
        ]);
        $user = $request->user();

        $order = DB::transaction(function () use ($data, $user) {
            $quote = $this->pricing->quote($data['items'], $data['coupon_code'] ?? null, lockStock: true, shipping: $data['shipping'] ?? null);
            $ship = $quote['shipping_info'];

            if ($quote['errors']) {
                throw ValidationException::withMessages(['items' => collect($quote['errors'])->pluck('message')->all()]);
            }
            if (! empty($data['coupon_code']) && ! $quote['coupon']) {
                throw ValidationException::withMessages(['coupon_code' => $quote['coupon_message']]);
            }
            if (! $quote['lines']) {
                throw ValidationException::withMessages(['items' => 'Keranjang kosong.']);
            }
            if ($ship['mode'] === 'courier' && ! $ship['selected']) {
                throw ValidationException::withMessages(['shipping' => $ship['error'] ?? 'Pilih kurir pengiriman terlebih dahulu.']);
            }
            $selected = $ship['selected'];

            $order = Order::create([
                'order_number' => Order::generateNumber(),
                'user_id' => $user->id,
                'coupon_id' => $quote['coupon']['id'] ?? null,
                'customer_name' => $data['customer_name'],
                'customer_email' => $user->email,
                'customer_phone' => $data['customer_phone'],
                'shipping_address' => $data['shipping_address'],
                'shipping_city' => $data['shipping_city'],
                'shipping_postal_code' => $data['shipping_postal_code'] ?? null,
                'shipping_courier' => $selected ? $selected['courier'] : null,
                'shipping_service' => $selected ? trim($selected['service'].' '.($selected['description'] !== $selected['service'] ? $selected['description'] : '')) : null,
                'shipping_etd' => $selected['etd'] ?? null,
                'shipping_destination_id' => $selected['destination_id'] ?? null,
                'shipping_weight' => $quote['weight'],
                'subtotal' => $quote['subtotal'],
                'discount' => $quote['discount'],
                'tax' => $quote['tax'],
                'shipping_cost' => $quote['shipping'] ?? 0,
                'shipping_discount' => $quote['shipping_discount'],
                'total' => $quote['total'],
                'status' => 'pending',
                'payment_status' => 'unpaid',
                'payment_method' => $data['payment_method'],
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($quote['lines'] as $line) {
                $order->items()->create([
                    'product_id' => $line['product_id'],
                    'flash_sale_item_id' => $line['flash_sale_item_id'],
                    'product_name' => $line['name'],
                    'sku' => $line['sku'],
                    'price' => $line['final_price'],
                    'quantity' => $line['quantity'],
                    'subtotal' => $line['subtotal'],
                ]);
                Product::whereKey($line['product_id'])->decrement('stock', $line['quantity']);
                if ($line['flash_sale_item_id']) {
                    FlashSaleItem::whereKey($line['flash_sale_item_id'])->increment('sold', $line['quantity']);
                }
            }

            if ($order->coupon_id) {
                Coupon::whereKey($order->coupon_id)->increment('used_count');
            }

            $order->histories()->create(['status' => 'pending', 'note' => 'Pesanan dibuat dari webstore'
                .($selected ? " · Kurir {$selected['courier']} {$selected['service']}" : '')]);

            return $order;
        });

        // Email ke pelanggan + WhatsApp grup toko, dikirim setelah respons terkirim agar checkout tetap cepat
        $orderId = $order->id;
        defer(fn () => app(OrderNotifier::class)->orderPlaced($orderId));

        return response()->json([
            'message' => 'Pesanan berhasil dibuat.',
            'data' => $this->orderData($order->load('items.product:id,slug,thumbnail'), true),
        ], 201);
    }

    /** Customer hanya boleh membatalkan pesanan yang masih pending & belum dibayar. */
    public function cancel(Request $request, string $number): JsonResponse
    {
        $order = $request->user()->orders()->where('order_number', $number)->firstOrFail();

        if ($order->status !== 'pending' || $order->payment_status !== 'unpaid') {
            return response()->json(['message' => 'Pesanan ini sudah diproses dan tidak bisa dibatalkan.'], 422);
        }

        DB::transaction(function () use ($order, $request) {
            foreach ($order->items as $item) {
                if ($item->product_id) {
                    Product::withTrashed()->whereKey($item->product_id)->increment('stock', $item->quantity);
                }
                if ($item->flash_sale_item_id) {
                    FlashSaleItem::whereKey($item->flash_sale_item_id)->where('sold', '>=', $item->quantity)->decrement('sold', $item->quantity);
                }
            }
            if ($order->coupon_id) {
                Coupon::whereKey($order->coupon_id)->where('used_count', '>', 0)->decrement('used_count');
            }
            $order->update(['status' => 'cancelled']);
            $order->histories()->create(['user_id' => $request->user()->id, 'status' => 'cancelled', 'note' => 'Dibatalkan oleh customer']);
        });

        return response()->json(['message' => 'Pesanan dibatalkan.', 'data' => $this->orderData($order->fresh('items.product:id,slug,thumbnail', 'histories'), true)]);
    }

    private function orderData(Order $o, bool $detail = false): array
    {
        $data = [
            'order_number' => $o->order_number,
            'date' => $o->created_at->toIso8601String(),
            'status' => $o->status,
            'status_label' => Order::STATUSES[$o->status],
            'payment_status' => $o->payment_status,
            'payment_label' => Order::PAYMENT_STATUSES[$o->payment_status],
            'payment_method' => $o->payment_method,
            'total' => (float) $o->total,
            'can_cancel' => $o->status === 'pending' && $o->payment_status === 'unpaid',
            'items' => $o->items->map(fn ($i) => [
                'product_id' => $i->product_id,
                'name' => $i->product_name,
                'slug' => $i->product?->slug,
                'thumbnail' => $i->product?->thumbnailUrl(),
                'price' => (float) $i->price,
                'quantity' => $i->quantity,
                'subtotal' => (float) $i->subtotal,
            ]),
        ];

        if ($detail) {
            $data += [
                'customer_name' => $o->customer_name,
                'customer_phone' => $o->customer_phone,
                'shipping_address' => $o->shipping_address,
                'shipping_city' => $o->shipping_city,
                'shipping_postal_code' => $o->shipping_postal_code,
                'shipping_courier' => $o->shipping_courier,
                'shipping_service' => $o->shipping_service,
                'shipping_etd' => $o->shipping_etd,
                'shipping_discount' => (float) $o->shipping_discount,
                'tracking_number' => $o->tracking_number,
                'subtotal' => (float) $o->subtotal,
                'discount' => (float) $o->discount,
                'coupon_code' => $o->coupon?->code,
                'tax' => (float) $o->tax,
                'shipping_cost' => (float) $o->shipping_cost,
                'notes' => $o->notes,
                'paid_at' => $o->paid_at?->toIso8601String(),
                'histories' => $o->relationLoaded('histories') ? $o->histories->map(fn ($h) => [
                    'status' => Order::STATUSES[$h->status] ?? $h->status,
                    'note' => $h->note,
                    'date' => $h->created_at->toIso8601String(),
                ]) : [],
            ];
        }

        return $data;
    }
}
