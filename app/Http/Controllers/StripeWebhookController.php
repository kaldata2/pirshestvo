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
            $order = Order::where('number', $event->data->object->client_reference_id)->first();
            if ($order) {
                Stripe::markPaid($order, (string) ($event->data->object->payment_intent ?? $event->data->object->id));
            }
        }

        return response()->noContent();
    }
}
