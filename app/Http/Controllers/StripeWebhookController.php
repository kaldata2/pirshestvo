<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Setting;
use App\Support\Stripe;
use Illuminate\Http\Request;

class StripeWebhookController extends Controller
{
    public function __invoke(Request $request)
    {
        $secret = Setting::secret('pay.stripe_webhook');
        abort_unless($secret, 404);
        try {
            $event = \Stripe\Webhook::constructEvent($request->getContent(), (string) $request->header('Stripe-Signature'), $secret);
        } catch (\Throwable) {
            abort(400);
        }
        if ($event->type === 'checkout.session.completed' && ($event->data->object->payment_status ?? null) === 'paid') {
            $ref = (string) $event->data->object->client_reference_id;
            if (str_starts_with($ref, 'voucher:')) {
                \App\Models\GiftVoucher::where('token', substr($ref, 8))->first()?->activate((string) ($event->data->object->payment_intent ?? $event->data->object->id));

                return response()->noContent();
            }
            $order = Order::where('number', $ref)->first();
            // Клиентът може да затвори раздела преди да се върне в сайта: писмата тръгват и оттук (само веднъж).
            if ($order && Stripe::markPaid($order, (string) ($event->data->object->payment_intent ?? $event->data->object->id))) {
                $order->fresh()->sendPlacedMails();
            }
        }

        return response()->noContent();
    }
}
