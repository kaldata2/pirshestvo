<?php

namespace App\Http\Controllers;

use App\Models\DeliveryZone;
use App\Models\Order;
use App\Models\Product;
use App\Support\Cart;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password as PasswordRule;

class AccountController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();

        $orders = $user->orders()->with('items.product', 'items.package')->take(30)->get();

        // "Често поръчвате": продуктите от досегашните поръчки, подредени по брой поръчки.
        $ids = \App\Models\OrderItem::whereIn('order_id', $user->orders()->select('id'))->whereNotNull('product_id')
            ->selectRaw('product_id, count(*) as n')->groupBy('product_id')->orderByDesc('n')->limit(8)->pluck('product_id');
        $favorites = $ids->isEmpty() ? collect() : Product::active()->with('images')->whereIn('id', $ids)->get()
            ->sortBy(fn ($p) => $ids->search($p->id))->take(4)->values();

        return view('theme::account', [
            'user' => $user,
            'orders' => $orders,
            'favorites' => $favorites,
            'spent' => $orders->where('status', '!=', 'cancelled')->sum('total_cents'),
            'addresses' => $user->addresses()->with('zone')->get(),
            'zones' => DeliveryZone::where('is_active', true)->orderBy('sort_order')->get(),
            'map' => DeliveryController::mapData(),
        ]);
    }

    /** Една поръчка с всичко: какво, кога, къде, как е платена и докъде е стигнала. */
    public function order(Request $request, string $number)
    {
        $order = Order::where('user_id', $request->user()->id)->where('number', $number)
            ->with('items.product.images', 'items.package', 'zone')->firstOrFail();

        return view('theme::account-order', ['order' => $order]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'phone' => 'required|string|max:40',
            'newsletter' => 'nullable|boolean',
            'invoice.company' => 'nullable|string|max:160', 'invoice.eik' => 'nullable|string|max:20',
            'invoice.vat' => 'nullable|string|max:20', 'invoice.mol' => 'nullable|string|max:120', 'invoice.address' => 'nullable|string|max:255',
            'password' => ['nullable', 'confirmed', PasswordRule::defaults()],
            // Нова парола само със старата - открадната сесия не може да смени паролата.
            'current_password' => ['required_with:password', 'nullable', 'current_password'],
        ]);
        $user->fill(['name' => $data['name'], 'phone' => $data['phone'], 'newsletter' => (bool) ($data['newsletter'] ?? false),
            'invoice' => array_filter($data['invoice'] ?? []) ?: null, 'locale' => app()->getLocale()]);
        if (! empty($data['password'])) {
            $user->password = $data['password'];
            $user->setRememberToken(\Illuminate\Support\Str::random(60));
        }
        $user->save();
        if (! empty($data['password'])) {
            \Illuminate\Support\Facades\Auth::login($user, true); // новият знак за това устройство
            $request->session()->regenerate();
        }
        if ($user->newsletter) {
            NewsletterController::subscribe($user->email, 'account');
        }

        return redirect(lr('account'))->with('status', __('shop.saved'));
    }

    public function addressStore(Request $request)
    {
        $data = $request->validate([
            'label' => 'nullable|string|max:60',
            'delivery_zone_id' => 'required|integer|exists:delivery_zones,id',
            'address' => 'required|string|max:255',
            'details' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:40',
        ]);
        $user = $request->user();
        $data = self::locate($data);
        $data['is_default'] = ! $user->addresses()->exists();
        $user->addresses()->create($data);

        return redirect(lr('account').'#addresses')->with('status', __('shop.saved'));
    }

    public function addressUpdate(Request $request, int $address)
    {
        $data = $request->validate([
            'label' => 'nullable|string|max:60',
            'delivery_zone_id' => 'required|integer|exists:delivery_zones,id',
            'address' => 'required|string|max:255',
            'details' => 'nullable|string|max:255',
        ]);
        $request->user()->addresses()->whereKey($address)->firstOrFail()->update(self::locate($data));

        return redirect(lr('account').'#addresses')->with('status', __('shop.saved'));
    }

    /** Точката на адреса и зоната по картата, когато има зони с радиус. */
    private static function locate(array $data): array
    {
        if (\App\Support\Geo::enabled() && ($r = \App\Support\Geo::check($data['address'])) && $r['found']) {
            $data['lat'] = $r['lat'];
            $data['lng'] = $r['lng'];
            if ($r['zone']) {
                $data['delivery_zone_id'] = $r['zone']->id;
            }
        }

        return $data;
    }

    public function addressDefault(Request $request, int $address)
    {
        $user = $request->user();
        $user->addresses()->update(['is_default' => false]);
        $user->addresses()->whereKey($address)->update(['is_default' => true]);

        return redirect(lr('account').'#addresses');
    }

    public function addressDelete(Request $request, int $address)
    {
        $request->user()->addresses()->whereKey($address)->delete();

        return redirect(lr('account').'#addresses');
    }

    /** Повторна поръчка: слага продуктите от стара поръчка в количката. */
    public function reorder(Request $request, string $number)
    {
        $order = Order::where('user_id', $request->user()->id)->where('number', $number)->with('items')->firstOrFail();
        $added = 0;
        $missing = [];
        foreach ($order->items as $item) {
            if ($item->package_id && ($pk = \App\Models\Package::withAll()->active()->find($item->package_id))) {
                Cart::addSet($pk, $item->qty, (array) ($item->details['choices'] ?? []));
                $added++;
            } elseif ($item->product_id && ($p = Product::active()->find($item->product_id))) {
                Cart::add($p, $item->qty);
                $added++;
            } else {
                $missing[] = $item->package?->tr('name') ?? $item->product?->tr('name') ?? $item->name;
            }
        }
        $msg = $missing ? __('extra.reorder_missing', ['items' => implode(', ', $missing)]) : __('extra.reorder_done');

        return redirect(lr('cart'))->with($added ? 'status' : 'error', $added ? $msg : __('extra.reorder_none'));
    }

    /** Изтриване на профила: редът се изтрива изцяло; поръчките остават без връзка към него (счетоводство). */
    public function destroy(Request $request)
    {
        $request->validate(['password' => 'required|current_password']);
        $user = $request->user();
        abort_if($user->isStaff(), 403);
        auth()->logout();
        $user->delete();
        $request->session()->invalidate();

        return redirect(lr('home'));
    }
}
