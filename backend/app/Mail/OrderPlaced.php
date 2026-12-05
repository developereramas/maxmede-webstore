<?php

namespace App\Mail;

use App\Models\Order;
use App\Models\Setting;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Email konfirmasi ke pelanggan setelah checkout berhasil. */
class OrderPlaced extends Mailable
{
    public function __construct(public Order $order) {}

    public function envelope(): Envelope
    {
        $store = Setting::get('store_name', config('app.name'));

        return new Envelope(subject: "Pesanan {$this->order->order_number} berhasil dibuat - {$store}");
    }

    public function content(): Content
    {
        $order = $this->order->loadMissing('items', 'coupon');

        return new Content(view: 'emails.order-placed', with: [
            'order' => $order,
            'store' => [
                'name' => Setting::get('store_name', config('app.name')),
                'email' => Setting::get('store_email'),
                'phone' => Setting::get('store_phone'),
                'whatsapp' => Setting::get('store_whatsapp'),
                'address' => Setting::get('store_address'),
                'bank_accounts' => Setting::get('bank_accounts'),
            ],
            'orderUrl' => rtrim(config('app.frontend_url'), '/').'/account/orders/'.$order->order_number,
            'logo' => asset('admin-assets/images/logo/maxmede-white.png'),
        ]);
    }
}
