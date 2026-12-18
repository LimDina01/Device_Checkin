<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One row of Meraki's client list, copied locally by meraki:sync-clients. */
class MerakiClient extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'network_id', 'client_id', 'mac', 'ip', 'ssid', 'ap_name',
        'manufacturer', 'os', 'description', 'last_seen_at', 'synced_at',
    ];

    protected function casts(): array
    {
        return [
            'last_seen_at' => 'datetime',
            'synced_at' => 'datetime',
        ];
    }
}
