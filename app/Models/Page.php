<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    use HasTranslations;

    protected $guarded = ['id'];

    protected $casts = ['title' => 'array', 'body' => 'array', 'in_footer' => 'boolean', 'is_active' => 'boolean'];
}
