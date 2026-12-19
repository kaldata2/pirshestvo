<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordLink extends Notification
{
    public function __construct(public string $token)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        // Езикът на писмото идва от ->locale() при изпращане (User::sendPasswordResetNotification) и после се връща сам.
        $locale = $notifiable->locale ?: 'bg';
        $url = lr('password.reset', ['token' => $this->token], $locale).'?email='.urlencode($notifiable->email);

        return (new MailMessage)
            ->subject(__('shop.reset_subject', [], $locale))
            ->view('mail.reset', ['url' => $url]);
    }
}
