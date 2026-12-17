<?php

namespace App\Mail;

use App\Models\EventInquiry;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class InquiryReceived extends Mailable
{
    public function __construct(public EventInquiry $inquiry)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Ново запитване за събитие - '.$this->inquiry->guests.' гости');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.inquiry');
    }
}
