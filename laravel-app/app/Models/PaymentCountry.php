<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentCountry extends Model
{
    protected $primaryKey = 'country_code';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'country_code',
        'name',
        'phone_code',
        'currency',
        'is_active',
        'withdrawal_operators',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'withdrawal_operators' => 'array',
    ];
}
