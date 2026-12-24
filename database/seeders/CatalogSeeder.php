<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $tree = [
            'Điện thoại'         => ['iPhone (iOS)', 'Điện thoại Android'],
            'Laptop'             => ['MacBook', 'Laptop Văn Phòng', 'Laptop Gaming'],
            'Máy tính bảng'      => [],
            'Đồng hồ thông minh' => [],
            'Phụ kiện'           => ['Tai nghe', 'Sạc - Cáp', 'Ốp lưng & Chuột phím'],
        ];

        $order = 1;
        foreach ($tree as $parentName => $children) {
            $parent = Category::updateOrCreate(
                ['slug' => Str::slug($parentName)],
                ['name' => $parentName, 'parent_id' => null, 'sort_order' => $order++]
            );

            $childOrder = 1;
            foreach ($children as $childName) {
                Category::updateOrCreate(
                    ['slug' => Str::slug($childName)],
                    ['name' => $childName, 'parent_id' => $parent->id, 'sort_order' => $childOrder++]
                );
            }
        }
    }
}
