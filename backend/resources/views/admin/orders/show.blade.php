@extends('admin.layouts.app')

@section('title', 'Pesanan '.$order->order_number)

@section('content')
    <div class="row">
        <div class="col-xl-8">
            <div class="card">
                <div class="card-body">
                    <div class="title-header option-title d-sm-flex d-block">
                        <h5>Pesanan #{{ $order->order_number }}</h5>
                        <div class="right-options">
                            <ul><li><a class="btn btn-solid" target="_blank" href="{{ route('admin.orders.invoice', $order) }}"><i class="ri-printer-line"></i> Invoice</a></li></ul>
                        </div>
                    </div>
                    <p class="text-muted mb-3">
                        {{ $order->created_at->format('d M Y H:i') }} &middot;
                        <span class="badge {{ $order->statusBadge() }}">{{ \App\Models\Order::STATUSES[$order->status] }}</span>
                        <span class="badge {{ $order->paymentBadge() }}">{{ \App\Models\Order::PAYMENT_STATUSES[$order->payment_status] }}</span>
                    </p>

                    <div class="table-responsive">
                        <table class="table theme-table">
                            <thead><tr><th>Produk</th><th>SKU</th><th class="text-end">Harga</th><th class="text-end">Qty</th><th class="text-end">Subtotal</th></tr></thead>
                            <tbody>
                                @foreach ($order->items as $item)
                                    <tr>
                                        <td class="text-start">
                                            @if ($item->product)
                                                <a href="{{ route('admin.products.show', $item->product) }}">{{ $item->product_name }}</a>
                                            @else
                                                {{ $item->product_name }}
                                            @endif
                                        </td>
                                        <td>{{ $item->sku }}</td>
                                        <td class="text-end">{{ rupiah($item->price) }}</td>
                                        <td class="text-end">{{ $item->quantity }}</td>
                                        <td class="text-end">{{ rupiah($item->subtotal) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr><td colspan="4" class="text-end">Subtotal</td><td class="text-end">{{ rupiah($order->subtotal) }}</td></tr>
                                @if ($order->discount > 0)
                                    <tr><td colspan="4" class="text-end">Diskon {{ $order->coupon ? '('.$order->coupon->code.')' : '' }}</td><td class="text-end">- {{ rupiah($order->discount) }}</td></tr>
                                @endif
                                <tr><td colspan="4" class="text-end">Pajak</td><td class="text-end">{{ rupiah($order->tax) }}</td></tr>
                                <tr><td colspan="4" class="text-end">Ongkos Kirim{{ $order->shipping_courier ? ' ('.trim($order->shipping_courier.' '.$order->shipping_service).')' : '' }}</td><td class="text-end">{{ rupiah($order->shipping_cost) }}</td></tr>
                                @if ($order->shipping_discount > 0)
                                    <tr><td colspan="4" class="text-end">Potongan Ongkir {{ $order->coupon ? '('.$order->coupon->code.')' : '' }}</td><td class="text-end">- {{ rupiah($order->shipping_discount) }}</td></tr>
                                @endif
                                <tr><th colspan="4" class="text-end">Total</th><th class="text-end">{{ rupiah($order->total) }}</th></tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <div class="card-header-2"><h5>Riwayat Status</h5></div>
                    @forelse ($order->histories as $h)
                        <div class="d-flex justify-content-between border-bottom py-2">
                            <div>
                                <strong>{{ \App\Models\Order::STATUSES[$h->status] ?? $h->status }}</strong>
                                @if ($h->note) <span class="text-muted">&mdash; {{ $h->note }}</span> @endif
                            </div>
                            <small class="text-muted">{{ $h->created_at->format('d/m/Y H:i') }} &middot; {{ $h->user?->name ?? 'Sistem' }}</small>
                        </div>
                    @empty
                        <p class="text-muted mb-0">Belum ada riwayat.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card">
                <div class="card-body">
                    <div class="card-header-2"><h5>Customer & Pengiriman</h5></div>
                    <p class="mb-1"><strong>{{ $order->customer_name }}</strong></p>
                    <p class="mb-1">{{ $order->customer_phone }}</p>
                    @if ($order->customer_email)<p class="mb-1">{{ $order->customer_email }}</p>@endif
                    <hr>
                    <p class="mb-1">{!! nl2br(e($order->shipping_address)) !!}</p>
                    <p class="mb-1">{{ $order->shipping_city }} {{ $order->shipping_postal_code }}</p>
                    <hr>
                    <p class="mb-1">Metode bayar: <strong>{{ $order->payment_method ?: '-' }}</strong></p>
                    @if ($order->paid_at)<p class="mb-1">Dibayar: {{ $order->paid_at->format('d/m/Y H:i') }}</p>@endif
                    @if ($order->notes)
                        <hr><p class="mb-0"><em>Catatan: {{ $order->notes }}</em></p>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <div class="card-header-2"><h5>Update Pesanan</h5></div>
                    <form method="POST" action="{{ route('admin.orders.update', $order) }}">
                        @csrf
                        @method('PUT')
                        <div class="mb-3">
                            <label class="form-label-title">Status Pesanan</label>
                            <select name="status" class="form-select">
                                @foreach (\App\Models\Order::STATUSES as $k => $v)
                                    <option value="{{ $k }}" @selected($order->status === $k)>{{ $v }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label-title">Status Pembayaran</label>
                            <select name="payment_status" class="form-select">
                                @foreach (\App\Models\Order::PAYMENT_STATUSES as $k => $v)
                                    <option value="{{ $k }}" @selected($order->payment_status === $k)>{{ $v }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label-title">Kurir</label>
                            <input class="form-control" name="shipping_courier" value="{{ old('shipping_courier', $order->shipping_courier) }}" placeholder="JNE / J&T / SiCepat ...">
                        </div>
                        <div class="mb-3">
                            <label class="form-label-title">No. Resi</label>
                            <input class="form-control" name="tracking_number" value="{{ old('tracking_number', $order->tracking_number) }}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label-title">Catatan riwayat</label>
                            <input class="form-control" name="note" maxlength="255" placeholder="Opsional">
                        </div>
                        <small class="text-muted d-block mb-3">Membatalkan pesanan akan mengembalikan stok produk.</small>
                        <button class="btn btn-theme w-100">Simpan Perubahan</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
