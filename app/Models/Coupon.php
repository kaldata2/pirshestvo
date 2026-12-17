<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'is_active' => 'boolean', 'first_order_only' => 'boolean'];

    public function isUsable(int $subtotalCents): bool
    {
        return $this->is_active
            && (! $this->starts_at || $this->starts_at->isPast())
            && (! $this->ends_at || $this->ends_at->isFuture())
            && ($this->max_uses === null || $this->used_count < $this->max_uses)
            && $subtotalCents >= $this->min_order_cents;
    }

    public function discountFor(int $subtotalCents): int
    {
        return match ($this->type) {
            'percent' => (int) round($subtotalCents * min(100, $this->value) / 100),
            'fixed' => min($subtotalCents, $this->value),
            default => 0,
        };
    }
}
