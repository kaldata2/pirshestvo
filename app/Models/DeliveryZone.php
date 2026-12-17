<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;

class DeliveryZone extends Model
{
    protected static function booted(): void
    {
        static::saved(fn () => \App\Support\PageCache::flush());
        static::deleted(fn () => \App\Support\PageCache::flush());
    }

    use HasTranslations;

    protected $guarded = ['id'];

    protected $casts = ['name' => 'array', 'is_active' => 'boolean', 'radius_km' => 'float'];
}
