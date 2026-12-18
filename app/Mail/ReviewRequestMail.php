<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Молба за отзив ден след доставката: пет звезди-връзки и бутон. */
class ReviewRequestMail extends Mailable
{
    public function __construct(public Order $order)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('extra.rq_subject', ['brand' => config('site.brand')]));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.review-request', with: ['url' => self::link($this->order)]);
    }

    /** Подписан адрес за 60 дни - отзивът се свързва с поръчката без вход в профила. */
    public static function link(Order $order, ?int $rating = null): string
    {
        return \Illuminate\Support\Facades\URL::temporarySignedRoute(($order->locale ?: 'bg').'.review.order', now()->addDays(60),
            array_filter(['number' => $order->number, 'r' => $rating]));
    }
}
