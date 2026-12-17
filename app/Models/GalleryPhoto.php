<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GalleryPhoto extends Model
{
    use HasTranslations;

    protected $guarded = ['id'];

    protected $casts = ['alt' => 'array'];

    protected static function booted(): void
    {
        // Смалява снимката и я прави WebP, като продуктовите.
        static::saving(fn (self $p) => $p->path = \App\Support\Images::optimize($p->path, 2000));
    }

    public function album(): BelongsTo
    {
        return $this->belongsTo(GalleryAlbum::class, 'gallery_album_id');
    }
}
