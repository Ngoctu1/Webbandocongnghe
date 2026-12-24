<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $cats = Category::pluck('id', 'slug');

        $catalog = [
            [
                'name'     => 'iPhone 16 Pro Max Chính Hãng VN/A',
                'category' => 'iphone-ios',
                'brand'    => 'Apple',
                'warranty' => 12,
                'bg'       => ['#1e293b', '#334155'],
                'desc'     => 'iPhone 16 Pro Max với khung viền Titan cấp 5 siêu bền nhẹ, chip A18 Pro 3nm mạnh mẽ, màn hình Super Retina XDR 6.9 inch ProMotion 120Hz và nút Điều khiển Camera chuyên dụng.',
                'specs'    => [
                    'Màn hình'   => '6.9 inch LTPO Super Retina XDR OLED, 120Hz',
                    'Chip xử lý' => 'Apple A18 Pro (3 nm)',
                    'Camera sau' => '48MP chính + 48MP góc siêu rộng + 12MP tele 5x',
                    'Pin & Sạc'  => '4685 mAh, sạc nhanh USB-C & MagSafe 25W',
                ],
                'variants' => [
                    ['sku' => 'IP16PM-256-TN', 'color' => 'Titan Tự Nhiên', 'config' => '256GB', 'price' => 34990000, 'sale_price' => 32990000, 'cost_price' => 29500000, 'stock' => 10],
                    ['sku' => 'IP16PM-256-SM', 'color' => 'Titan Sa Mạc',   'config' => '256GB', 'price' => 34990000, 'sale_price' => 33290000, 'cost_price' => 29600000, 'stock' => 8],
                    ['sku' => 'IP16PM-512-TN', 'color' => 'Titan Tự Nhiên', 'config' => '512GB', 'price' => 40990000, 'sale_price' => 38990000, 'cost_price' => 35000000, 'stock' => 5],
                ],
            ],
            [
                'name'     => 'iPhone 15 128GB Chính Hãng VN/A',
                'category' => 'iphone-ios',
                'brand'    => 'Apple',
                'warranty' => 12,
                'bg'       => ['#0f172a', '#1d4ed8'],
                'desc'     => 'Thiết kế Dynamic Island hiện đại, mặt lưng kính pha màu nhám sang trọng, camera chính 48MP sắc nét và cổng sạc USB-C tiện lợi.',
                'specs'    => [
                    'Màn hình'   => '6.1 inch Super Retina XDR OLED',
                    'Chip xử lý' => 'Apple A16 Bionic',
                    'Camera sau' => '48MP + 12MP',
                    'Kết nối'    => '5G, USB Type-C, Wi-Fi 6',
                ],
                'variants' => [
                    ['sku' => 'IP15-128-BLK', 'color' => 'Đen',  'config' => '128GB', 'price' => 22990000, 'sale_price' => 19490000, 'cost_price' => 17200000, 'stock' => 12],
                    ['sku' => 'IP15-128-BLU', 'color' => 'Xanh', 'config' => '128GB', 'price' => 22990000, 'sale_price' => 19690000, 'cost_price' => 17200000, 'stock' => 9],
                ],
            ],
            [
                'name'     => 'Samsung Galaxy S24 Ultra 5G',
                'category' => 'dien-thoai-android',
                'brand'    => 'Samsung',
                'warranty' => 12,
                'bg'       => ['#1e1b4b', '#4338ca'],
                'desc'     => 'Quyền năng Galaxy AI tích hợp sâu, khung viền Titan cứng cáp, bút S-Pen quyền năng cùng hệ thống camera 200MP zoom quang học ấn tượng.',
                'specs'    => [
                    'Màn hình'   => '6.8 inch Dynamic AMOLED 2X, QHD+, 120Hz',
                    'Chip xử lý' => 'Snapdragon 8 Gen 3 for Galaxy',
                    'RAM / ROM'  => '12GB / 256GB - 512GB',
                    'Pin'        => '5000 mAh, sạc nhanh 45W',
                ],
                'variants' => [
                    ['sku' => 'S24U-256-GRY', 'color' => 'Xám Titan', 'config' => '12GB / 256GB', 'price' => 33990000, 'sale_price' => 27990000, 'cost_price' => 24500000, 'stock' => 8],
                    ['sku' => 'S24U-512-BLK', 'color' => 'Đen Titan', 'config' => '12GB / 512GB', 'price' => 37490000, 'sale_price' => 31490000, 'cost_price' => 27800000, 'stock' => 5],
                ],
            ],
            [
                'name'     => 'Xiaomi 14T Pro 5G',
                'category' => 'dien-thoai-android',
                'brand'    => 'Xiaomi',
                'warranty' => 18,
                'bg'       => ['#111827', '#0369a1'],
                'desc'     => 'Ống kính quang học Leica Summilux, màn hình 144Hz AI siêu mượt, hiệu năng đỉnh cao Dimensity 9300+ và sạc siêu nhanh HyperCharge 120W.',
                'specs'    => [
                    'Màn hình'   => '6.67 inch AMOLED 1.5K, 144Hz',
                    'Chip xử lý' => 'MediaTek Dimensity 9300+',
                    'Camera'     => 'Hệ thống 3 camera Leica 50MP',
                    'Sạc'        => '5000 mAh, HyperCharge 120W',
                ],
                'variants' => [
                    ['sku' => 'XM14TP-512-TIT', 'color' => 'Xám Titan', 'config' => '12GB / 512GB', 'price' => 16990000, 'sale_price' => 15490000, 'cost_price' => 13500000, 'stock' => 12],
                ],
            ],
            [
                'name'     => 'MacBook Air M3 13.6 inch 2024',
                'category' => 'macbook',
                'brand'    => 'Apple',
                'warranty' => 12,
                'bg'       => ['#0f172a', '#3b82f6'],
                'desc'     => 'Siêu mỏng nhẹ chỉ 1.24kg, thời lượng pin lên đến 18 giờ, chip Apple M3 xử lý mượt mà đồ họa, lập trình và hỗ trợ xuất tối đa 2 màn hình rời.',
                'specs'    => [
                    'CPU / GPU'    => 'Apple M3 (8 nhân CPU, 8/10 nhân GPU)',
                    'Màn hình'     => '13.6 inch Liquid Retina (2560 x 1664), 500 nits',
                    'Trọng lượng'  => '1.24 kg',
                    'Cổng kết nối' => 'MagSafe 3, 2x Thunderbolt / USB 4, Jack 3.5mm',
                ],
                'variants' => [
                    ['sku' => 'MBA-M3-16-256-MN', 'color' => 'Midnight',  'config' => '16GB / 256GB', 'price' => 27990000, 'sale_price' => 25990000, 'cost_price' => 23200000, 'stock' => 7],
                    ['sku' => 'MBA-M3-16-512-SL', 'color' => 'Starlight', 'config' => '16GB / 512GB', 'price' => 32990000, 'sale_price' => 30490000, 'cost_price' => 27500000, 'stock' => 5],
                ],
            ],
            [
                'name'     => 'ASUS ROG Strix G16 Gaming',
                'category' => 'laptop-gaming',
                'brand'    => 'ASUS',
                'warranty' => 24,
                'bg'       => ['#18181b', '#991b1b'],
                'desc'     => 'Chiến thần eSports trang bị Intel Core i7 HX thế hệ mới và GPU RTX 4060 8GB MUX Switch, hệ thống tản nhiệt 3 quạt Tri-Fan mát mẻ.',
                'specs'    => [
                    'CPU'         => 'Intel Core i7-13650HX (14 nhân, 20 luồng)',
                    'Card đồ họa' => 'NVIDIA GeForce RTX 4060 8GB GDDR6',
                    'Màn hình'    => '16 inch FHD+ 165Hz, 100% sRGB',
                    'RAM & SSD'   => '16GB DDR5 4800MHz, 512GB PCIe 4.0',
                ],
                'variants' => [
                    ['sku' => 'ROG-G16-4060', 'color' => 'Eclipse Gray', 'config' => 'i7 / 16GB / 512GB / RTX 4060', 'price' => 35990000, 'sale_price' => 32490000, 'cost_price' => 29000000, 'stock' => 6],
                ],
            ],
            [
                'name'     => 'Dell Inspiron 14 5440 Core 7',
                'category' => 'laptop-van-phong',
                'brand'    => 'Dell',
                'warranty' => 12,
                'bg'       => ['#1e293b', '#0284c7'],
                'desc'     => 'Laptop doanh nhân mỏng gọn bền bỉ, vỏ kim loại Ice Blue thanh lịch, màn hình tỷ lệ 16:10 tối ưu không gian làm việc.',
                'specs'    => [
                    'CPU'          => 'Intel Core 7 150U (tối đa 5.4GHz)',
                    'RAM / SSD'    => '16GB DDR5 / 1TB NVMe SSD',
                    'Màn hình'     => '14 inch FHD+ (1920 x 1200) Anti-Glare',
                    'Hệ điều hành' => 'Windows 11 Home + Office Home & Student',
                ],
                'variants' => [
                    ['sku' => 'DELL-5440-16-1TB', 'color' => 'Ice Blue', 'config' => 'Core 7 / 16GB / 1TB', 'price' => 23990000, 'sale_price' => 21990000, 'cost_price' => 19300000, 'stock' => 6],
                ],
            ],
            [
                'name'     => 'iPad Air 6 M2 11 inch Wi-Fi',
                'category' => 'may-tinh-bang',
                'brand'    => 'Apple',
                'warranty' => 12,
                'bg'       => ['#0c4a6e', '#0284c7'],
                'desc'     => 'Hiệu năng chip M2 đột phá, hỗ trợ Apple Pencil Pro cho thiết kế, ghi chú học tập và giải trí đa nhiệm.',
                'specs'    => [
                    'Chip'         => 'Apple M2 8 nhân',
                    'Màn hình'     => '11 inch Liquid Retina IPS',
                    'Camera trước' => '12MP Ultra Wide cạnh ngang',
                    'Cổng sạc'     => 'USB-C 10Gbps',
                ],
                'variants' => [
                    ['sku' => 'IPADAIR6-128-BLU', 'color' => 'Xanh Dương',     'config' => '128GB Wi-Fi', 'price' => 16990000, 'sale_price' => 15490000, 'cost_price' => 13800000, 'stock' => 9],
                    ['sku' => 'IPADAIR6-256-GRY', 'color' => 'Xám Không Gian', 'config' => '256GB Wi-Fi', 'price' => 19990000, 'sale_price' => 18290000, 'cost_price' => 16200000, 'stock' => 6],
                ],
            ],
            [
                'name'     => 'Apple Watch Series 10 GPS 42mm Viền Nhôm',
                'category' => 'dong-ho-thong-minh',
                'brand'    => 'Apple',
                'warranty' => 12,
                'bg'       => ['#111827', '#374151'],
                'desc'     => 'Thiết kế mỏng nhất từng có cùng màn hình OLED góc rộng lớn hơn, sạc nhanh 80% trong 30 phút và theo dõi sức khỏe toàn diện.',
                'specs'    => [
                    'Kích thước mặt' => '42mm, Màn hình Retina LTPO3 Always-On',
                    'Chống nước'     => '50m, cảm biến độ sâu & nhiệt độ nước',
                    'Chip'           => 'Apple S10 SiP',
                    'Pin'            => 'Lên đến 18 giờ',
                ],
                'variants' => [
                    ['sku' => 'AWS10-42-BLK', 'color' => 'Đen Bóng',  'config' => '42mm GPS', 'price' => 10990000, 'sale_price' => 9990000, 'cost_price' => 8600000, 'stock' => 10],
                    ['sku' => 'AWS10-42-ROS', 'color' => 'Vàng Hồng', 'config' => '42mm GPS', 'price' => 10990000, 'sale_price' => 9990000, 'cost_price' => 8600000, 'stock' => 8],
                ],
            ],
            [
                'name'     => 'Tai nghe Apple AirPods Pro 2 USB-C',
                'category' => 'tai-nghe',
                'brand'    => 'Apple',
                'warranty' => 12,
                'bg'       => ['#1e293b', '#0f766e'],
                'desc'     => 'Chống ồn chủ động ANC gấp 2 lần, chế độ Xuyên âm thích ứng, âm thanh không gian cá nhân hóa và hộp sạc MagSafe USB-C kháng bụi IP54.',
                'specs'    => [
                    'Chip âm thanh'  => 'Apple H2',
                    'Thời lượng pin' => '6 giờ nghe (30 giờ kèm hộp sạc)',
                    'Kết nối'        => 'Bluetooth 5.3, sạc MagSafe / USB-C',
                ],
                'variants' => [
                    ['sku' => 'APP2-USBC', 'color' => 'Trắng', 'config' => 'Bản MagSafe USB-C', 'price' => 6190000, 'sale_price' => 5490000, 'cost_price' => 4700000, 'stock' => 20],
                ],
            ],
            [
                'name'     => 'Tai nghe Chụp Tai Sony WH-1000XM5',
                'category' => 'tai-nghe',
                'brand'    => 'Sony',
                'warranty' => 12,
                'bg'       => ['#171717', '#404040'],
                'desc'     => 'Đỉnh cao chống ồn với 8 micro và bộ xử lý kép V1 + QN1, chuẩn Hi-Res Audio LDAC, đeo êm nhẹ suốt 30 giờ.',
                'specs'    => [
                    'Màng loa'       => '30mm sợi carbon độ nhạy cao',
                    'Thời lượng pin' => '30 giờ (bật ANC)',
                    'Trọng lượng'    => '250g',
                ],
                'variants' => [
                    ['sku' => 'SONY-XM5-BLK', 'color' => 'Đen', 'config' => 'Chống ồn ANC', 'price' => 7990000, 'sale_price' => 6790000, 'cost_price' => 5700000, 'stock' => 12],
                    ['sku' => 'SONY-XM5-SLV', 'color' => 'Bạc', 'config' => 'Chống ồn ANC', 'price' => 7990000, 'sale_price' => 6790000, 'cost_price' => 5700000, 'stock' => 10],
                ],
            ],
            [
                'name'     => 'Củ Sạc Nhanh Anker Nano II GaN 65W A2663',
                'category' => 'sac-cap',
                'brand'    => 'Anker',
                'warranty' => 18,
                'bg'       => ['#0f172a', '#0284c7'],
                'desc'     => 'Công nghệ GaN II thu gọn kích thước 58%, sạc nhanh tối đa 65W dùng chung cho cả MacBook, iPad, iPhone và Samsung.',
                'specs'    => [
                    'Công suất tối đa' => '65W USB-C Power Delivery PPS',
                    'Công nghệ'        => 'Anker GaN II & ActiveShield',
                ],
                'variants' => [
                    ['sku' => 'ANKER-65W-BLK', 'color' => 'Đen', 'config' => '65W USB-C', 'price' => 890000, 'sale_price' => 650000, 'cost_price' => 450000, 'stock' => 30],
                ],
            ],
            [
                'name'     => 'Chuột Không Dây Logitech MX Master 3S',
                'category' => 'op-lung-chuot-phim',
                'brand'    => 'Logitech',
                'warranty' => 12,
                'bg'       => ['#18181b', '#27272a'],
                'desc'     => 'Chuột công thái học cao cấp cho lập trình viên và designer: click êm giảm 90% tiếng ồn, cuộn điện từ MagSpeed 1000 dòng/giây, cảm biến 8000 DPI.',
                'specs'    => [
                    'Cảm biến' => 'Darkfield 8000 DPI (chạy trên mặt kính)',
                    'Kết nối'  => 'Logi Bolt USB Receiver & Bluetooth',
                    'Pin'      => 'Lên đến 70 ngày, sạc USB-C',
                ],
                'variants' => [
                    ['sku' => 'LOGI-MX3S-GRP', 'color' => 'Graphite (Đen Xám)',   'config' => 'Silent Click', 'price' => 2690000, 'sale_price' => 2290000, 'cost_price' => 1850000, 'stock' => 18],
                    ['sku' => 'LOGI-MX3S-PAL', 'color' => 'Pale Gray (Trắng Xám)', 'config' => 'Silent Click', 'price' => 2690000, 'sale_price' => 2290000, 'cost_price' => 1850000, 'stock' => 12],
                ],
            ],
        ];

        foreach ($catalog as $item) {
            $slug = Str::slug($item['name']);
            $jpgPath = "images/products/{$slug}.jpg";
            if (file_exists(public_path($jpgPath))) {
                $thumbPath = $jpgPath;
            } else {
                [$c1, $c2] = $item['bg'];
                $title = htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8');
                $brandLabel = mb_strtoupper($item['brand']);
                $svg = "<svg xmlns='http://www.w3.org/2000/svg' width='640' height='480' viewBox='0 0 640 480'>"
                    ."<defs><linearGradient id='bg' x1='0%' y1='0%' x2='100%' y2='100%'><stop offset='0%' stop-color='{$c1}'/><stop offset='100%' stop-color='{$c2}'/></linearGradient></defs>"
                    ."<rect width='640' height='480' rx='24' fill='url(#bg)'/>"
                    ."<text x='320' y='190' text-anchor='middle' fill='#93c5fd' font-family='Segoe UI,Arial,sans-serif' font-size='18' font-weight='700' letter-spacing='3'>{$brandLabel}</text>"
                    ."<text x='320' y='245' text-anchor='middle' fill='#ffffff' font-family='Segoe UI,Arial,sans-serif' font-size='23' font-weight='700'>{$title}</text>"
                    ."</svg>";
                $svgDir = public_path('images/products');
                if (! is_dir($svgDir)) {
                    mkdir($svgDir, 0777, true);
                }
                file_put_contents("{$svgDir}/{$slug}.svg", $svg);
                $thumbPath = "images/products/{$slug}.svg";
            }

            $product = Product::updateOrCreate(
                ['slug' => $slug],
                [
                    'category_id'     => $cats[$item['category']],
                    'brand'           => $item['brand'],
                    'name'            => $item['name'],
                    'thumbnail'       => $thumbPath,
                    'description'     => $item['desc'],
                    'specs'           => $item['specs'],
                    'warranty_months' => $item['warranty'],
                    'status'          => 1,
                ]
            );

            foreach ($item['variants'] as $vData) {
                $existing = $product->variants()->where('sku', $vData['sku'])->first();
                if ($existing) {
                    $existing->update([
                        'color'      => $vData['color'],
                        'config'     => $vData['config'],
                        'price'      => $vData['price'],
                        'sale_price' => $vData['sale_price'],
                        'cost_price' => $vData['cost_price'],
                    ]);
                } else {
                    $product->variants()->create([
                        'sku'        => $vData['sku'],
                        'color'      => $vData['color'],
                        'config'     => $vData['config'],
                        'price'      => $vData['price'],
                        'sale_price' => $vData['sale_price'],
                        'cost_price' => $vData['cost_price'],
                        'on_hand'    => $vData['stock'],
                        'reserved'   => 0,
                    ]);
                }
            }
        }
    }
}
