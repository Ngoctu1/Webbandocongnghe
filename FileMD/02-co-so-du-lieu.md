# Cơ sở dữ liệu tinh gọn (8 bảng)

MySQL 8 / MariaDB 10.4+ (XAMPP), InnoDB, `utf8mb4_unicode_ci`. Tên CSDL: `webbandocongnghe`.

Để CSDL gọn nhẹ, dễ bảo trì và trực quan trên phpMyAdmin, toàn bộ hệ thống được tinh gọn xuống **đúng 8 bảng nghiệp vụ** (không sinh các bảng `sessions`, `cache`, `jobs` nhờ cấu hình `SESSION_DRIVER=file`, `CACHE_STORE=file`, `QUEUE_CONNECTION=sync`).

## 1. Cách gộp từ thiết kế cũ sang 8 bảng

| Thiết kế cũ (22 bảng) | Thiết kế tinh gọn (8 bảng) | Cách tinh gọn |
| --- | --- | --- |
| `users`, `roles`, `permissions`, `role_permissions`, `addresses` | **`1. users`** | Lưu trực tiếp cột `role` (`customer`, `staff`, `manager`) và `default_address` (JSON) trên `users`; danh sách mã quyền khai báo trong Enum `RoleCode` |
| `categories` | **`2. categories`** | Giữ nguyên danh mục đa cấp (`parent_id`) |
| `products`, `brands`, `product_images` | **`3. products`** | Gộp `brand` (`VARCHAR(100)`) và `thumbnail` trực tiếp vào `products` |
| `product_variants`, `inventory`, `stock_movements`, `product_serials` | **`4. product_variants`** | Vì giả định 1 cửa hàng – 1 kho, gộp tồn kho `on_hand` và `reserved` trực tiếp vào `product_variants` |
| `carts`, `cart_items` | **`5. cart_items`** | Mỗi khách chỉ có 1 giỏ → nối thẳng `user_id` vào `cart_items`, ràng buộc duy nhất `(user_id, variant_id)` |
| `orders`, `order_status_logs`, `shipments` | **`6. orders`** | Gộp `carrier`, `tracking_no` và `status_history` (JSON) trực tiếp vào `orders` |
| `order_items` | **`7. order_items`** | Giữ nguyên chi tiết từng dòng sản phẩm của đơn |
| `payments` | **`8. payments`** | Giữ nguyên để lưu nhiều lần thanh toán / thanh toán lại qua MoMo Test và đối soát |

## 2. Thứ tự 8 file Migration

| # | File migration | Bảng |
| --- | --- | --- |
| 1 | `0001_01_01_000001_create_users_table.php` | `users` |
| 2 | `0001_01_01_000002_create_categories_table.php` | `categories` |
| 3 | `0001_01_01_000003_create_products_table.php` | `products` |
| 4 | `0001_01_01_000004_create_product_variants_table.php` | `product_variants` |
| 5 | `0001_01_01_000005_create_cart_items_table.php` | `cart_items` |
| 6 | `0001_01_01_000006_create_orders_table.php` | `orders` |
| 7 | `0001_01_01_000007_create_order_items_table.php` | `order_items` |
| 8 | `0001_01_01_000008_create_payments_table.php` | `payments` |

## 3. Chi tiết từng bảng

Mọi bảng đều có `id BIGINT UNSIGNED AUTO_INCREMENT`, `created_at`, `updated_at`.

### 3.1. `users` (Người dùng & Phân quyền)

| Cột | Kiểu | Ràng buộc & Ý nghĩa |
| --- | --- | --- |
| `role` | VARCHAR(20) | Mặc định `customer`; giá trị: `customer`, `staff`, `manager` (có index) |
| `full_name` | VARCHAR(150) | Họ và tên |
| `email` | VARCHAR(191) | UNIQUE, dùng để đăng nhập |
| `phone` | VARCHAR(20) | UNIQUE, số điện thoại 10 số |
| `password` | VARCHAR(255) | Mật khẩu băm bcrypt |
| `default_address` | JSON | Nullable: `{receiver_name, phone, province, ward, street}` |
| `status` | TINYINT | 1: hoạt động, 0: khóa |
| `remember_token` | VARCHAR(100) | Nullable |

### 3.2. `categories` (Danh mục đa cấp)

| Cột | Kiểu | Ràng buộc & Ý nghĩa |
| --- | --- | --- |
| `parent_id` | BIGINT UNSIGNED | FK → `categories.id` (`nullOnDelete`), nullable |
| `name` | VARCHAR(150) | Tên danh mục |
| `slug` | VARCHAR(180) | UNIQUE |
| `sort_order` | INT | Thứ tự hiển thị, mặc định 0 |

### 3.3. `products` (Sản phẩm chung)

| Cột | Kiểu | Ràng buộc & Ý nghĩa |
| --- | --- | --- |
| `category_id` | BIGINT UNSIGNED | FK → `categories.id` (`restrictOnDelete`) |
| `brand` | VARCHAR(100) | Thương hiệu (Apple, Samsung, ASUS…), có index |
| `name` | VARCHAR(200) | Tên sản phẩm |
| `slug` | VARCHAR(191) | UNIQUE |
| `thumbnail` | VARCHAR(255) | Nullable, đường dẫn ảnh trong `storage/app/public/products` |
| `description` | TEXT | Nullable |
| `specs` | JSON | Nullable, thông số kỹ thuật `{"Chip": "Apple M3", ...}` |
| `warranty_months` | SMALLINT UNSIGNED | Mặc định 12 |
| `status` | TINYINT | 1: đang bán, 0: đang ẩn |

