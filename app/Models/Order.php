<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'user_id',
        'status',
        'payment_method',
        'payment_status',
        'subtotal',
        'shipping_fee',
        'total',
        'shipping_address',
        'carrier',
        'tracking_no',
        'status_history',
        'note',
        'expires_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'status'           => OrderStatus::class,
            'payment_method'   => PaymentMethod::class,
            'payment_status'   => PaymentStatus::class,
            'subtotal'         => 'integer',
            'shipping_fee'     => 'integer',
            'total'            => 'integer',
            'shipping_address' => 'array',
            'status_history'   => 'array',
            'expires_at'       => 'datetime',
            'cancelled_at'     => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeRecognizedRevenue($query)
    {
        return $query->where('payment_status', PaymentStatus::Paid->value)
            ->whereNotIn('status', [OrderStatus::Cancelled->value, OrderStatus::Returned->value]);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class)->latest('id');
    }

    public function latestPayment()
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    public function canPayWithMomo(): bool
    {
        return $this->payment_method === PaymentMethod::Momo
            && $this->status === OrderStatus::AwaitingPayment
            && $this->payment_status !== PaymentStatus::Paid
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    public function formattedShippingAddress(): string
    {
        $addr = $this->shipping_address ?? [];

        return implode(', ', array_filter([
            $addr['street'] ?? null,
            $addr['ward'] ?? null,
            $addr['province'] ?? null,
        ]));
    }

    public function appendStatusHistory(?string $from, string $to, ?string $byName, ?string $note = null): array
    {
        $history = $this->status_history ?? [];
        $history[] = [
            'from' => $from,
            'to'   => $to,
            'by'   => $byName ?: 'Hệ thống',
            'note' => $note,
            'at'   => now()->format('d/m/Y H:i:s'),
        ];

        return $history;
    }
}
