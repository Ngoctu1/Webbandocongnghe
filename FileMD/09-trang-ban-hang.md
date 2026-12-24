# Trang bán hàng (phía khách)

Giao diện Blade + Bootstrap 5 (hoặc Tailwind), responsive cho điện thoại. Route và controller tương ứng xem [05-routes.md](05-routes.md), [06-controllers.md](06-controllers.md).

## 1. Cấu trúc view

```text
resources/views/
  layouts/
    shop.blade.php            # header, menu danh mục, footer
    account.blade.php         # kế thừa shop, có menu tài khoản bên trái
  components/
    product-card.blade.php    # thẻ sản phẩm: ảnh, tên, giá, giá gạch, nhãn giảm %
    price.blade.php           # định dạng 12.990.000₫
    alert.blade.php           # thông báo success / errors từ session
    order-status-badge.blade.php
    pagination.blade.php
  auth/
    register.blade.php
    login.blade.php
  shop/
    home.blade.php
    products/index.blade.php
    products/show.blade.php
    cart/index.blade.php
    checkout/index.blade.php
    warranty/lookup.blade.php
  account/
    profile.blade.php
    addresses/index.blade.php
    orders/index.blade.php
    orders/show.blade.php
  errors/
    403.blade.php, 404.blade.php, 419.blade.php, 500.blade.php
```

Hàm định dạng tiền dùng chung (`app/helpers.php`, nạp qua `composer.json` → `autoload.files`):

```php
function vnd(int|float|string|null $n): string
{
    return number_format((float) $n, 0, ',', '.').'₫';
}
```

## 2. Layout chung (`layouts/shop`)

| Khu vực | Nội dung |
| --- | --- |
| Header | Logo; ô tìm kiếm (GET `/san-pham?q=`); biểu tượng giỏ hàng kèm số món `$cartCount`; nếu chưa đăng nhập: "Đăng nhập", "Đăng ký"; nếu đã đăng nhập: menu tên người dùng (Tài khoản, Đơn hàng, Đăng xuất; nhân viên có thêm "Trang quản trị") |
| Menu | Danh mục cấp 1, rê chuột hiện cấp 2 (`$menuCategories`) |
| Thông báo | `components.alert` hiển thị `session('success')` và `$errors` |
| Footer | Thông tin cửa hàng, chính sách bảo hành/đổi trả, liên hệ |

## 3. Danh sách trang

| # | Trang | URL | Đăng nhập | Giai đoạn |
| --- | --- | --- | --- | --- |
| 1 | Trang chủ | `/` | | 1 |
| 2 | Danh sách, tìm kiếm sản phẩm | `/san-pham`, `/danh-muc/{slug}` | | 1 |
| 3 | Chi tiết sản phẩm | `/san-pham/{slug}` | | 1 |
| 4 | Đăng ký | `/dang-ky` | khách vãng lai | 1 |
| 5 | Đăng nhập | `/dang-nhap` | khách vãng lai | 1 |
| 6 | Giỏ hàng | `/gio-hang` | ✅ | 1 |
| 7 | Thanh toán | `/thanh-toan` | ✅ | 1 |
| 8 | Chi tiết đơn / kết quả thanh toán | `/don-hang/{code}` | ✅ | 1 |
| 9 | Đơn hàng của tôi | `/don-hang` | ✅ | 1 |
| 10 | Hồ sơ, đổi mật khẩu | `/tai-khoan` | ✅ | 1 |
| 11 | Sổ địa chỉ | `/tai-khoan/dia-chi` | ✅ | 1 |
| 12 | Tra cứu bảo hành | `/bao-hanh` | | 2 |

## 4. Chi tiết từng trang

### 4.1. Trang chủ

- **Banner Slide 3 trang chủ đề Giáng Sinh (`#christmasHeroCarousel`):** tự động chuyển slide sau mỗi 4 giây (`data-bs-ride="carousel"`), có hiệu ứng tuyết rơi, nút điều hướng Trước/Tiếp, 3 chấm chỉ mục và thẻ sản phẩm nổi bật:
  - Slide 1: Đại tiệc Giáng Sinh Điện thoại Flagship (`images/banners/xmas-slide-1.jpg`).
  - Slide 2: Merry Techmas — MacBook & Laptop Gaming (`images/banners/xmas-slide-2.jpg`).
  - Slide 3: Hộp quà Giáng Sinh — Tai nghe, Đồng hồ & Phụ kiện (`images/banners/xmas-slide-3.jpg`).
