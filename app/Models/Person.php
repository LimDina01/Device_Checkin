<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Person extends Model
{
    protected $table = 'people';

    protected $fillable = [
        'telegram_id', 'telegram_username', 'telegram_first_name', 'telegram_last_name',
        'real_name', 'department',
    ];

    public function devices(): HasMany
    {
        return $this->hasMany(Device::class)->latest('last_seen_at');
    }

    public function checkins(): HasMany
    {
        return $this->hasMany(Checkin::class);
    }

    /** Name written into Meraki, e.g. "Sok Dara (@dara) - Finance". */
    public function controllerName(): string
    {
        $name = $this->real_name;
        if ($this->telegram_username) {
            $name .= ' (@'.$this->telegram_username.')';
        }
        if ($this->department) {
            $name .= ' - '.$this->department;
        }

        return mb_strcut($name, 0, 255);
    }
}
