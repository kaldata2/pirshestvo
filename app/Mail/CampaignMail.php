<?php

namespace App\Mail;

use App\Models\NewsletterCampaign;
use App\Models\NewsletterSubscriber;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;

class CampaignMail extends Mailable
{
    public function __construct(public NewsletterCampaign $campaign, public ?NewsletterSubscriber $subscriber = null)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->campaign->tr('subject', $this->locale ?? app()->getLocale()));
    }

    public function headers(): Headers
    {
        // Отписване с едно натискане в Gmail и Outlook.
        return $this->subscriber ? new Headers(text: [
            'List-Unsubscribe' => '<'.$this->unsubscribeUrl().'>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ]) : new Headers;
    }

    public function unsubscribeUrl(): string
    {
        return $this->subscriber ? lr('newsletter.unsubscribe', $this->subscriber->token, $this->subscriber->locale) : lr('home');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.campaign', with: ['unsubscribe' => $this->unsubscribeUrl()]);
    }
}
