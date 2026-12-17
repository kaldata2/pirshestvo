<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class GiftVoucher extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['paid_at' => 'datetime', 'sent_at' => 'datetime', 'expires_at' => 'datetime'];

    protected static function booted(): void
    {
        static::creating(function (self $v) {
            $v->token ??= Str::random(40);
            $v->balance_cents ??= $v->amount_cents;
            while (! $v->code || self::where('code', $v->code)->exists()) {
                // Без букви, които се бъркат (0/O, 1/I).
                $v->code = 'PIR-'.substr(str_shuffle(str_repeat('ABCDEFGHJKLMNPQRSTUVWXYZ23456789', 3)), 0, 6);
            }
        });
    }

    /** Активен, неизтекъл и с остатък. */
    public function isUsable(): bool
    {
        return $this->status === 'active' && $this->balance_cents > 0 && (! $this->expires_at || $this->expires_at->isFuture());
    }

    public static function findUsable(?string $code): ?self
    {
        $v = $code ? self::where('code', strtoupper(trim($code)))->first() : null;

        return $v && $v->isUsable() ? $v : null;
    }

    /** Отбелязва ваучера като платен и праща писмата (веднъж). */
    public function activate(string $paymentRef = ''): void
    {
        if ($this->status !== 'pending') {
            return;
        }
        $this->update(['status' => 'active', 'paid_at' => now(), 'payment_ref' => $paymentRef ?: $this->payment_ref, 'expires_at' => now()->addMonths(12)->endOfDay()]);
        $this->send();
    }

    public function send(): void
    {
        try {
            \Illuminate\Support\Facades\Mail::to($this->recipient_email ?: $this->buyer_email)->locale($this->locale)->send(new \App\Mail\GiftVoucherMail($this));
            if ($this->recipient_email && strcasecmp($this->recipient_email, $this->buyer_email) !== 0) {
                \Illuminate\Support\Facades\Mail::to($this->buyer_email)->locale($this->locale)->send(new \App\Mail\GiftVoucherMail($this, true));
            }
            $this->update(['sent_at' => now()]);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
