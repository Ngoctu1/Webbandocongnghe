# Cài đặt, cấu hình và dữ liệu mẫu

## 1. Yêu cầu

| Thành phần | Phiên bản |
| --- | --- |
| XAMPP | PHP ≥ 8.2, MariaDB 10.4+ (hoặc MySQL 8) |
| Composer | 2.x |
| Laravel | 12.x (11.x cũng được, cấu trúc giống nhau) |
| Node.js | 18+ (nếu dùng Vite cho CSS/JS) |

Bật trong `C:\xampp\php\php.ini`: `extension=curl`, `fileinfo`, `mbstring`, `openssl`, `pdo_mysql`, `zip`, `gd` (xử lý ảnh, tùy chọn).

## 2. Tạo dự án

Thư mục `Webbandocongnghe` đã có `FileMD`, nên `composer create-project` không chạy trực tiếp được. Tạo ở thư mục tạm rồi chuyển vào:

```powershell
cd C:\xampp\htdocs\MNMNC
composer create-project laravel/laravel webban_tmp
Move-Item webban_tmp\* Webbandocongnghe\ -Force
Move-Item webban_tmp\.* Webbandocongnghe\ -Force   # .env, .gitignore, .editorconfig...
Remove-Item webban_tmp -Recurse
cd Webbandocongnghe
php artisan storage:link
```

Tạo CSDL `webbandocongnghe` (utf8mb4\_unicode\_ci) trong phpMyAdmin.

## 3. File `.env`

```env
APP_NAME="TechShop"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost/MNMNC/Webbandocongnghe/public
APP_LOCALE=vi
APP_FALLBACK_LOCALE=en
APP_TIMEZONE=Asia/Ho_Chi_Minh

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=webbandocongnghe
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=database
QUEUE_CONNECTION=sync
CACHE_STORE=database
MAIL_MAILER=log

MOMO_ENDPOINT=https://test-payment.momo.vn
MOMO_PARTNER_CODE=MOMOBKUN20180529
MOMO_ACCESS_KEY=klm05TvNBzhg7h7j
MOMO_SECRET_KEY=at67qH6mk8w5Y1nAyMoYKMWACiEi2bsa
MOMO_REQUEST_TYPE=captureWallet
MOMO_REDIRECT_URL="${APP_URL}/payment/momo/return"
MOMO_IPN_URL="${APP_URL}/payment/momo/ipn"
```

Laravel 11+ đặt múi giờ trong `config/app.php` (`'timezone' => env('APP_TIMEZONE', 'UTC')` — sửa thành dòng này nếu file đang ghi cứng `'UTC'`).

**Tùy chọn – virtual host** để có URL gọn `http://webbandocongnghe.test`:

```apache
# C:\xampp\apache\conf\extra\httpd-vhosts.conf
<VirtualHost *:80>
    ServerName webbandocongnghe.test
    DocumentRoot "C:/xampp/htdocs/MNMNC/Webbandocongnghe/public"
    <Directory "C:/xampp/htdocs/MNMNC/Webbandocongnghe/public">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Thêm `127.0.0.1 webbandocongnghe.test` vào `C:\Windows\System32\drivers\etc\hosts`, đổi `APP_URL` tương ứng.

## 4. File cấu hình thêm

| File | Nội dung |
| --- | --- |
| `config/services.php` | Mục `momo` (xem [08-gio-hang-thanh-toan.md](08-gio-hang-thanh-toan.md)) |
| `config/shop.php` | `free_shipping_from`, `shipping_fee`, `momo_payment_ttl`, banner trang chủ |
| `lang/vi/validation.php` | Thông báo lỗi tiếng Việt (có thể cài gói `laravel-lang/lang` rồi `php artisan lang:add vi`) |
| `app/helpers.php` | Hàm `vnd()`; khai báo trong `composer.json` → `"autoload": {"files": ["app/helpers.php"]}` rồi `composer dump-autoload` |
| `bootstrap/app.php` | Alias middleware, miễn CSRF cho IPN (xem [04-middleware-phan-quyen.md](04-middleware-phan-quyen.md)) |
| `routes/console.php` | Lịch chạy `CancelExpiredOrders` |

## 5. Seeders (`database/seeders`)

| Seeder | Dữ liệu |
| --- | --- |
| `RoleSeeder` | `customer` (Khách hàng), `staff` (Nhân viên), `manager` (Quản lý) |
| `PermissionSeeder` | 22 mã quyền ở [04-middleware-phan-quyen.md](04-middleware-phan-quyen.md) mục 5, gán cho `staff` và `manager` |
| `UserSeeder` | Tài khoản mẫu (bên dưới), mỗi khách có giỏ rỗng |
| `CatalogSeeder` | Danh mục: Điện thoại, Laptop, Máy tính bảng, Đồng hồ thông minh, Phụ kiện (Tai nghe, Sạc - Cáp, Ốp lưng); thương hiệu: Apple, Samsung, Xiaomi, Asus, Dell, Sony |
| `ProductSeeder` | ~20 sản phẩm, mỗi sản phẩm 1–4 biến thể có giá, tồn 5–30; vài biến thể `track_serial` kèm serial mẫu |

`DatabaseSeeder` gọi theo thứ tự trên. Chạy: `php artisan migrate:fresh --seed`.

Tài khoản mẫu (mật khẩu đều là `12345678`, **chỉ dùng khi phát triển**):

| Vai trò | Email | SĐT |
| --- | --- | --- |
| Quản lý | `manager@techshop.test` | 0900000001 |
| Nhân viên | `staff@techshop.test` | 0900000002 |
| Khách hàng | `khach@techshop.test` | 0900000003 |

## 6. Chạy khi phát triển

Mở các cửa sổ terminal riêng:

```powershell
php artisan serve            # hoặc dùng Apache của XAMPP qua APP_URL
php artisan schedule:work    # chạy job hủy đơn quá hạn mỗi phút
npm run dev                  # nếu dùng Vite
```

Nếu dùng `php artisan serve`, đặt `APP_URL=http://127.0.0.1:8000` để MoMo chuyển về đúng địa chỉ.

## 7. Thứ tự xây dựng đề xuất (bản đầu)

| Bước | Việc | Tài liệu |
| --- | --- | --- |
| 1 | Tạo dự án, `.env`, CSDL | mục 2–3 |
| 2 | Migration toàn bộ bảng giai đoạn 1, Enums, Models | [02](02-co-so-du-lieu.md), [03](03-models.md) |
| 3 | Seeders vai trò, quyền, tài khoản, sản phẩm mẫu | mục 5 |
| 4 | Middleware, Gate, Policy | [04](04-middleware-phan-quyen.md) |
| 5 | Đăng ký, đăng nhập, layout | [06](06-controllers.md), [09](09-trang-ban-hang.md) |
| 6 | Trang chủ, danh sách, chi tiết sản phẩm | [09](09-trang-ban-hang.md) |
| 7 | Giỏ hàng (`CartService`, `CartController`) | [07](07-services-requests-policies.md), [08](08-gio-hang-thanh-toan.md) |
| 8 | Thanh toán COD (`CheckoutService`, `InventoryService`, `OrderService`) | [07](07-services-requests-policies.md) |
| 9 | MoMo test (`MomoService`, `MomoController`, job hủy đơn) | [08](08-gio-hang-thanh-toan.md) |
| 10 | Tài khoản: hồ sơ, địa chỉ, đơn hàng của tôi | [09](09-trang-ban-hang.md) |
| 11 | Quản trị: dashboard, đơn hàng, sản phẩm, danh mục, thương hiệu, kho | [10](10-trang-quan-tri.md) |
| 12 | Quản trị: thanh toán, khách hàng, nhân viên, phân quyền, báo cáo, nhật ký | [10](10-trang-quan-tri.md) |
| 13 | Kiểm thử theo danh sách | [12](12-kiem-thu.md) |
