<?php

namespace Database\Seeders;

use App\Models\Order;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Dữ liệu nền cần chạy trước sản phẩm và đơn hàng.
        $seeders = [
            UserSeeder::class,
            CatalogSeeder::class,
            ProductSeeder::class,
        ];

        // Dữ liệu mẫu chỉ chạy trên cơ sở dữ liệu local.
        $connection = config('database.default');
        $isLocalDatabase = in_array(
            config('database.connections.'.$connection.'.host'),
            ['127.0.0.1', 'localhost'],
            true
        );

        if (app()->environment('local') && $isLocalDatabase) {
            array_push(
                $seeders,
                LocalDemoProductsSeeder::class
            );
        }

        $this->call($seeders);

        if (app()->environment('local') && $isLocalDatabase) {
            Order::factory()->count(100)->create();
        }
    }
}
