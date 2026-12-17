<?php

namespace App\Mail;

use App\Models\NewsletterSubscriber;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class NewsletterConfirm extends Mailable
{
    public function __construct(public NewsletterSubscriber $sub)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('shop.confirm_subject'));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.newsletter-confirm');
    }
}
