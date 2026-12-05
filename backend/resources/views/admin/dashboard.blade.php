@extends('admin.layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="row">
        @php
            $tiles = [
                ['Total Omset (Lunas)', rupiah($stats['revenue']), 'ri-database-2-line', 'custome-1-bg', null],
                ['Total Pesanan', number_format($stats['orders']), 'ri-shopping-bag-3-line', 'custome-2-bg', $stats['pending'].' pending'],
                ['Total Produk', number_format($stats['products']), 'ri-store-3-line', 'custome-3-bg', $stats['low_stock'].' stok menipis'],
                ['Total Customer', number_format($stats['customers']), 'ri-user-add-line', 'custome-4-bg', null],
            ];
        @endphp
        @foreach ($tiles as [$label, $value, $icon, $bg, $note])
            <div class="col-sm-6 col-xxl-3 col-lg-6">
                <div class="main-tiles border-5 border-0 card-hover card o-hidden">
                    <div class="{{ $bg }} b-r-4 card-body">
                        <div class="media align-items-center static-top-widget">
                            <div class="media-body p-0">
                                <span class="m-0">{{ $label }}</span>
                                <h4 class="mb-0 counter">{{ $value }}
                                    @if ($note)
                                        <span class="badge badge-light-primary grow">{{ $note }}</span>
                                    @endif
                                </h4>
                            </div>
                            <div class="align-self-center text-center"><i class="{{ $icon }}"></i></div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach

        <div class="col-xl-8">
            <div class="card o-hidden card-hover">
                <div class="card-header border-0 pb-1">
                    <div class="card-header-title"><h4>Omset 12 Bulan Terakhir</h4></div>
                </div>
                <div class="card-body p-0">
                    <div id="revenue-chart"></div>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card o-hidden card-hover">
                <div class="card-header border-0 pb-1">
                    <div class="card-header-title"><h4>Produk Terlaris</h4></div>
                </div>
                <div class="card-body pt-2">
                    <div class="table-responsive">
                        <table class="table theme-table mb-0">
                            <thead><tr><th>Produk</th><th class="text-end">Qty</th><th class="text-end">Nilai</th></tr></thead>
                            <tbody>
                                @forelse ($topProducts as $row)
                                    <tr>
                                        <td>{{ $row->product_name }}</td>
                                        <td class="text-end">{{ number_format($row->qty) }}</td>
                                        <td class="text-end">{{ rupiah($row->amount) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="text-center text-muted">Belum ada penjualan.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="card card-table">
                <div class="card-body">
                    <div class="title-header option-title d-sm-flex d-block">
                        <h5>Pesanan Terbaru</h5>
                        <div class="right-options">
                            <ul><li><a class="btn btn-solid" href="{{ route('admin.orders.index') }}">Semua Pesanan</a></li></ul>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table all-package theme-table">
                            <thead>
                                <tr><th>No. Order</th><th>Tanggal</th><th>Customer</th><th>Total</th><th>Pembayaran</th><th>Status</th><th>Aksi</th></tr>
                            </thead>
                            <tbody>
                                @forelse ($recentOrders as $order)
                                    <tr>
                                        <td><a href="{{ route('admin.orders.show', $order) }}">{{ $order->order_number }}</a></td>
                                        <td>{{ $order->created_at->format('d/m/Y H:i') }}</td>
                                        <td>{{ $order->customer_name }}</td>
                                        <td class="td-price">{{ rupiah($order->total) }}</td>
                                        <td><span class="badge {{ $order->paymentBadge() }}">{{ \App\Models\Order::PAYMENT_STATUSES[$order->payment_status] }}</span></td>
                                        <td><span class="badge {{ $order->statusBadge() }}">{{ \App\Models\Order::STATUSES[$order->status] }}</span></td>
                                        <td><ul><li><a href="{{ route('admin.orders.show', $order) }}"><i class="ri-eye-line"></i></a></li></ul></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="text-center text-muted">Belum ada pesanan.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('admin-assets/js/chart/apex-chart/apex-chart1.js') }}"></script>
    <script>
        new ApexCharts(document.querySelector('#revenue-chart'), {
            chart: { type: 'area', height: 320, toolbar: { show: false } },
            series: [{ name: 'Omset', data: @json($chart['data']) }],
            xaxis: { categories: @json($chart['labels']) },
            yaxis: { labels: { formatter: v => 'Rp ' + Math.round(v).toLocaleString('id-ID') } },
            dataLabels: { enabled: false },
            stroke: { curve: 'smooth', width: 3 },
            colors: ['#4b481d'],
            fill: { type: 'gradient', gradient: { opacityFrom: .45, opacityTo: .05 } },
            tooltip: { y: { formatter: v => 'Rp ' + Math.round(v).toLocaleString('id-ID') } },
        }).render();
    </script>
@endpush
