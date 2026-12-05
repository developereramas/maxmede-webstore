@extends('admin.layouts.app')

@section('title', 'Pesanan')

@section('content')
    <div class="card card-table">
        <div class="card-body">
            <div class="title-header option-title"><h5>Daftar Pesanan</h5></div>

            <form class="row g-2 mb-3 filter-bar" method="GET">
                <div class="col-md-3"><input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="No. order / nama / HP"></div>
                <div class="col-md-2">
                    <select name="status" class="form-select">
                        <option value="">Semua status</option>
                        @foreach (\App\Models\Order::STATUSES as $k => $v)
                            <option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="payment_status" class="form-select">
                        <option value="">Semua pembayaran</option>
                        @foreach (\App\Models\Order::PAYMENT_STATUSES as $k => $v)
                            <option value="{{ $k }}" @selected(request('payment_status') === $k)>{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2"><input type="date" name="from" value="{{ request('from') }}" class="form-control" title="Dari tanggal"></div>
                <div class="col-md-2"><input type="date" name="to" value="{{ request('to') }}" class="form-control" title="Sampai tanggal"></div>
                <div class="col-md-1"><button class="btn btn-theme w-100">Filter</button></div>
            </form>

            <div class="table-responsive">
                <table class="table all-package theme-table">
                    <thead>
                        <tr><th>No. Order</th><th>Tanggal</th><th>Customer</th><th>Item</th><th>Total</th><th>Pembayaran</th><th>Status</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($orders as $order)
                            <tr>
                                <td><a href="{{ route('admin.orders.show', $order) }}" class="fw-bold">{{ $order->order_number }}</a></td>
                                <td>{{ $order->created_at->format('d/m/Y H:i') }}</td>
                                <td>{{ $order->customer_name }}<br><small class="text-muted">{{ $order->customer_phone }}</small></td>
                                <td>{{ $order->items_count }}</td>
                                <td class="td-price">{{ rupiah($order->total) }}</td>
                                <td><span class="badge {{ $order->paymentBadge() }}">{{ \App\Models\Order::PAYMENT_STATUSES[$order->payment_status] }}</span></td>
                                <td><span class="badge {{ $order->statusBadge() }}">{{ \App\Models\Order::STATUSES[$order->status] }}</span></td>
                                <td>
                                    <ul>
                                        <li><a href="{{ route('admin.orders.show', $order) }}" title="Detail"><i class="ri-eye-line"></i></a></li>
                                        <li><a href="{{ route('admin.orders.invoice', $order) }}" target="_blank" title="Invoice"><i class="ri-printer-line"></i></a></li>
                                    </ul>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted py-4">Tidak ada pesanan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $orders->links() }}
        </div>
    </div>
@endsection
