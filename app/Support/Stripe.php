<?php

namespace App\Support;

use App\Models\Order;
use App\Models\Setting;
use Stripe\StripeClient;

/** Плащане с карта през Stripe Checkout (страницата за плащане е на Stripe). */
class Stripe
{
    public static function client(): StripeClient
    {
        return new StripeClient((string) Setting::secret('pay.stripe_secret'));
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
            'success_url' => lr('order.done', ['number' => $order->number], $order->locale).'?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => lr('order.done', ['number' => $order->number], $order->locale),
        ]);
        $order->update(['payment_ref' => $session->id]);

        return $session->url;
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
