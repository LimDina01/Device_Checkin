<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GuestSession extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'mac', 'network_id', 'ssid', 'ip', 'ap_name', 'manufacturer', 'os', 'description',
        'started_at', 'last_seen_at', 'ended_at',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }
}
