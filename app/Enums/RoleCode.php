<?php

namespace App\Enums;

enum RoleCode: string
{
    case Customer = 'customer';
    case Staff    = 'staff';
    case Manager  = 'manager';

    public function label(): string
    {
        return match ($this) {
            self::Customer => 'Khách hàng',
            self::Staff    => 'Nhân viên',
            self::Manager  => 'Quản lý',
        };
    }

    /** Danh sách mã quyền theo vai trò (thay cho 3 bảng RBAC rời) */
    public function permissions(): array
    {
        return match ($this) {
            self::Customer => [],
            self::Staff    => [
                'dashboard.view',
                'order.view',
                'order.process',
                'order.cancel',
                'product.create',
                'product.update',
                'inventory.receive',
                'payment.view',
                'customer.view',
            ],
            self::Manager  => [
                'dashboard.view',
                'order.view',
                'order.process',
                'order.cancel',
                'product.create',
                'product.update',
                'product.price',
                'product.delete',
                'product.cost_view',
                'category.manage',
                'inventory.receive',
                'inventory.adjust',
                'payment.view',
                'customer.view',
                'customer.lock',
                'report.view',
                'staff.manage',
            ],
        };
    }
}
