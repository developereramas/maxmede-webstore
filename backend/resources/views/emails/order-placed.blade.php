@php
    $olive = '#4b481d';
    $cell = 'padding:8px 0;font-size:14px;color:#333;';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pesanan {{ $order->order_number }}</title>
</head>
<body style="margin:0;padding:0;background:#f3f1e6;font-family:Arial,Helvetica,sans-serif;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f1e6;padding:24px 12px;">
    <tr>
        <td align="center">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:10px;overflow:hidden;">
                {{-- Kepala --}}
                <tr>
                    <td style="background:{{ $olive }};padding:22px 28px;">
                        <img src="{{ $logo }}" alt="{{ $store['name'] }}" height="34" style="display:block;height:34px;border:0;">
                    </td>
                </tr>
                {{-- Tanda email otomatis: jangan dibalas --}}
                <tr>
                    <td style="background:{{ $olive }};padding:0 28px 22px;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#fff6dc;border:2px solid #e0b64a;border-radius:10px;">
                            <tr>
                                <td width="56" valign="middle" align="center" style="padding:14px 0 14px 14px;">
                                    <div style="width:42px;height:42px;line-height:42px;border-radius:50%;background:#c8102e;color:#ffffff;font-size:22px;font-weight:bold;text-align:center;">&#9993;</div>
                                </td>
                                <td valign="middle" style="padding:14px 16px 14px 12px;">
                                    <span style="display:inline-block;background:#c8102e;color:#ffffff;font-size:12px;font-weight:bold;letter-spacing:1.5px;text-transform:uppercase;padding:4px 12px;border-radius:20px;">&#128683; Don't Reply</span>
                                    <div style="margin-top:6px;font-size:14px;line-height:1.5;color:#5c4a14;">
                                        <strong>Email ini dikirim otomatis oleh sistem.</strong> Mohon tidak membalas email ini &mdash; balasan tidak akan terbaca.
                                        @if ($store['whatsapp'])
                                            Butuh bantuan? Hubungi kami via
                                            <a href="https://wa.me/{{ preg_replace('/\D+/', '', $store['whatsapp']) }}" style="color:#1e8e3e;font-weight:bold;text-decoration:none;">WhatsApp {{ $store['whatsapp'] }}</a>.
                                        @elseif ($store['email'])
                                            Butuh bantuan? Hubungi <a href="mailto:{{ $store['email'] }}" style="color:{{ $olive }};font-weight:bold;">{{ $store['email'] }}</a>.
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td style="padding:28px 28px 8px;">
                        <h1 style="margin:0 0 8px;font-size:22px;color:{{ $olive }};">Terima kasih, pesanan Anda berhasil dibuat!</h1>
                        <p style="margin:0;font-size:14px;line-height:1.6;color:#555;">
                            Halo {{ $order->customer_name }}, pesanan Anda sudah kami terima dan sedang menunggu diproses.
                        </p>
                    </td>
                </tr>
                <tr>
                    <td style="padding:16px 28px;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f8f7ee;border-radius:8px;">
                            <tr>
                                <td style="padding:14px 16px;font-size:13px;color:#666;">No. Pesanan<br><strong style="font-size:16px;color:#222;">{{ $order->order_number }}</strong></td>
                                <td style="padding:14px 16px;font-size:13px;color:#666;" align="right">Tanggal<br><strong style="font-size:14px;color:#222;">{{ $order->created_at->translatedFormat('d M Y, H:i') }}</strong></td>
                            </tr>
                        </table>
                    </td>
                </tr>

                {{-- Produk --}}
                <tr>
                    <td style="padding:8px 28px;">
                        <h2 style="margin:0 0 6px;font-size:16px;color:{{ $olive }};">Rincian Pesanan</h2>
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                            @foreach ($order->items as $item)
                                <tr>
                                    <td style="{{ $cell }}border-bottom:1px solid #eee;">
                                        {{ $item->product_name }}
                                        @if ($item->flash_sale_item_id)
                                            <span style="background:#f0442a;color:#fff;font-size:11px;padding:1px 6px;border-radius:4px;">Flash</span>
                                        @endif
                                        <br><span style="color:#888;font-size:13px;">{{ $item->quantity }} x {{ rupiah($item->price) }}</span>
                                    </td>
                                    <td style="{{ $cell }}border-bottom:1px solid #eee;" align="right">{{ rupiah($item->subtotal) }}</td>
                                </tr>
                            @endforeach
                            <tr><td style="{{ $cell }}">Subtotal</td><td style="{{ $cell }}" align="right">{{ rupiah($order->subtotal) }}</td></tr>
                            @if ($order->discount > 0)
                                <tr><td style="{{ $cell }}">Diskon{{ $order->coupon ? ' ('.$order->coupon->code.')' : '' }}</td><td style="{{ $cell }}color:#2e7d32;" align="right">- {{ rupiah($order->discount) }}</td></tr>
                            @endif
                            @if ($order->tax > 0)
                                <tr><td style="{{ $cell }}">Pajak</td><td style="{{ $cell }}" align="right">{{ rupiah($order->tax) }}</td></tr>
                            @endif
                            <tr>
                                <td style="{{ $cell }}">Ongkos Kirim{{ $order->shipping_courier ? ' ('.trim($order->shipping_courier.' '.$order->shipping_service).')' : '' }}</td>
                                <td style="{{ $cell }}" align="right">{{ $order->shipping_cost > 0 ? rupiah($order->shipping_cost) : 'Gratis' }}</td>
                            </tr>
                            @if ($order->shipping_discount > 0)
                                <tr><td style="{{ $cell }}">Potongan Ongkir</td><td style="{{ $cell }}color:#2e7d32;" align="right">- {{ rupiah($order->shipping_discount) }}</td></tr>
                            @endif
                            <tr>
                                <td style="padding:12px 0;font-size:16px;font-weight:bold;color:#222;border-top:2px solid {{ $olive }};">Total</td>
                                <td style="padding:12px 0;font-size:18px;font-weight:bold;color:{{ $olive }};border-top:2px solid {{ $olive }};" align="right">{{ rupiah($order->total) }}</td>
                            </tr>
                        </table>
                    </td>
                </tr>

                {{-- Pengiriman & pembayaran --}}
                <tr>
                    <td style="padding:12px 28px;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                            <tr>
                                <td valign="top" style="padding:0 8px 12px 0;font-size:14px;line-height:1.6;color:#444;width:50%;">
                                    <strong style="color:{{ $olive }};">Dikirim ke</strong><br>
                                    {{ $order->customer_name }} ({{ $order->customer_phone }})<br>
                                    {{ $order->shipping_address }}, {{ $order->shipping_city }} {{ $order->shipping_postal_code }}
                                    @if ($order->shipping_etd)
                                        <br><span style="color:#888;">Estimasi tiba {{ $order->shipping_etd }}</span>
                                    @endif
                                </td>
                                <td valign="top" style="padding:0 0 12px 8px;font-size:14px;line-height:1.6;color:#444;width:50%;">
                                    <strong style="color:{{ $olive }};">Pembayaran</strong><br>
                                    {{ $order->payment_method === 'COD' ? 'Bayar di tempat (COD)' : 'Transfer Bank' }}
                                </td>
                            </tr>
                        </table>
                        @if ($order->payment_method === 'Transfer Bank' && $store['bank_accounts'])
                            <div style="background:#fff8e6;border:1px solid #f0d9a0;border-radius:8px;padding:14px 16px;font-size:14px;line-height:1.6;color:#5c4a14;">
                                Silakan transfer <strong>{{ rupiah($order->total) }}</strong> ke rekening berikut:<br>
                                {!! nl2br(e($store['bank_accounts'])) !!}
                                <br><span style="font-size:13px;">Cantumkan no. pesanan <strong>{{ $order->order_number }}</strong> pada berita transfer.</span>
                            </div>
                        @endif
                        @if ($order->notes)
                            <p style="margin:12px 0 0;font-size:13px;color:#666;"><strong>Catatan:</strong> {{ $order->notes }}</p>
                        @endif
                    </td>
                </tr>

                <tr>
                    <td align="center" style="padding:16px 28px 28px;">
                        <a href="{{ $orderUrl }}" style="display:inline-block;background:{{ $olive }};color:#ffffff;text-decoration:none;font-weight:bold;font-size:15px;padding:12px 28px;border-radius:6px;">Lihat Pesanan Saya</a>
                    </td>
                </tr>

                {{-- Kaki --}}
                <tr>
                    <td style="background:#f8f7ee;padding:18px 28px;font-size:12px;line-height:1.6;color:#777;text-align:center;">
                        <strong style="color:{{ $olive }};">{{ $store['name'] }}</strong><br>
                        @if ($store['address']) {{ $store['address'] }}<br> @endif
                        @if ($store['whatsapp']) WhatsApp: {{ $store['whatsapp'] }} @endif
                        @if ($store['email']) · {{ $store['email'] }} @endif
                        <div style="margin-top:10px;padding-top:10px;border-top:1px dashed #d8d2a0;font-size:11px;color:#9a9468;">
                            &#128683; <strong style="color:#c8102e;letter-spacing:1px;">DON'T REPLY</strong> &middot; Email otomatis, kotak masuk ini tidak dipantau.
                        </div>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
