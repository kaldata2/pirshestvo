<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected static function booted(): void
    {
        static::saved(fn () => \App\Support\PageCache::flush());
        static::deleted(fn () => \App\Support\PageCache::flush());
    }

    use HasTranslations;

    protected $guarded = ['id'];

    protected $casts = [
        'name' => 'array', 'short' => 'array', 'description' => 'array', 'ingredients' => 'array',
        'allergens' => 'array', 'diets' => 'array',
        'is_featured' => 'boolean', 'is_new' => 'boolean', 'is_active' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function isOnSale(): bool
    {
        return $this->compare_at_cents !== null && $this->compare_at_cents > $this->price_cents;
    }

    public function price(): string
    {
        return Money::format($this->price_cents);
    }

    public function oldPrice(): ?string
    {
        return $this->isOnSale() ? Money::format($this->compare_at_cents) : null;
    }

    public function imageUrl(): ?string
    {
        $path = $this->images->first()?->path;

        return $path ? asset('storage/'.$path) : null;
    }

    /** "За 8-10 души" / "24 бр." */
    public function servesText(): ?string
    {
        if ($this->serves_min && $this->serves_max && $this->serves_min !== $this->serves_max) {
            return __('shop.serves_range', ['min' => $this->serves_min, 'max' => $this->serves_max]);
        }
        if ($this->serves_min) {
            return trans_choice('shop.serves', $this->serves_min, ['count' => $this->serves_min]);
        }

        return null;
    }
}
