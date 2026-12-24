<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Unpaid   = 'unpaid';
    case Paid     = 'paid';
    case Failed   = 'failed';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Unpaid   => 'Chưa thanh toán',
            self::Paid     => 'Đã thanh toán',
            self::Failed   => 'Thanh toán lỗi',
            self::Refunded => 'Đã hoàn tiền',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::Unpaid   => 'secondary',
            self::Paid     => 'success',
            self::Failed   => 'danger',
            self::Refunded => 'warning text-dark',
        };
    }
}
