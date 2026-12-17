<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Models\Product;
use App\Support\Cart;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function show()
    {
        $totals = Cart::totals();
        $inCart = $totals['lines']->pluck('product.id')->filter()->all();

        return view('theme::cart', [
            'totals' => $totals,
            // "Добавете и..." - десерти и напитки, които още не са в количката.
            'upsell' => setting('mkt.upsell', true) ? Product::active()->with('images')
                ->whereHas('category', fn ($q) => $q->whereIn('slug', ['deserti', 'napitki']))
                ->whereNotIn('id', $inCart)->inRandomOrder()->take(4)->get() : collect(),
        ]);
    }

    public function add(Request $request)
    {
        $data = $request->validate(['product' => 'required|integer', 'qty' => 'nullable|integer|min:1|max:999']);
        $product = Product::active()->findOrFail($data['product']);
        Cart::add($product, (int) ($data['qty'] ?? 1));

        if ($request->expectsJson()) {
            return response()->json(['count' => Cart::count(), 'message' => __('shop.added', ['name' => $product->tr('name')])]);
        }

        return back()->with('status', __('shop.added', ['name' => $product->tr('name')]));
    }

    /** Готово меню: брой хора и избрани ястия. */
    public function addSet(Request $request)
    {
        $data = $request->validate(['package' => 'required|integer', 'persons' => 'required|integer|min:1|max:999', 'choices' => 'nullable|array', 'choices.*' => 'integer']);
        $package = \App\Models\Package::withAll()->active()->findOrFail($data['package']);
        Cart::addSet($package, (int) $data['persons'], $data['choices'] ?? []);
        $msg = __('shop.added', ['name' => $package->tr('name')]);

        if ($request->expectsJson()) {
            return response()->json(['count' => Cart::count(), 'message' => $msg]);
        }

        return redirect(lr('cart'))->with('status', $msg);
    }

    public function update(Request $request)
    {
        if ($request->filled('set')) {
            $data = $request->validate(['set' => 'required|string|max:40', 'qty' => 'required|integer|min:0|max:999']);
            Cart::setPersons($data['set'], (int) $data['qty']);

            return redirect(lr('cart'));
        }
        $data = $request->validate(['product' => 'required|integer', 'qty' => 'required|integer|min:0|max:999']);
        $product = Product::find($data['product']);
        $qty = (int) $data['qty'];
        if ($product && $qty > 0 && $qty < $product->min_qty) {
            $qty = $product->min_qty;
        }
        Cart::set((int) $data['product'], $qty);

        return redirect(lr('cart'));
    }

    public function coupon(Request $request)
    {
        $code = strtoupper(trim((string) $request->input('code')));
        if ($request->boolean('remove_voucher')) {
            session()->forget('voucher');

            return redirect(lr('cart'));
        }
        if ($code === '') {
            session()->forget('coupon');

            return redirect(lr('cart'));
        }
        if ($voucher = \App\Models\GiftVoucher::findUsable($code)) {
            session(['voucher' => $voucher->code]);

            return redirect(lr('cart'))->with('status', __('extra.voucher_applied'));
        }
        $coupon = Coupon::where('code', $code)->first();
        if (! $coupon || ! $coupon->isUsable(Cart::subtotal())) {
            return redirect(lr('cart'))->withErrors(['code' => __('shop.coupon_invalid')])->withInput();
        }
        session(['coupon' => $coupon->code]);

        return redirect(lr('cart'))->with('status', __('shop.coupon_applied'));
    }
}
