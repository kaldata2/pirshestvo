<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    protected static function booted(): void
    {
        static::saved(fn () => \App\Support\PageCache::flush());
        static::deleted(fn () => \App\Support\PageCache::flush());
    }

    use HasTranslations;

    protected $guarded = ['id'];

    protected $casts = ['title' => 'array', 'body' => 'array', 'in_footer' => 'boolean', 'is_active' => 'boolean'];
}
