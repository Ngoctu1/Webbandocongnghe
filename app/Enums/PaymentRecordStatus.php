<?php

namespace App\Enums;

enum PaymentRecordStatus: string
{
    case Pending = 'pending';
    case Success = 'success';
    case Failed  = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Đang chờ',
            self::Success => 'Thành công',
            self::Failed  => 'Thất bại',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::Pending => 'warning text-dark',
            self::Success => 'success',
            self::Failed  => 'danger',
        };
    }
}
