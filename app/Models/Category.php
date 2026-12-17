<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use HasTranslations;

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::saved(fn () => \App\Support\PageCache::flush());
        static::deleted(fn () => \App\Support\PageCache::flush());
        static::saving(fn (self $c) => $c->image = \App\Support\Images::optimize($c->image));
    }

    protected $casts = ['name' => 'array', 'description' => 'array', 'is_active' => 'boolean'];

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
