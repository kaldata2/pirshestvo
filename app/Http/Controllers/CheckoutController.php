<?php

namespace App\Http\Controllers;

use App\Models\DeliveryZone;
use App\Models\Order;
use App\Models\Setting;
use App\Support\Cart;
use App\Support\Stripe;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{
    /** Дните, в които може да се достави (без почивните, след нужното време за приготвяне). */
    public static function dates(): array
    {
        $lead = (int) Cart::lines()->max(fn ($l) => $l->lead_hours) ?: (int) setting('shop.lead_hours', 24);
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

    /** Капаро в центове за дадена сума и начин на плащане (0 = не се иска). */
    public static function depositFor(int $total, string $method): int
    {
        $from = (int) setting('pay.deposit_from_cents', 0);
        $percent = min(100, max(0, (int) setting('pay.deposit_percent', 30)));

        return $method === 'cash' && $from > 0 && $percent > 0 && $total >= $from ? (int) round($total * $percent / 100) : 0;
    }

    public static function cardEnabled(): bool
    {
        return setting('pay.card', false) && Setting::secret('pay.stripe_secret');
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
            'user' => auth()->user(),
            'depositFrom' => (int) setting('pay.deposit_from_cents', 0),
            'depositPercent' => (int) setting('pay.deposit_percent', 30),
            'map' => DeliveryController::mapData(),
            'addresses' => auth()->user()?->addresses()->get() ?? collect(),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless(setting('shop.enabled', true), 403);
        if (! $request->user()) {
            \App\Support\Bots::check($request);
        }
        $methods = self::methods();
        $data = $request->validate([
            'delivery_method' => 'required|in:delivery,pickup',
            'zone' => 'required_if:delivery_method,delivery|nullable|integer|exists:delivery_zones,id',
            'address' => 'required_if:delivery_method,delivery|nullable|string|max:255',
            'address_details' => 'nullable|string|max:255',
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
        // Проверка на адреса по картата: намереният адрес решава зоната; извън зоните - не се доставя.
        if (! $pickup && \App\Support\Geo::enabled()) {
            $geo = \App\Support\Geo::check($data['address']);
            if ($geo['found'] && ! $geo['zone']) {
                return back()->withErrors(['address' => __('extra.dz_outside', ['km' => DeliveryController::km($geo['km'])])])->withInput();
            }
            if ($geo['zone']) {
                $zone = $geo['zone'];
            }
        }
        $t = Cart::totals($zone, $pickup);
        if ($t['lines']->isEmpty()) {
            return redirect(lr('cart'));
        }
        // Код "само за първа поръчка": не важи, ако с този имейл или профил вече има поръчка.
        if ($t['coupon']?->first_order_only && Order::where('status', '!=', 'cancelled')
            ->where(fn ($q) => $q->where('email', $data['email'])->when(auth()->id(), fn ($q, $id) => $q->orWhere('user_id', $id)))->exists()) {
            session()->forget('coupon');

            return back()->withErrors(['cart' => __('extra.coupon_first_only')])->withInput();
        }
        if ($t['subtotal'] < $t['min_order']) {
            return back()->withErrors(['cart' => __('shop.min_order', ['sum' => money($t['min_order'])])])->withInput();
        }

        $order = DB::transaction(function () use ($data, $t, $zone, $pickup) {
            do {
                $number = now()->format('ymd').'-'.strtoupper(Str::random(5));
            } while (Order::where('number', $number)->exists());
            $order = Order::create([
                'number' => $number,
                'user_id' => auth()->id(),
                'locale' => app()->getLocale(),
                'name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'],
                'wants_invoice' => (bool) ($data['wants_invoice'] ?? false),
                'invoice' => ($data['wants_invoice'] ?? false) ? ($data['invoice'] ?? null) : null,
                'delivery_method' => $pickup ? 'pickup' : 'delivery',
                'delivery_zone_id' => $zone?->id,
                'address' => $pickup ? null : $data['address'],
                'address_details' => $pickup ? null : ($data['address_details'] ?? null),
                'delivery_date' => $data['date'],
                'delivery_slot' => $data['slot'],
                'subtotal_cents' => $t['subtotal'], 'discount_cents' => $t['discount'],
                'delivery_cents' => $t['delivery'], 'total_cents' => $t['total'],
                'coupon_code' => $t['discount'] || ($t['coupon'] && $t['coupon']->type === 'delivery') ? $t['coupon']?->code : null,
                'voucher_code' => $t['voucher_cents'] ? $t['voucher']?->code : null,
                'voucher_cents' => $t['voucher_cents'],
                'payment_method' => $data['payment'],
                'deposit_cents' => self::depositFor($t['total'], $data['payment']),
                'notes' => $data['notes'] ?? null,
            ]);
            foreach ($t['lines'] as $line) {
                if ($line->type === 'set') {
                    $pk = $line->package;
                    $order->items()->create([
                        'package_id' => $pk->id,
                        'name' => $pk->tr('name', 'bg').' - '.trans_choice('extra.persons', $line->qty, ['n' => $line->qty], 'bg'),
                        'unit_price_cents' => intdiv($line->total, max(1, $line->qty)),
                        'qty' => $line->qty,
                        'total_cents' => $line->total,
                        'details' => ['choices' => $line->choices, 'lines' => $pk->describe($line->choices, 'bg')],
                    ]);

                    continue;
                }
                $order->items()->create([
                    'product_id' => $line->product->id,
                    'name' => $line->product->tr('name', 'bg'),
                    'unit_price_cents' => $line->product->price_cents,
                    'qty' => $line->qty,
                    'total_cents' => $line->total,
                ]);
            }
            if ($order->coupon_code) {
                // Броячът се вдига само ако още има свободни използвания (двама души с един и същ код едновременно).
                $c = $t['coupon'];
                $ok = \App\Models\Coupon::whereKey($c->id)->when($c->max_uses !== null, fn ($q) => $q->whereColumn('used_count', '<', 'max_uses'))->increment('used_count');
                abort_unless($ok, 409, __('shop.coupon_invalid'));
            }
            if ($order->voucher_cents) {
                $v = \App\Models\GiftVoucher::whereKey($t['voucher']->id)->lockForUpdate()->first();
                abort_unless($v && $v->isUsable() && $v->balance_cents >= $order->voucher_cents, 409);
                $left = $v->balance_cents - $order->voucher_cents;
                $v->update(['balance_cents' => $left, 'status' => $left > 0 ? 'active' : 'used']);
            }

            return $order;
        });

        // Логнат клиент: новият адрес и данните за фактура се запазват в профила за следващия път.
        if ($user = $request->user()) {
            if (! $pickup && ! $user->addresses()->where('address', $data['address'])->exists()) {
                $user->addresses()->create(['delivery_zone_id' => $zone?->id, 'address' => $data['address'], 'details' => $data['address_details'] ?? null, 'lat' => $geo['lat'] ?? null, 'lng' => $geo['lng'] ?? null, 'phone' => $data['phone'], 'is_default' => ! $user->addresses()->exists()]);
            }
            if ($order->wants_invoice && ! $user->invoice) {
                $user->update(['invoice' => $order->invoice]);
            }
            if (! $user->phone) {
                $user->update(['phone' => $data['phone']]);
            }
        }

        if ($data['newsletter'] ?? false) {
            NewsletterController::subscribe($data['email'], 'checkout');
        }

        Cart::clear();

        if ($order->total_cents === 0) {
            $order->update(['payment_status' => 'paid', 'deposit_cents' => 0]);
        }

        // С карта се плаща цялата сума или само капарото (при плащане при доставка над прага).
        if ($order->total_cents > 0 && ($order->payment_method === 'card' || ($order->deposit_cents && self::cardEnabled()))) {
            try {
                return redirect()->away(Stripe::checkoutUrl($order));
            } catch (\Throwable $e) {
                report($e);
                if ($order->payment_method === 'card') {
                    $order->update(['payment_method' => 'cash', 'deposit_cents' => self::depositFor($order->total_cents, 'cash')]);
                }
            }
        }

        $order->sendPlacedMails();

        return redirect($order->url(app()->getLocale()));
    }

    public function done(Request $request, string $number)
    {
        $order = Order::where('number', $number)->with('items')->firstOrFail();
        // Страницата е с лични данни: отваря се само с ключа от връзката или от собственика на поръчката.
        $own = $request->user() && $order->user_id === $request->user()->id;
        abort_unless($own || hash_equals($order->accessKey(), (string) $request->query('k')), 404);

        // Връщане от Stripe: проверява плащането веднага, без да чака известието.
        if ($request->query('session_id') && $order->payment_status === 'pending') {
            if (Stripe::confirm($order, (string) $request->query('session_id'))) {
                $order->fresh()->sendPlacedMails();
            }
        }

        return view('theme::order-done', ['order' => $order->fresh('items')]);
    }

    /** "Плати сега" от страницата на поръчката: нова страница за плащане в Stripe за същата поръчка. */
    public function pay(Request $request, string $number)
    {
        $order = Order::where('number', $number)->firstOrFail();
        $own = $request->user() && $order->user_id === $request->user()->id;
        abort_unless($own || hash_equals($order->accessKey(), (string) $request->query('k')), 404);
        if (! $order->payable()) {
            return redirect($order->url(app()->getLocale()));
        }
        try {
            return redirect()->away(Stripe::checkoutUrl($order));
        } catch (\Throwable $e) {
            report($e);

            return redirect($order->url(app()->getLocale()))->with('error', __('shop.pay_failed'));
        }
    }
}
