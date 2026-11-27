<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminPpayprosPayout extends Model
{
    protected $fillable = [
        'request_token',
        'merchant_order_id',
        'transfer_id',
        'country_code',
        'operator_code',
        'operator_name',
        'recipient_name',
        'recipient_number_masked',
        'note',
        'entry_type',
        'amount_fcfa',
        'amount_minor',
        'received_amount_minor',
        'fee_amount_minor',
        'total_amount_minor',
        'provider_state',
        'status',
        'provider_error',
        'provider_voucher',
        'initiated_by',
    ];

    protected $casts = [
        'amount_fcfa' => 'integer',
        'amount_minor' => 'integer',
        'received_amount_minor' => 'integer',
        'fee_amount_minor' => 'integer',
        'total_amount_minor' => 'integer',
        'provider_state' => 'integer',
    ];

    public function initiator()
    {
        return $this->belongsTo(Admin::class, 'initiated_by');
    }
}
