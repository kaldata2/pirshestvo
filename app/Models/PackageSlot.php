<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PackageSlot extends Model
{
    use HasTranslations;

    protected $guarded = ['id'];

    protected $casts = ['name' => 'array', 'note' => 'array'];

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(PackageSlotOption::class)->orderBy('sort_order');
    }
}
