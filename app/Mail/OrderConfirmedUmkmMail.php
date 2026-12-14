<?php

namespace App\Mail;

use App\Models\Order;
use App\Support\UmkmOrderMessage;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class OrderConfirmedUmkmMail extends Mailable
{
    public string $messageText;

    public function __construct(public Order $order)
    {
        $this->messageText = UmkmOrderMessage::make($order);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: '[Toples Lokal] Pesanan siap diproses #'.$this->order->order_number);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.order-confirmed-umkm');
    }
}
