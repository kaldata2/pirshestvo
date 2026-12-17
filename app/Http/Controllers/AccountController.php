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

        return view('theme::account', [
            'user' => $user,
            'orders' => $user->orders()->with('items')->take(30)->get(),
            'addresses' => $user->addresses()->with('zone')->get(),
            'zones' => DeliveryZone::where('is_active', true)->orderBy('sort_order')->get(),
        ]);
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
            'password' => ['nullable', 'confirmed', PasswordRule::min(8)],
        ]);
        $user->fill(['name' => $data['name'], 'phone' => $data['phone'], 'newsletter' => (bool) ($data['newsletter'] ?? false),
            'invoice' => array_filter($data['invoice'] ?? []) ?: null, 'locale' => app()->getLocale()]);
        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }
        $user->save();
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
            'phone' => 'nullable|string|max:40',
        ]);
        $user = $request->user();
        $data['is_default'] = ! $user->addresses()->exists();
        $user->addresses()->create($data);

        return redirect(lr('account').'#addresses')->with('status', __('shop.saved'));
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
        foreach ($order->items as $item) {
            if ($item->product_id && ($p = Product::active()->find($item->product_id))) {
                Cart::add($p, $item->qty);
            }
        }

        return redirect(lr('cart'));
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
