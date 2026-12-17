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
        $inCart = $totals['lines']->pluck('product.id')->all();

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

    public function update(Request $request)
    {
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
