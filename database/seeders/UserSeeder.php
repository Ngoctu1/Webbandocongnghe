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
                'phone'           => '0987654320',
                'default_address' => null,
            ],
            [
                'role'            => 'staff',
                'full_name'       => 'Nhân Viên 1',
                'email'           => 'staff@techshop.test',
                'phone'           => '0987868584',
                'default_address' => null,
            ],
            [
                'role'            => 'customer',
                'full_name'       => 'Khách Hàng 1',
                'email'           => 'khach@techshop.test',
                'phone'           => '0987654321',
                'default_address' => [
                    'receiver_name' => 'Khách Hàng 1',
                    'phone'         => '0987654321',
                    'province'      => 'Hà Nội',
                    'ward'          => 'Phường Hoàn Kiếm',
                    'street'        => '1 Tràng Tiền',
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

        self::ensureSecondCustomer();
    }

    public static function ensureSecondCustomer(): User
    {
        return User::firstOrCreate(['email' => 'khach2@techshop.test'], [
            'full_name' => 'Khách Hàng2',
            'phone' => '0987654322',
            'status' => 1,
            'password' => '12345678',
            'default_address' => [
                'receiver_name' => 'Khách Hàng2',
                'phone' => '0987654322',
                'province' => 'Hà Nội',
                'ward' => 'Phường Hoàn Kiếm',
                'street' => '2 Tràng Tiền',
            ],
        ]);
    }
}
