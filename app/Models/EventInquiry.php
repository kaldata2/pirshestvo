<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EventInquiry extends Model
{
    public const STATUSES = ['new', 'offer_sent', 'accepted', 'declined', 'done'];

    protected $guarded = ['id'];

    protected $casts = ['extras' => 'array', 'event_date' => 'date'];
}
