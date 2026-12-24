<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

class LocalDemoProductsSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local') || ! in_array(config('database.connections.'.config('database.default').'.host'), ['127.0.0.1', 'localhost'], true)) {
            throw new RuntimeException('Seeder này chỉ dành cho database local.');
        }

        $phones = Category::firstOrCreate(['slug' => 'dien-thoai'], ['name' => 'Điện thoại', 'sort_order' => 1]);
        $accessories = Category::firstOrCreate(['slug' => 'phu-kien'], ['name' => 'Phụ kiện', 'sort_order' => 5]);
        $iphone = Category::firstOrCreate(['slug' => 'iphone-ios'], ['name' => 'iPhone (iOS)', 'parent_id' => $phones->id, 'sort_order' => 1]);
        $headphones = Category::firstOrCreate(['slug' => 'tai-nghe'], ['name' => 'Tai nghe', 'parent_id' => $accessories->id, 'sort_order' => 1]);
        $chargers = Category::firstOrCreate(['slug' => 'sac-khong-day'], ['name' => 'Sạc không dây', 'parent_id' => $accessories->id, 'sort_order' => 2]);
        $mice = Category::firstOrCreate(['slug' => 'chuot'], ['name' => 'Chuột', 'parent_id' => $accessories->id, 'sort_order' => 3]);
        $keyboards = Category::firstOrCreate(['slug' => 'ban-phim'], ['name' => 'Bàn phím', 'parent_id' => $accessories->id, 'sort_order' => 4]);

        // Giá, thông số và hình minh họa dùng cho bài tập.
        $items = [
            ['iPhone 17 Pro Max', 'Apple', $iphone, 'iphone-17-pro-max', 'DEMO-IP17PM-256', 'Cam', '256GB', 34990000, 8],
            ['iPhone 18 Pro Max (mẫu)', 'Apple', $iphone, 'iphone-18-pro-max', 'DEMO-IP18PM-256', 'Xanh', '256GB', 37990000, 6],
            ['Tai nghe chụp tai Bluetooth', 'TechZone', $headphones, 'tai-nghe-chup-tai-bluetooth', 'DEMO-HEADPHONE', 'Đen', 'Bluetooth', 1290000, 20],
            ['Sạc không dây 15W', 'TechZone', $chargers, 'sac-khong-day-15w', 'DEMO-CHARGER-15W', 'Trắng', '15W', 490000, 25],
            ['Chuột không dây công thái học', 'TechZone', $mice, 'chuot-khong-day-ergonomic', 'DEMO-MOUSE', 'Đen', 'Bluetooth', 690000, 20],
            ['Bàn phím cơ không dây', 'TechZone', $keyboards, 'ban-phim-co-khong-day', 'DEMO-KEYBOARD', 'Xám', '75% Bluetooth', 1490000, 15],
        ];

        foreach ($items as [$name, $brand, $category, $image, $sku, $color, $config, $price, $stock]) {
            $product = Product::firstOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'category_id' => $category->id,
                    'brand' => $brand,
                    'name' => $name,
                    'thumbnail' => "images/products/{$image}.jpg",
                    'description' => "{$name} — sản phẩm mẫu phục vụ bài tập.",
                    'specs' => ['Phiên bản' => $config, 'Loại dữ liệu' => 'Minh họa'],
                    'warranty_months' => 12,
                    'status' => 1,
                ]
            );

            $product->variants()->firstOrCreate(
                ['sku' => $sku],
                ['color' => $color, 'config' => $config, 'price' => $price, 'cost_price' => (int) ($price * 0.8), 'on_hand' => $stock, 'reserved' => 0]
            );
        }
    }
}
