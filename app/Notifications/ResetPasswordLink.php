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
        $locale = $notifiable->locale ?: 'bg';
        $url = lr('password.reset', ['token' => $this->token], $locale).'?email='.urlencode($notifiable->email);

        return (new MailMessage)
            ->subject(__('shop.reset_subject', [], $locale))
            ->greeting(__('shop.reset_subject', [], $locale))
            ->line(__('shop.reset_mail', [], $locale))
            ->action(__('shop.reset_btn', [], $locale), $url)
            ->salutation(config('site.brand'));
    }
}
