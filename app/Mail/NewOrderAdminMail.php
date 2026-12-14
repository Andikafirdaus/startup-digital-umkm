<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class NewOrderAdminMail extends Mailable
{
    public function __construct(public Order $order)
    {
        $order->loadMissing(['items', 'umkm', 'user']);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: '[Toples Lokal] Pesanan baru #'.$this->order->order_number);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.new-order-admin');
    }
}
