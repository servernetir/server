<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BrowserPushSubscription extends Model
{
    protected $fillable = [
        'customer_id', 'device_hash', 'endpoint_hash', 'subscription',
        'session_version', 'locale', 'consented_at', 'expires_at',
    ];

    protected $hidden = ['device_hash', 'endpoint_hash', 'subscription', 'session_version'];

    protected function casts(): array
    {
        return [
            'subscription' => 'encrypted:array',
            'session_version' => 'integer',
            'consented_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }
}
