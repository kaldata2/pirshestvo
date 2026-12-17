<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_approved' => 'boolean', 'rating' => 'integer'];

    protected static function booted(): void
    {
        static::saved(fn () => \App\Support\PageCache::flush());
        static::deleted(fn () => \App\Support\PageCache::flush());
    }

    public function scopeApproved($query)
    {
        return $query->where('is_approved', true);
    }
}
