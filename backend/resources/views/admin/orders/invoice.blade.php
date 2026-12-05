<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Invoice {{ $order->order_number }}</title>
    <link rel="stylesheet" href="{{ asset('admin-assets/css/vendors/bootstrap.css') }}">
    <style>
        body { font-family: 'Public Sans', Arial, sans-serif; color: #222; background: #f5f5f5; }
        .invoice { max-width: 820px; margin: 30px auto; background: #fff; padding: 40px; border-radius: 8px; }
        .invoice h2 { color: #4b481d; }
        @media print { body { background: #fff; } .invoice { margin: 0; padding: 0; } .no-print { display: none; } }
    </style>
</head>

<body>
    <div class="invoice">
        <div class="d-flex justify-content-between align-items-start mb-4">
            <div>
                <img src="{{ asset('admin-assets/images/logo/maxmede.png') }}" style="height:40px" alt="logo">
                <p class="mb-0 mt-2"><strong>{{ $store['name'] }}</strong></p>
                @if ($store['address'])<p class="mb-0 small">{{ $store['address'] }}</p>@endif
                <p class="mb-0 small">{{ $store['phone'] }} {{ $store['email'] ? '· '.$store['email'] : '' }}</p>
            </div>
            <div class="text-end">
                <h2>INVOICE</h2>
                <p class="mb-0">#{{ $order->order_number }}</p>
                <p class="mb-0 small">{{ $order->created_at->format('d M Y') }}</p>
                <p class="mb-0 small">Status: {{ \App\Models\Order::PAYMENT_STATUSES[$order->payment_status] }}</p>
            </div>
        </div>

        <div class="mb-4">
            <p class="mb-0 text-muted small">Ditagihkan kepada</p>
            <p class="mb-0"><strong>{{ $order->customer_name }}</strong> &middot; {{ $order->customer_phone }}</p>
            <p class="mb-0 small">{{ $order->shipping_address }}, {{ $order->shipping_city }} {{ $order->shipping_postal_code }}</p>
        </div>

        <table class="table table-bordered">
            <thead class="table-light"><tr><th>#</th><th>Produk</th><th class="text-end">Harga</th><th class="text-end">Qty</th><th class="text-end">Subtotal</th></tr></thead>
            <tbody>
                @foreach ($order->items as $i => $item)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>{{ $item->product_name }} <small class="text-muted">{{ $item->sku }}</small></td>
                        <td class="text-end">{{ rupiah($item->price) }}</td>
                        <td class="text-end">{{ $item->quantity }}</td>
                        <td class="text-end">{{ rupiah($item->subtotal) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr><td colspan="4" class="text-end">Subtotal</td><td class="text-end">{{ rupiah($order->subtotal) }}</td></tr>
                @if ($order->discount > 0)
                    <tr><td colspan="4" class="text-end">Diskon</td><td class="text-end">- {{ rupiah($order->discount) }}</td></tr>
                @endif
                <tr><td colspan="4" class="text-end">Pajak</td><td class="text-end">{{ rupiah($order->tax) }}</td></tr>
                <tr><td colspan="4" class="text-end">Ongkos Kirim{{ $order->shipping_courier ? ' ('.trim($order->shipping_courier.' '.$order->shipping_service).')' : '' }}</td><td class="text-end">{{ rupiah($order->shipping_cost) }}</td></tr>
                                @if ($order->shipping_discount > 0)
                                    <tr><td colspan="4" class="text-end">Potongan Ongkir {{ $order->coupon ? '('.$order->coupon->code.')' : '' }}</td><td class="text-end">- {{ rupiah($order->shipping_discount) }}</td></tr>
                                @endif
                <tr><th colspan="4" class="text-end">TOTAL</th><th class="text-end">{{ rupiah($order->total) }}</th></tr>
            </tfoot>
        </table>

        @if ($store['bank_accounts'])
            <p class="small mb-0"><strong>Pembayaran ke:</strong><br>{!! nl2br(e($store['bank_accounts'])) !!}</p>
        @endif

        <div class="text-center mt-4 no-print">
            <button onclick="window.print()" class="btn btn-success">Cetak</button>
        </div>
    </div>
</body>

</html>
