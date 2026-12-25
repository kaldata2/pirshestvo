<?php

namespace App\Support;

use App\Models\Order;
use App\Models\Setting;
use Stripe\StripeClient;

/** Плащане с карта през Stripe Checkout (страницата за плащане е на Stripe). */
class Stripe
{
    /** Колко минути е отворена страницата за плащане на една поръчка. */
    public const PAY_MINUTES = 120;

    public static function client(): StripeClient
    {
        // STRIPE_API_BASE е само за обиколката в CI (stripe-mock); на сайта е празно - истинският Stripe.
        $config = ['api_key' => (string) Setting::secret('pay.stripe_secret')];
        if ($base = config('services.stripe.api_base')) {
            $config['api_base'] = $base;
        }

        return new StripeClient($config);
    }

    /**
     * Създава в Stripe адреса за известия на този сайт и записва ключа му шифрован в настройките.
     * Така ключът whsec_ не минава през човек. Стар адрес към същия URL се изтрива, защото
     * Stripe дава ключа само при създаване. Връща номера на новия адрес.
     */
    public static function setupWebhook(): string
    {
        $url = url('/stripe/webhook');
        $client = self::client();
        foreach ($client->webhookEndpoints->all(['limit' => 100])->autoPagingIterator() as $endpoint) {
            if ($endpoint->url === $url) {
                $client->webhookEndpoints->delete($endpoint->id);
            }
        }
        $endpoint = $client->webhookEndpoints->create([
            'url' => $url,
            'enabled_events' => ['checkout.session.completed'],
            'description' => 'pirshestvo-bg',
        ]);
        Setting::put('pay.stripe_webhook', encrypt((string) $endpoint->secret));

        return (string) $endpoint->id;
    }

    public static function checkoutUrl(Order $order): string
    {
        $session = self::client()->checkout->sessions->create([
            'mode' => 'payment',
            'locale' => in_array($order->locale, ['bg', 'en', 'de', 'fr', 'ru', 'tr'], true) ? $order->locale : 'auto',
            'customer_email' => $order->email,
            'client_reference_id' => $order->number,
            'metadata' => ['order' => $order->number],
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => strtolower(config('site.currency.code')),
                    'unit_amount' => $order->deposit_cents ?: $order->total_cents,
                    'product_data' => ['name' => config('site.brand').' #'.$order->number.($order->deposit_cents ? ' - '.__('shop.deposit', [], $order->locale) : '')],
                ],
            ]],
            // Плащането може да започне до 2 часа; после неплатената поръчка с карта се отказва сама (orders:expire-unpaid).
            'expires_at' => now()->addMinutes(self::PAY_MINUTES)->timestamp,
            'success_url' => $order->url($order->locale).'&session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => $order->url($order->locale),
        ]);
        $order->update(['payment_ref' => $session->id]);

        return $session->url;
    }

    /** Плащане на подаръчен ваучер. */
    public static function voucherUrl(\App\Models\GiftVoucher $v): string
    {
        $session = self::client()->checkout->sessions->create([
            'mode' => 'payment',
            'locale' => in_array($v->locale, ['bg', 'en', 'de', 'fr', 'ru', 'tr'], true) ? $v->locale : 'auto',
            'customer_email' => $v->buyer_email,
            'client_reference_id' => 'voucher:'.$v->token,
            'metadata' => ['voucher' => $v->token],
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => strtolower(config('site.currency.code')),
                    'unit_amount' => $v->amount_cents,
                    'product_data' => ['name' => config('site.brand').' - '.__('extra.voucher_title', [], $v->locale)],
                ],
            ]],
            'success_url' => lr('voucher.done', $v->token, $v->locale).'?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => lr('voucher', [], $v->locale),
        ]);
        $v->update(['payment_ref' => $session->id]);

        return $session->url;
    }

    /** Проверява плащането на ваучер и го активира. */
    public static function confirmVoucher(\App\Models\GiftVoucher $v, string $sessionId): bool
    {
        try {
            $session = self::client()->checkout->sessions->retrieve($sessionId);
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
        if ($session->client_reference_id !== 'voucher:'.$v->token || $session->payment_status !== 'paid') {
            return false;
        }
        $v->activate((string) ($session->payment_intent ?? $session->id));

        return true;
    }

    /** Проверява сесията в Stripe и отбелязва поръчката като платена. */
    public static function confirm(Order $order, string $sessionId): bool
    {
        try {
            $session = self::client()->checkout->sessions->retrieve($sessionId);
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
        if ($session->client_reference_id !== $order->number || $session->payment_status !== 'paid') {
            return false;
        }

        return self::markPaid($order, (string) ($session->payment_intent ?? $session->id));
    }

    public static function markPaid(Order $order, string $ref): bool
    {
        $state = $order->deposit_cents ? 'deposit' : 'paid';
        $updated = Order::whereKey($order->id)->whereNotIn('payment_status', ['paid', 'deposit'])
            ->update(['payment_status' => $state, 'payment_ref' => $ref, 'status' => $order->status === 'new' ? 'confirmed' : $order->status]);

        return $updated > 0;
    }
}
