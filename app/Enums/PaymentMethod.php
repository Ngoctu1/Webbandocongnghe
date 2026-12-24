<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cod  = 'cod';
    case Momo = 'momo';

    public function label(): string
    {
        return match ($this) {
            self::Cod  => 'Thanh toán khi nhận hàng (COD)',
            self::Momo => 'Ví điện tử MoMo',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Cod  => 'COD',
            self::Momo => 'MoMo',
        };
    }
}
