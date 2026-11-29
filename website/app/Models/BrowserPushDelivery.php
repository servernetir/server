<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BrowserPushDelivery extends Model
{
    protected $fillable = [
        'subscription_id', 'event', 'event_id', 'status', 'attempts',
        'next_attempt_at', 'claimed_at', 'accepted_at', 'result',
    ];

    protected function casts(): array
    {
        return [
            'attempts' => 'integer',
            'next_attempt_at' => 'datetime',
            'claimed_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }
}
