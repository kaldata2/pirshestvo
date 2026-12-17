<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;

class NewsletterCampaign extends Model
{
    use HasTranslations;

    protected $guarded = ['id'];

    protected $casts = ['subject' => 'array', 'body' => 'array', 'sent_at' => 'datetime'];
}
