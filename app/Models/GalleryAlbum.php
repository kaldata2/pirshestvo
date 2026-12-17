<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GalleryAlbum extends Model
{
    use HasTranslations;

    protected $guarded = ['id'];

    protected $casts = ['title' => 'array', 'description' => 'array', 'event_date' => 'date', 'is_active' => 'boolean'];

    protected static function booted(): void
    {
        static::saved(fn () => \App\Support\PageCache::flush());
        static::deleted(fn () => \App\Support\PageCache::flush());
    }

    public function photos(): HasMany
    {
        return $this->hasMany(GalleryPhoto::class)->orderBy('sort_order');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function coverUrl(): ?string
    {
        $p = $this->relationLoaded('photos') ? $this->photos->first() : $this->photos()->first();

        return $p ? asset('storage/'.$p->path) : null;
    }
}
