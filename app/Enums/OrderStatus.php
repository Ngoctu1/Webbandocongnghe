<?php

namespace App\Enums;

enum OrderStatus: string
{
    case AwaitingPayment = 'awaiting_payment';
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Shipping = 'shipping';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Returned = 'returned';

    public function label(): string
    {
        return match ($this) {
            self::AwaitingPayment => 'Chờ thanh toán',
            self::Pending => 'Chờ xác nhận',
            self::Confirmed => 'Đã xác nhận',
            self::Shipping => 'Đang giao',
            self::Completed => 'Hoàn tất',
            self::Cancelled => 'Đã hủy',
            self::Returned => 'Hoàn trả',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::AwaitingPayment => 'warning text-dark',
            self::Pending, self::Shipping => 'info text-dark',
            self::Confirmed => 'primary',
            self::Completed => 'success',
            self::Cancelled => 'danger',
            self::Returned => 'secondary',
        };
    }

    /** @return self[] */
    public function next(): array
    {
        return match ($this) {
            self::AwaitingPayment => [self::Pending, self::Cancelled],
            self::Pending => [self::Confirmed, self::Cancelled],
            self::Confirmed => [self::Shipping, self::Cancelled],
            self::Shipping => [self::Completed, self::Returned],
            default => [],
        };
    }

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->next(), true);
    }

    public function customerCancellable(): bool
    {
        return in_array($this, [self::AwaitingPayment, self::Pending, self::Confirmed], true);
    }
}
