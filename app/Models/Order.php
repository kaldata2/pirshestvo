<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const STATUSES = ['new', 'confirmed', 'preparing', 'delivering', 'done', 'cancelled'];

    protected $guarded = ['id'];

    protected $casts = ['invoice' => 'array', 'wants_invoice' => 'boolean', 'delivery_date' => 'date', 'holds_released_at' => 'datetime'];

    protected static function booted(): void
    {
        // Отказана поръчка (от панела или изтекло плащане) връща ваучера и кода за отстъпка.
        static::updated(function (self $order) {
            if ($order->wasChanged('status') && $order->status === 'cancelled') {
                $order->releaseHolds();
            }
        });
    }

    /**
     * Ключ за страницата на поръчката: без него (или без вход като собственика) тя не се отваря,
     * защото номерът може да се налучка, а там има имейл, продукти и код на ваучер.
     */
    public function accessKey(): string
    {
        return substr(hash_hmac('sha256', 'order|'.$this->number, (string) config('app.key')), 0, 24);
    }

    public function url(?string $locale = null, array $query = []): string
    {
        return lr('order.done', ['number' => $this->number], $locale ?? ($this->locale ?: null)).'?'.http_build_query(['k' => $this->accessKey()] + $query);
    }

    /** Може ли да се плати с карта сега: чака плащане (цялата сума или капарото), не е отказана и картите са включени. */
    public function payable(): bool
    {
        return $this->payment_status === 'pending' && $this->status === 'new' && $this->total_cents > 0
            && ($this->payment_method === 'card' || $this->deposit_cents > 0)
            && \App\Http\Controllers\CheckoutController::cardEnabled();
    }

    /** Връща остатъка по подаръчния ваучер и използването на кода за отстъпка (само веднъж). */
    public function releaseHolds(): void
    {
        if (! static::whereKey($this->id)->whereNull('holds_released_at')->update(['holds_released_at' => now()])) {
            return;
        }
        if ($this->voucher_cents && $this->voucher_code && ($v = GiftVoucher::where('code', $this->voucher_code)->lockForUpdate()->first())) {
            if (in_array($v->status, ['active', 'used'], true)) {
                $v->update(['balance_cents' => min($v->amount_cents, $v->balance_cents + $this->voucher_cents), 'status' => 'active']);
            }
        }
        if ($this->coupon_code) {
            Coupon::where('code', $this->coupon_code)->where('used_count', '>', 0)->decrement('used_count');
        }
    }

    /** Писмата за нова поръчка: до клиента (на неговия език) и до екипа. */
    public function sendPlacedMails(): void
    {
        try {
            \Illuminate\Support\Facades\Mail::to($this->email)->locale($this->locale ?: 'bg')->send(new \App\Mail\OrderPlaced($this));
            if ($admin = setting('contact.email')) {
                \Illuminate\Support\Facades\Mail::to($admin)->locale('bg')->send(new \App\Mail\OrderPlaced($this, true));
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function review(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Review::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(DeliveryZone::class, 'delivery_zone_id');
    }
}
