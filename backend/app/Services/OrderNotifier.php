<?php

namespace App\Services;

use App\Mail\OrderPlaced;
use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Notifikasi saat pesanan baru dibuat:
 *  - email konfirmasi ke pelanggan
 *  - pesan ke grup WhatsApp toko via Fonnte
 * Kegagalan tidak membatalkan pesanan; hanya dicatat di log (storage/logs/laravel.log).
 */
class OrderNotifier
{
    public function __construct(private Fonnte $fonnte, private MailSettings $mail) {}

    public function emailEnabled(): bool
    {
        return Setting::get('notify_email_enabled', '1') === '1';
    }

    public function whatsappEnabled(): bool
    {
        return Setting::get('notify_whatsapp_enabled', '1') === '1' && $this->fonnte->enabled();
    }

    /** @return array{email: ?string, whatsapp: ?string} hasil per kanal: "sent", "skipped" atau pesan error */
    public function orderPlaced(Order|int $order): array
    {
        $order = $order instanceof Order ? $order : Order::find($order);
        if (! $order) {
            return ['email' => null, 'whatsapp' => null];
        }
        $order->loadMissing('items', 'coupon');

        return [
            'email' => $this->sendEmail($order),
            'whatsapp' => $this->sendWhatsapp($order),
        ];
    }

    private function sendEmail(Order $order): string
    {
        if (! $this->emailEnabled() || ! $order->customer_email) {
            return 'skipped';
        }

        try {
            $this->mail->apply();
            Mail::to($order->customer_email, $order->customer_name)->send(new OrderPlaced($order));

            return 'sent';
        } catch (Throwable $e) {
            Log::error("Email pesanan {$order->order_number} gagal: ".$e->getMessage());

            return $e->getMessage();
        }
    }

    private function sendWhatsapp(Order $order): string
    {
        if (! $this->whatsappEnabled()) {
            return 'skipped';
        }

        try {
            $this->fonnte->send($this->fonnte->groupId(), $this->whatsappMessage($order));

            return 'sent';
        } catch (Throwable $e) {
            Log::error("WhatsApp pesanan {$order->order_number} gagal: ".$e->getMessage());

            return $e->getMessage();
        }
    }

    /** Teks pesan WhatsApp grup (format tebal/miring WhatsApp). */
    public function whatsappMessage(Order $order): string
    {
        $store = Setting::get('store_name', config('app.name'));
        $lines = [
            "🛒 *PESANAN BARU* · {$store}",
            '',
            "No. Pesanan : *{$order->order_number}*",
            'Tanggal     : '.$order->created_at->format('d/m/Y H:i'),
            "Pelanggan   : {$order->customer_name} ({$order->customer_phone})",
            'Alamat      : '.trim("{$order->shipping_address}, {$order->shipping_city} {$order->shipping_postal_code}"),
            '',
            '*Produk:*',
        ];
        foreach ($order->items as $item) {
            $lines[] = "• {$item->product_name} x{$item->quantity} = ".rupiah($item->subtotal).($item->flash_sale_item_id ? ' ⚡Flash' : '');
        }
        $lines[] = '';
        $lines[] = 'Subtotal : '.rupiah($order->subtotal);
        if ($order->discount > 0) {
            $lines[] = 'Diskon   : -'.rupiah($order->discount).($order->coupon ? " ({$order->coupon->code})" : '');
        }
        if ($order->tax > 0) {
            $lines[] = 'Pajak    : '.rupiah($order->tax);
        }
        $courier = $order->shipping_courier ? ' ('.trim("{$order->shipping_courier} {$order->shipping_service}").')' : '';
        $lines[] = "Ongkir{$courier} : ".($order->shipping_cost > 0 ? rupiah($order->shipping_cost) : 'Gratis');
        if ($order->shipping_discount > 0) {
            $lines[] = 'Potongan ongkir : -'.rupiah($order->shipping_discount);
        }
        $lines[] = '*Total    : '.rupiah($order->total).'*';
        $lines[] = 'Pembayaran : '.($order->payment_method === 'COD' ? 'COD (bayar di tempat)' : $order->payment_method);
        if ($order->notes) {
            $lines[] = "Catatan  : _{$order->notes}_";
        }
        $lines[] = '';
        $lines[] = 'Detail: '.route('admin.orders.show', $order);

        return implode("\n", $lines);
    }
}
