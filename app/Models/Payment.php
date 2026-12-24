<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\PaymentRecordStatus;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = [
        'order_id',
        'method',
        'amount',
        'status',
        'gateway_order_id',
        'request_id',
        'transaction_id',
        'result_code',
        'message',
        'pay_url',
        'raw_response',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'method'       => PaymentMethod::class,
            'amount'       => 'integer',
            'status'       => PaymentRecordStatus::class,
            'result_code'  => 'integer',
            'raw_response' => 'array',
            'paid_at'      => 'datetime',
        ];
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
