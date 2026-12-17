<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['details' => 'array'];

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    /** Името на езика на читателя: "2 × Плато" или "Меню Класик · 20 души". */
    public function label(?string $locale = null): string
    {
        if ($this->package_id || $this->details) {
            $name = $this->package?->tr('name', $locale) ?? preg_replace('/ - .*$/u', '', $this->name);

            return $name.' · '.trans_choice('extra.persons', $this->qty, ['n' => $this->qty], $locale);
        }

        return $this->qty.' × '.($this->product?->tr('name', $locale) ?: $this->name);
    }

    /** Избраното в пакета: [['slot' => ..., 'product' => ...], ...] на езика на читателя. */
    public function detailLines(?string $locale = null): array
    {
        $choices = (array) ($this->details['choices'] ?? []);
        if ($this->package && $choices) {
            $this->package->loadMissing('slots.options.product');
            $lines = $this->package->describe($choices, $locale);
            if ($lines) {
                return $lines;
            }
        }

        return (array) ($this->details['lines'] ?? []);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
