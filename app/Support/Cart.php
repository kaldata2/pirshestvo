<?php

namespace App\Support;

use App\Models\Coupon;
use App\Models\DeliveryZone;
use App\Models\Package;
use App\Models\Product;
use Illuminate\Support\Collection;

/** Количката е в сесията: [id на продукт => брой] и код за отстъпка. */
class Cart
{
    public static function raw(): array
    {
        return (array) session('cart', []);
    }

    /** Готови менюта в количката: [ключ => [id, persons, choices]]. */
    public static function sets(): array
    {
        return (array) session('cart_sets', []);
    }

    public static function count(): int
    {
        return array_sum(self::raw()) + count(self::sets());
    }

    /** Добавя пакет; същият пакет със същия избор само сменя броя хора. */
    public static function addSet(Package $package, int $persons, array $choices): void
    {
        $choices = $package->normalizeChoices($choices);
        ksort($choices);
        $key = $package->id.'-'.substr(md5(json_encode($choices)), 0, 8);
        $sets = self::sets();
        $sets[$key] = ['id' => $package->id, 'persons' => $package->clampPersons($persons), 'choices' => $choices];
        session(['cart_sets' => $sets]);
    }

    public static function setPersons(string $key, int $persons): void
    {
        $sets = self::sets();
        if (! isset($sets[$key])) {
            return;
        }
        if ($persons <= 0) {
            unset($sets[$key]);
        } elseif ($p = Package::find($sets[$key]['id'])) {
            $sets[$key]['persons'] = $p->clampPersons($persons);
        }
        session(['cart_sets' => $sets]);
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
        session()->forget(['cart', 'cart_sets', 'coupon', 'voucher']);
    }

    /**
     * Редовете на количката - продукти и готови менюта, в един вид:
     * key, type (product|set), product, package, name, url, image, unit, qty, total, details, lead_hours.
     */
    public static function lines(): Collection
    {
        $raw = self::raw();
        $lines = collect();
        if ($raw) {
            $lines = Product::active()->with('images')->whereIn('id', array_keys($raw))->get()
                ->map(fn (Product $p) => (object) [
                    'key' => (string) $p->id, 'type' => 'product', 'product' => $p, 'package' => null,
                    'name' => $p->tr('name'), 'url' => lr('product', $p->slug), 'image' => $p->imageUrl(),
                    'unit' => $p->price(), 'qty' => $raw[$p->id], 'total' => $p->price_cents * $raw[$p->id],
                    'details' => [], 'lead_hours' => $p->lead_hours,
                ])->values();
        }

        $sets = self::sets();
        if ($sets) {
            $packages = Package::withAll()->active()->whereIn('id', array_column($sets, 'id'))->get()->keyBy('id');
            foreach ($sets as $key => $set) {
                $pk = $packages[$set['id']] ?? null;
                if (! $pk) {
                    continue;
                }
                $choices = $pk->normalizeChoices($set['choices'] ?? []);
                $per = $pk->perPersonCents($choices);
                $lines->push((object) [
                    'key' => (string) $key, 'type' => 'set', 'product' => null, 'package' => $pk,
                    'name' => $pk->tr('name'), 'url' => lr('package', $pk->slug), 'image' => $pk->imageUrl(),
                    'unit' => __('extra.per_person', ['sum' => Money::format($per)]), 'qty' => (int) $set['persons'],
                    'total' => $per * (int) $set['persons'], 'details' => $pk->describe($choices), 'choices' => $choices,
                    'lead_hours' => $pk->lead_hours,
                ]);
            }
        }

        return $lines;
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
