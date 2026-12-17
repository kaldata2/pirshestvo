<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NewsletterSubscriber extends Model
{
    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::creating(fn (self $s) => $s->token ??= \Illuminate\Support\Str::random(48));
    }

    protected $casts = ['confirmed_at' => 'datetime', 'unsubscribed_at' => 'datetime'];
}
