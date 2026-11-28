<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Bonus extends Model
{
    use HasFactory;

    protected $casts = [
        'expiry_duration_minutes' => 'integer',
        'expires_at' => 'immutable_datetime',
    ];
}
