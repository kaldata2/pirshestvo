<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class OrderPlaced extends Mailable
{
    public function __construct(public Order $order, public bool $forAdmin = false)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->forAdmin
            ? 'Нова поръчка '.$this->order->number.' - '.money($this->order->total_cents)
            : __('shop.mail_order_subject', ['number' => $this->order->number]));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.order');
    }
}
