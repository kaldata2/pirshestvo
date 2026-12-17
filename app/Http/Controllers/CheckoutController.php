<?php

namespace App\Http\Controllers;

use App\Mail\OrderPlaced;
use App\Models\DeliveryZone;
use App\Models\Order;
use App\Models\Setting;
use App\Support\Cart;
use App\Support\Stripe;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{
    /** Дните, в които може да се достави (без почивните, след нужното време за приготвяне). */
    public static function dates(): array
    {
        $lead = (int) Cart::lines()->max(fn ($l) => $l->product->lead_hours) ?: (int) setting('shop.lead_hours', 24);
        $closed = collect(preg_split('/\R/', (string) setting('shop.closed_days', '')))->map(fn ($d) => trim($d))->filter()->all();
        $start = now()->addHours($lead)->startOfDay();
        $dates = [];
        for ($d = $start->copy(); count($dates) < 21; $d->addDay()) {
            if (! in_array($d->format('d.m.Y'), $closed, true)) {
                $dates[] = $d->copy();
            }
        }

        return $dates;
    }

    public static function slots(): array
    {
        return collect(preg_split('/\R/', (string) setting('shop.slots', "08:00-10:00\n10:00-12:00\n12:00-14:00\n14:00-16:00\n16:00-18:00\n18:00-20:00")))
            ->map(fn ($s) => trim($s))->filter()->values()->all();
    }

    public static function methods(): array
    {
        return array_values(array_filter([
            setting('pay.card', false) && Setting::secret('pay.stripe_secret') ? 'card' : null,
            setting('pay.cash', true) ? 'cash' : null,
            setting('pay.bank', true) ? 'bank' : null,
        ]));
    }

    public function show()
    {
        if (Cart::count() === 0) {
            return redirect(lr('cart'));
        }

        return view('theme::checkout', [
            'zones' => DeliveryZone::where('is_active', true)->orderBy('sort_order')->get(),
            'dates' => self::dates(),
            'slots' => self::slots(),
            'methods' => self::methods(),
            'totals' => Cart::totals(),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless(setting('shop.enabled', true), 403);
        $methods = self::methods();
        $data = $request->validate([
            'delivery_method' => 'required|in:delivery,pickup',
            'zone' => 'required_if:delivery_method,delivery|nullable|integer|exists:delivery_zones,id',
            'address' => 'required_if:delivery_method,delivery|nullable|string|max:255',
            'date' => 'required|date_format:Y-m-d',
            'slot' => 'required|string|in:'.implode(',', self::slots()),
            'name' => 'required|string|max:120',
            'phone' => 'required|string|max:40',
            'email' => 'required|email|max:160',
            'wants_invoice' => 'nullable|boolean',
            'invoice.company' => 'required_if:wants_invoice,1|nullable|string|max:160',
            'invoice.eik' => 'required_if:wants_invoice,1|nullable|string|max:20',
            'invoice.vat' => 'nullable|string|max:20',
            'invoice.mol' => 'nullable|string|max:120',
            'invoice.address' => 'required_if:wants_invoice,1|nullable|string|max:255',
            'payment' => 'required|in:'.implode(',', $methods ?: ['cash']),
            'notes' => 'nullable|string|max:2000',
            'newsletter' => 'nullable|boolean',
            'terms' => 'accepted',
        ]);

        $date = Carbon::parse($data['date']);
        abort_unless(collect(self::dates())->contains(fn ($d) => $d->isSameDay($date)), 422);

        $pickup = $data['delivery_method'] === 'pickup';
        $zone = $pickup ? null : DeliveryZone::find($data['zone']);
        $t = Cart::totals($zone, $pickup);
        if ($t['lines']->isEmpty()) {
            return redirect(lr('cart'));
        }
        if ($t['subtotal'] < $t['min_order']) {
            return back()->withErrors(['cart' => __('shop.min_order', ['sum' => money($t['min_order'])])])->withInput();
        }

        $order = DB::transaction(function () use ($data, $t, $zone, $pickup) {
            $order = Order::create([
                'number' => now()->format('ymd').'-'.strtoupper(Str::random(4)),
                'locale' => app()->getLocale(),
                'name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'],
                'wants_invoice' => (bool) ($data['wants_invoice'] ?? false),
                'invoice' => ($data['wants_invoice'] ?? false) ? ($data['invoice'] ?? null) : null,
                'delivery_method' => $pickup ? 'pickup' : 'delivery',
                'delivery_zone_id' => $zone?->id,
                'address' => $pickup ? null : $data['address'],
                'delivery_date' => $data['date'],
                'delivery_slot' => $data['slot'],
                'subtotal_cents' => $t['subtotal'], 'discount_cents' => $t['discount'],
                'delivery_cents' => $t['delivery'], 'total_cents' => $t['total'],
                'coupon_code' => $t['discount'] || ($t['coupon'] && $t['coupon']->type === 'delivery') ? $t['coupon']?->code : null,
                'payment_method' => $data['payment'],
                'notes' => $data['notes'] ?? null,
            ]);
            foreach ($t['lines'] as $line) {
                $order->items()->create([
                    'product_id' => $line->product->id,
                    'name' => $line->product->tr('name', 'bg'),
                    'unit_price_cents' => $line->product->price_cents,
                    'qty' => $line->qty,
                    'total_cents' => $line->total,
                ]);
            }
            if ($order->coupon_code) {
                $t['coupon']->increment('used_count');
            }

            return $order;
        });

        if ($data['newsletter'] ?? false) {
            NewsletterController::subscribe($data['email'], 'checkout');
        }

        Cart::clear();

        if ($order->payment_method === 'card') {
            try {
                return redirect()->away(Stripe::checkoutUrl($order));
            } catch (\Throwable $e) {
                report($e);
                $order->update(['payment_method' => 'cash']);
            }
        }

        $this->notify($order);

        return redirect(lr('order.done', ['number' => $order->number]));
    }

    public function done(Request $request, string $number)
    {
        $order = Order::where('number', $number)->with('items')->firstOrFail();

        // Връщане от Stripe: проверява плащането веднага, без да чака известието.
        if ($request->query('session_id') && $order->payment_status !== 'paid') {
            if (Stripe::confirm($order, (string) $request->query('session_id'))) {
                $this->notify($order->fresh());
            }
        }

        return view('theme::order-done', ['order' => $order->fresh('items')]);
    }

    private function notify(Order $order): void
    {
        try {
            Mail::to($order->email)->locale($order->locale)->send(new OrderPlaced($order));
            if ($admin = setting('contact.email')) {
                Mail::to($admin)->locale('bg')->send(new OrderPlaced($order, true));
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
