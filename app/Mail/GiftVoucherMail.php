<?php

namespace App\Mail;

use App\Models\GiftVoucher;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class GiftVoucherMail extends Mailable
{
    public function __construct(public GiftVoucher $voucher, public bool $forBuyer = false)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->forBuyer
            ? __('extra.voucher_mail_buyer', ['name' => $this->voucher->recipient_name ?: $this->voucher->recipient_email])
            : __('extra.voucher_mail_subject', ['brand' => config('site.brand')]));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.voucher');
    }
}