- Lưới danh mục nổi bật.
- "Deal Hot Mùa Giáng Sinh" và "Sản phẩm mới nhất": 8 `product-card` mỗi khối sử dụng ảnh thực tế lưu trong `public/images/products/` (hoặc URL ảnh trực tiếp trong CSDL).

### 4.2. Danh sách sản phẩm

| Thành phần | Chi tiết |
| --- | --- |
| Tiêu đề | Tên danh mục hoặc "Kết quả cho “từ khóa”" |
| Bộ lọc (cột trái) | Thương hiệu (checkbox), khoảng giá (từ – đến), danh mục con |
| Sắp xếp | Mới nhất, Giá tăng dần, Giá giảm dần |
| Lưới | `product-card`, giá hiển thị là giá thấp nhất trong các biến thể ("Từ 12.990.000₫") |
| Phân trang | 20 / trang, giữ tham số lọc (`withQueryString()`) |
| Trống | "Không tìm thấy sản phẩm phù hợp" |

### 4.3. Chi tiết sản phẩm

| Thành phần | Chi tiết |
| --- | --- |
| Ảnh | Ảnh lớn + dải ảnh nhỏ; đổi biến thể thì ưu tiên ảnh của biến thể |
| Thông tin | Tên, thương hiệu, bảo hành N tháng |
| Chọn biến thể | Nút chọn màu và cấu hình; dữ liệu biến thể in ra dạng JSON (`id, name, final_price, price, available`) để JS cập nhật giá và tồn |
| Giá | Giá bán đỏ, giá niêm yết gạch ngang nếu có giảm |
| Tồn kho | "Còn hàng" / "Chỉ còn N" (≤ 5) / "Hết hàng" (vô hiệu nút) |
| Số lượng | Ô số với − / +, tối đa `min(10, available)` |
| Nút | **Thêm vào giỏ** (POST `/gio-hang`), **Mua ngay** (POST `/gio-hang` + `buy_now=1`) |
| Tab | Mô tả (`description`), Thông số (`specs` thành bảng 2 cột) |
| Liên quan | 4 sản phẩm cùng danh mục |

Chưa đăng nhập bấm Thêm vào giỏ → middleware `auth` chuyển tới đăng nhập, sau đó quay lại trang sản phẩm (`redirect()->intended`).

### 4.4. Đăng ký

```text
┌──────────── Đăng ký tài khoản ────────────┐
│ Họ và tên          [                    ] │
│ Email              [                    ] │
│ Số điện thoại      [                    ] │
│ Mật khẩu           [                 👁] │
│ Nhập lại mật khẩu  [                 👁] │
│                                            │
│            [ Đăng ký ]                     │
│ Đã có tài khoản? Đăng nhập                 │
└────────────────────────────────────────────┘
```

- Giữ lại giá trị đã nhập khi lỗi (`old()`), trừ mật khẩu.
- Lỗi hiển thị dưới từng ô (`@error('phone')`).
- Gợi ý dưới ô mật khẩu: "Tối thiểu 8 ký tự".
- Kiểm tra phía trình duyệt (`required`, `type="email"`, `pattern` cho SĐT, `minlength="8"`) chỉ để tiện; server vẫn kiểm tra đầy đủ.

### 4.5. Đăng nhập

```text
┌──────────── Đăng nhập ─────────────┐
│ Email       [                    ] │
│ Mật khẩu    [                 👁] │
│ [x] Ghi nhớ đăng nhập              │
│            [ Đăng nhập ]           │
│ Chưa có tài khoản? Đăng ký         │
└────────────────────────────────────┘
```

Thông báo lỗi chung: "Email hoặc mật khẩu không đúng." Bị khóa: "Tài khoản đã bị khóa…". Quá số lần: "Thử lại sau N giây".

### 4.6. Giỏ hàng

```text
Giỏ hàng (3 sản phẩm)
┌────────────────────────────────────────────────────────────────────┐
│ [ảnh] iPhone 15 128GB - Đen      22.990.000₫  [-] 1 [+]  22.990.000₫ 🗑 │
│ [ảnh] Ốp lưng MagSafe               990.000₫  [-] 2 [+]   1.980.000₫ 🗑 │
│ [ảnh] Tai nghe X  ⚠ Hết hàng       1.490.000₫  [-] 1 [+]   1.490.000₫ 🗑 │
└────────────────────────────────────────────────────────────────────┘
                                         Tạm tính:   26.460.000₫
                                         [ Tiếp tục mua ]  [ Thanh toán ]
```

- Dòng lỗi tô đỏ, ghi lý do; nút **Thanh toán** bị vô hiệu kèm dòng "Vui lòng xóa sản phẩm không còn hàng".
- Giỏ trống: hình minh họa + "Giỏ hàng trống" + nút "Mua sắm ngay".
- Bấm **Thanh toán** → `GET /thanh-toan`.