### 3.4. `product_variants` (Phiên bản & Tồn kho)

| Cột | Kiểu | Ràng buộc & Ý nghĩa |
| --- | --- | --- |
| `product_id` | BIGINT UNSIGNED | FK → `products.id` (`cascadeOnDelete`) |
| `sku` | VARCHAR(60) | UNIQUE |
| `color` | VARCHAR(50) | Nullable |
| `config` | VARCHAR(100) | Nullable, ví dụ `16GB / 256GB` |
| `price` | DECIMAL(15,0) | Giá niêm yết |
| `sale_price` | DECIMAL(15,0) | Nullable, giá khuyến mãi |
| `cost_price` | DECIMAL(15,0) | Nullable, giá vốn (ẩn với khách và nhân viên) |
| `on_hand` | INT UNSIGNED | Tồn kho thực tế, mặc định 0 |
| `reserved` | INT UNSIGNED | Đang giữ cho các đơn chưa xuất kho, mặc định 0 |

Có thể bán = `on_hand - reserved`.

### 3.5. `cart_items` (Giỏ hàng)

| Cột | Kiểu | Ràng buộc & Ý nghĩa |
| --- | --- | --- |
| `user_id` | BIGINT UNSIGNED | FK → `users.id` (`cascadeOnDelete`) |
| `variant_id` | BIGINT UNSIGNED | FK → `product_variants.id` (`cascadeOnDelete`) |
| `quantity` | INT UNSIGNED | Số lượng (1–10) |

UNIQUE `(user_id, variant_id)`.

### 3.6. `orders` (Đơn hàng)

| Cột | Kiểu | Ràng buộc & Ý nghĩa |
| --- | --- | --- |
| `code` | VARCHAR(30) | UNIQUE, ví dụ `DH261224000001` |
| `user_id` | BIGINT UNSIGNED | FK → `users.id` (`restrictOnDelete`) |
| `status` | VARCHAR(20) | `awaiting_payment`, `pending`, `confirmed`, `packing`, `shipping`, `delivered`, `completed`, `cancelled`, `returned` |
| `payment_method` | VARCHAR(20) | `cod` hoặc `momo` |
| `payment_status` | VARCHAR(20) | `unpaid`, `paid`, `failed`, `refunded` |
| `subtotal` | DECIMAL(15,0) | Tiền hàng |
| `shipping_fee` | DECIMAL(15,0) | Phí giao hàng |
| `total` | DECIMAL(15,0) | `subtotal + shipping_fee` |
| `shipping_address` | JSON | Ảnh chụp địa chỉ nhận lúc đặt |
| `carrier` | VARCHAR(50) | Nullable, đơn vị vận chuyển |
| `tracking_no` | VARCHAR(100) | Nullable, mã vận đơn |
| `status_history` | JSON | Nullable, lịch sử chuyển trạng thái `[{from, to, by, note, at}]` |
| `note` | TEXT | Nullable |
| `expires_at` | DATETIME | Nullable, hạn thanh toán 15 phút cho đơn MoMo |
| `cancelled_at` | DATETIME | Nullable |

### 3.7. `order_items` (Chi tiết đơn hàng)

| Cột | Kiểu | Ràng buộc & Ý nghĩa |
| --- | --- | --- |
| `order_id` | BIGINT UNSIGNED | FK → `orders.id` (`cascadeOnDelete`) |
| `variant_id` | BIGINT UNSIGNED | FK → `product_variants.id` (`restrictOnDelete`) |
| `product_name` | VARCHAR(200) | Tên sản phẩm lúc mua |
| `variant_name` | VARCHAR(150) | Màu / cấu hình lúc mua |
| `sku` | VARCHAR(60) | Mã SKU lúc mua |
| `unit_price` | DECIMAL(15,0) | Đơn giá lúc mua |
| `quantity` | INT UNSIGNED | Số lượng |
| `line_total` | DECIMAL(15,0) | `unit_price × quantity` |

### 3.8. `payments` (Giao dịch thanh toán)

| Cột | Kiểu | Ràng buộc & Ý nghĩa |
| --- | --- | --- |
| `order_id` | BIGINT UNSIGNED | FK → `orders.id` (`cascadeOnDelete`) |
| `method` | VARCHAR(20) | `cod` hoặc `momo` |
| `amount` | DECIMAL(15,0) | Số tiền giao dịch |
| `status` | VARCHAR(20) | `pending`, `success`, `failed` |
| `gateway_order_id` | VARCHAR(64) | UNIQUE, nullable (`orderId` gửi sang MoMo) |
| `request_id` | VARCHAR(64) | Nullable |
| `transaction_id` | VARCHAR(64) | UNIQUE, nullable (`transId` MoMo trả về) |
| `result_code` | INT | Nullable (`0` = thành công) |
| `message` | VARCHAR(255) | Nullable |
| `pay_url` | TEXT | Nullable |
| `raw_response` | JSON | Nullable, dữ liệu MoMo trả về để đối soát |
| `paid_at` | DATETIME | Nullable |

## 4. Sơ đồ ER toàn hệ thống (8 bảng)

```mermaid
erDiagram
    users ||--o{ cart_items : "giỏ hàng"
    users ||--o{ orders : "đặt mua"
    categories ||--o{ categories : "parent_id"
    categories ||--o{ products : "chứa"
    products ||--o{ product_variants : "có phiên bản"
    product_variants ||--o{ cart_items : "được chọn"
    product_variants ||--o{ order_items : "được bán"
    orders ||--o{ order_items : "gồm"
    orders ||--o{ payments : "thanh toán"
```
