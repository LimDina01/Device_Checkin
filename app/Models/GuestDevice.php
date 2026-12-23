<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GuestDevice extends Model
{
    protected $fillable = ['mac', 'status', 'note'];
}
