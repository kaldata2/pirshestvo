<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;

class DeliveryZone extends Model
{
    use HasTranslations;

    protected $guarded = ['id'];

    protected $casts = ['name' => 'array', 'is_active' => 'boolean'];
}
