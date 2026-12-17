<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Готово меню за N души: позиции (слотове) с избор кое ястие да е във всяка. */
class Package extends Model
{
    use HasTranslations;

    protected static function booted(): void
    {
        static::saved(fn () => \App\Support\PageCache::flush());
        static::deleted(fn () => \App\Support\PageCache::flush());
    }

    protected $guarded = ['id'];

    protected $casts = ['name' => 'array', 'short' => 'array', 'description' => 'array', 'is_featured' => 'boolean', 'is_active' => 'boolean'];

    public function slots(): HasMany
    {
        return $this->hasMany(PackageSlot::class)->orderBy('sort_order');
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function imageUrl(): ?string
    {
        return $this->image ? asset('storage/'.$this->image) : null;
    }

    public function clampPersons(int $persons): int
    {
        return max($this->min_persons, min($this->max_persons, $persons));
    }

    /**
     * Изборът на клиента, проверен срещу позициите: [id на позиция => id на продукт].
     * Непознат или липсващ избор става предложеното ястие.
     */
    public function normalizeChoices(array $choices): array
    {
        $out = [];
        foreach ($this->slots as $slot) {
            $options = $slot->options->filter(fn ($o) => $o->product?->is_active);
            $pick = $options->firstWhere('product_id', (int) ($choices[$slot->id] ?? 0))
                ?? $options->firstWhere('is_default', true) ?? $options->first();
            if ($pick) {
                $out[$slot->id] = $pick->product_id;
            }
        }

        return $out;
    }

    /** Цена на човек с доплащанията за избраните замени. */
    public function perPersonCents(array $choices): int
    {
        $extra = 0;
        foreach ($this->slots as $slot) {
            $extra += (int) ($slot->options->firstWhere('product_id', $choices[$slot->id] ?? 0)?->extra_cents ?? 0);
        }

        return $this->price_per_person_cents + $extra;
    }

    /** "Студено предястие: Мини брускети" за всяка позиция. */
    public function describe(array $choices, ?string $locale = null): array
    {
        $lines = [];
        foreach ($this->slots as $slot) {
            $product = $slot->options->firstWhere('product_id', $choices[$slot->id] ?? 0)?->product;
            if ($product) {
                $lines[] = ['slot' => $slot->tr('name', $locale), 'product' => $product->tr('name', $locale), 'note' => $slot->tr('note', $locale), 'product_id' => $product->id, 'slot_id' => $slot->id];
            }
        }

        return $lines;
    }

    public function price(): string
    {
        return Money::format($this->price_per_person_cents);
    }

    public static function withAll(): Builder
    {
        return static::query()->with(['slots.options.product.images']);
    }
}
