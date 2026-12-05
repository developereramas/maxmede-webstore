<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FlashSaleItem;
use App\Models\Order;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $orders = Order::withCount('items')
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('order_number', 'like', "%{$s}%")
                ->orWhere('customer_name', 'like', "%{$s}%")->orWhere('customer_phone', 'like', "%{$s}%")))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->payment_status, fn ($q, $s) => $q->where('payment_status', $s))
            ->when($request->from, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->to, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->latest()->paginate(20)->withQueryString();

        return view('admin.orders.index', compact('orders'));
    }

    public function show(Order $order): View
    {
        $order->load('items.product', 'histories.user', 'user', 'coupon');

        return view('admin.orders.show', compact('order'));
    }

    public function update(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Order::STATUSES))],
            'payment_status' => ['required', Rule::in(array_keys(Order::PAYMENT_STATUSES))],
            'shipping_courier' => ['nullable', 'string', 'max:50'],
            'tracking_number' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($order, $data, $request) {
            $oldStatus = $order->status;
            $oldPayment = $order->payment_status;

            // Kembalikan stok bila pesanan dibatalkan, kurangi lagi bila dibuka kembali.
            if ($oldStatus !== 'cancelled' && $data['status'] === 'cancelled') {
                $this->adjustStock($order, +1);
            } elseif ($oldStatus === 'cancelled' && $data['status'] !== 'cancelled') {
                $this->adjustStock($order, -1);
            }

            if ($data['payment_status'] === 'paid' && ! $order->paid_at) {
                $order->paid_at = now();
            }

            $order->fill(collect($data)->except('note')->all())->save();

            $note = trim(
                ($oldPayment !== $data['payment_status'] ? 'Pembayaran: '.Order::PAYMENT_STATUSES[$data['payment_status']].'. ' : '')
                .($data['note'] ?? '')
            );

            if ($oldStatus !== $data['status'] || $note !== '') {
                $order->histories()->create([
                    'user_id' => $request->user()->id,
                    'status' => $data['status'],
                    'note' => $note ?: null,
                ]);
            }
        });

        return back()->with('success', 'Pesanan berhasil diperbarui.');
    }

    public function invoice(Order $order): View
    {
        $order->load('items');
        $store = [
            'name' => Setting::get('store_name', config('app.name')),
            'address' => Setting::get('store_address'),
            'phone' => Setting::get('store_phone'),
            'email' => Setting::get('store_email'),
            'bank_accounts' => Setting::get('bank_accounts'),
        ];

        return view('admin.orders.invoice', compact('order', 'store'));
    }

    private function adjustStock(Order $order, int $direction): void
    {
        foreach ($order->items()->with('product')->get() as $item) {
            $item->product?->increment('stock', $direction * $item->quantity);
            // Kuota flash sale ikut dikembalikan (batal) atau dipakai lagi (dibuka kembali)
            if ($item->flash_sale_item_id) {
                $query = FlashSaleItem::whereKey($item->flash_sale_item_id);
                $direction > 0
                    ? $query->where('sold', '>=', $item->quantity)->decrement('sold', $item->quantity)
                    : $query->increment('sold', $item->quantity);
            }
        }
    }
}
