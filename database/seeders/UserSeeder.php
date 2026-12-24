<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            [
                'role'            => 'manager',
                'full_name'       => 'Quản Lý Cửa Hàng',
                'email'           => 'manager@techshop.test',
                'phone'           => '0900000001',
                'default_address' => null,
            ],
            [
                'role'            => 'staff',
                'full_name'       => 'Nhân Viên Bán Hàng',
                'email'           => 'staff@techshop.test',
                'phone'           => '0900000002',
                'default_address' => null,
            ],
            [
                'role'            => 'customer',
                'full_name'       => 'Nguyễn Văn Khách',
                'email'           => 'khach@techshop.test',
                'phone'           => '0900000003',
                'default_address' => [
                    'receiver_name' => 'Nguyễn Văn Khách',
                    'phone'         => '0900000003',
                    'province'      => 'TP. Hồ Chí Minh',
                    'ward'          => 'Phường Bến Nghé',
                    'street'        => '45 Lê Thánh Tôn',
                ],
            ],
        ];

        foreach ($accounts as $acc) {
            $user = User::where('email', $acc['email'])->first() ?? new User();
            $user->fill([
                'full_name'       => $acc['full_name'],
                'email'           => $acc['email'],
                'phone'           => $acc['phone'],
                'password'        => '12345678',
                'default_address' => $acc['default_address'],
                'status'          => 1,
            ]);
            $user->role = $acc['role'];
            $user->save();
        }
    }
}
