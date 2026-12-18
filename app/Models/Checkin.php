<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Checkin extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['person_id', 'device_id', 'ip', 'mac', 'platform', 'user_agent', 'via'];

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }
}