### 4.7. Thanh toán

```text
┌── Thông tin nhận hàng ────────────────┐  ┌── Đơn hàng ──────────────────┐
│ Chọn địa chỉ đã lưu [ Nhà ▼ ]         │  │ iPhone 15 128GB - Đen  x1     │
│ Họ tên người nhận [               ]   │  │               22.990.000₫     │
│ Số điện thoại     [               ]   │  │ Ốp lưng MagSafe x2 1.980.000₫ │
│ Tỉnh/Thành phố    [               ]   │  │───────────────────────────────│
│ Phường/Xã         [               ]   │  │ Tạm tính        24.970.000₫   │
│ Số nhà, đường     [               ]   │  │ Phí giao hàng   Miễn phí      │
│ Ghi chú           [               ]   │  │ Tổng cộng       24.970.000₫   │
│ [x] Lưu vào sổ địa chỉ                │  └───────────────────────────────┘
├── Phương thức thanh toán ─────────────┤
│ (•) Thanh toán khi nhận hàng (COD)    │
│ ( ) Ví MoMo                           │
│                                       │
│            [ Đặt hàng ]               │
└───────────────────────────────────────┘
```

- Chọn địa chỉ đã lưu thì JS điền vào các ô.
- MoMo bị vô hiệu nếu tổng ngoài hạn mức, kèm ghi chú.
- Nút Đặt hàng hiện "Đang xử lý…" và vô hiệu sau khi bấm.

### 4.8. Chi tiết đơn / kết quả thanh toán

| Thành phần | Chi tiết |
| --- | --- |
| Thông báo đầu trang | Sau đặt COD: "Đặt hàng thành công"; sau MoMo: "Thanh toán thành công" hoặc "Thanh toán chưa thành công" |
| Đầu đơn | Mã đơn, ngày đặt, `order-status-badge`, phương thức và trạng thái thanh toán |
| Chờ thanh toán | Đếm ngược tới `expires_at`; nút **Thanh toán lại bằng MoMo** (POST `/don-hang/{code}/thanh-toan-lai`) |
| Tiến trình | Thanh các bước Chờ xác nhận → Đã xác nhận → Đóng gói → Đang giao → Đã giao, lấy từ `statusLogs` |
| Sản phẩm | Tên, phiên bản, giá lúc mua, số lượng, thành tiền; serial (nếu đã gán) |
| Địa chỉ nhận | Từ `shipping_address` |
| Tổng tiền | Tạm tính, phí giao, tổng |
| Vận chuyển | Đơn vị, mã vận đơn (nếu có) |
| Nút Hủy đơn | Chỉ hiện khi `status->customerCancellable()`; có hộp xác nhận. Đơn MoMo đã trả tiền: ghi chú "Cửa hàng sẽ liên hệ hoàn tiền" |

### 4.9. Đơn hàng của tôi

- Tab: Tất cả, Chờ thanh toán, Chờ xác nhận, Đang xử lý (confirmed + packing), Đang giao, Hoàn tất, Đã hủy.
- Mỗi đơn: mã, ngày, ảnh + tên sản phẩm đầu tiên ("và N sản phẩm khác"), tổng tiền, trạng thái, nút "Xem chi tiết".

### 4.10. Tài khoản

- **Hồ sơ:** sửa họ tên, email, số điện thoại.
- **Đổi mật khẩu:** mật khẩu hiện tại, mật khẩu mới, nhập lại mật khẩu mới.
- **Sổ địa chỉ:** danh sách thẻ địa chỉ (nhãn "Mặc định"), nút Sửa (modal), Xóa, Đặt làm mặc định; form thêm mới.

### 4.11. Tra cứu bảo hành (giai đoạn 2)

Ô nhập serial/IMEI → hiện tên sản phẩm, ngày mua, ngày hết hạn bảo hành, trạng thái "Còn bảo hành" / "Hết hạn".

## 5. Trang lỗi

| Mã | Khi nào | Nội dung |
| --- | --- | --- |
| 403 | Không đủ quyền | "Bạn không có quyền truy cập trang này" |
| 404 | Không tìm thấy, sản phẩm ẩn | "Trang không tồn tại" + ô tìm kiếm |
| 419 | Hết hạn CSRF (để form quá lâu) | "Phiên làm việc đã hết hạn, vui lòng tải lại trang" |
| 429 | Quá nhiều yêu cầu | "Bạn thao tác quá nhanh, thử lại sau ít phút" |
| 500 | Lỗi hệ thống | "Đã có lỗi xảy ra" |
