<?php

namespace App\Support;

use App\Models\Coupon;
use App\Models\DeliveryZone;
use App\Models\Product;
use Illuminate\Support\Collection;

/** Количката е в сесията: [id на продукт => брой] и код за отстъпка. */
class Cart
{
    public static function raw(): array
    {
        return (array) session('cart', []);
    }

    public static function count(): int
    {
        return array_sum(self::raw());
    }

    public static function set(int $productId, int $qty): void
    {
        $cart = self::raw();
        if ($qty <= 0) {
            unset($cart[$productId]);
        } else {
            $cart[$productId] = min($qty, 999);
        }
        session(['cart' => $cart]);
    }

    public static function add(Product $product, int $qty): void
    {
        $current = self::raw()[$product->id] ?? 0;
        self::set($product->id, max($product->min_qty, $current + $qty));
    }

    public static function clear(): void
    {
        session()->forget(['cart', 'coupon', 'voucher']);
    }

    /** @return Collection<int, object{product: Product, qty: int, total: int}> */
    public static function lines(): Collection
    {
        $raw = self::raw();
        if (! $raw) {
            return collect();
        }

        return Product::active()->with('images')->whereIn('id', array_keys($raw))->get()
            ->map(fn (Product $p) => (object) ['product' => $p, 'qty' => $raw[$p->id], 'total' => $p->price_cents * $raw[$p->id]])
            ->values();
    }

    public static function subtotal(?Collection $lines = null): int
    {
        return (int) ($lines ?? self::lines())->sum('total');
    }

    public static function coupon(): ?Coupon
    {
        $code = session('coupon');

        return $code ? Coupon::where('code', $code)->first() : null;
    }

    public static function voucher(): ?\App\Models\GiftVoucher
    {
        return \App\Models\GiftVoucher::findUsable(session('voucher'));
    }

    /** Отстъпка, доставка и общо за дадена зона. */
    public static function totals(?DeliveryZone $zone = null, bool $pickup = false): array
    {
        $lines = self::lines();
        $subtotal = self::subtotal($lines);
        $coupon = self::coupon();
        $discount = $coupon && $coupon->isUsable($subtotal) ? $coupon->discountFor($subtotal) : 0;

        $delivery = 0;
        if (! $pickup && $zone) {
            $freeFrom = $zone->free_from_cents ?: ((int) setting('mkt.free_delivery_cents', 0) ?: null);
            $delivery = $freeFrom && $subtotal >= $freeFrom ? 0 : $zone->fee_cents;
            if ($coupon && $coupon->type === 'delivery' && $coupon->isUsable($subtotal)) {
                $delivery = 0;
            }
        }

        // Подаръчният ваучер плаща от остатъка, след отстъпката и доставката.
        $voucher = self::voucher();
        $beforeVoucher = max(0, $subtotal - $discount + $delivery);
        $voucherCents = $voucher ? min($voucher->balance_cents, $beforeVoucher) : 0;

        return [
            'lines' => $lines,
            'voucher' => $voucher,
            'voucher_cents' => $voucherCents,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'delivery' => $delivery,
            'total' => $beforeVoucher - $voucherCents,
            'coupon' => $coupon,
            'min_order' => max((int) setting('shop.min_order_cents', 0), (int) ($zone?->min_order_cents ?? 0)),
        ];
    }
}
