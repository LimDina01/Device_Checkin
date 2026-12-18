<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Device extends Model
{
    protected $fillable = [
        'person_id', 'mac', 'last_ip', 'platform', 'label', 'user_agent', 'lookup_source',
        'network_id', 'ssid', 'ap_name', 'manufacturer', 'os',
        'named_in_controller_at', 'naming_note', 'first_seen_at', 'last_seen_at',
    ];

    protected function casts(): array
    {
        return [
            'named_in_controller_at' => 'datetime',
            'first_seen_at' => 'datetime',
            'last_seen_at' => 'datetime',
        ];
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    public function checkins(): HasMany
    {
        return $this->hasMany(Checkin::class);
    }
}
