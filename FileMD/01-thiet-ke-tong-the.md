# Thiết kế hệ thống web bán đồ công nghệ

Bản thiết kế sửa đổi · 24/12/2026

> Đây là tài liệu tổng thể. Mục lục toàn bộ tài liệu ở [README.md](README.md).

**Giả định:** một cửa hàng, một kho, bán tại Việt Nam, giá tính bằng VND. Xây dựng bằng Laravel theo mô hình MVC, CSDL MySQL (InnoDB), chạy trên XAMPP khi phát triển.

**Thay đổi so với bản trước:**

- Bỏ toàn bộ chức năng mã giảm giá (bảng `coupons`, cột `coupon_id`, `discount`, quyền và rủi ro liên quan).
- Đăng ký, đăng nhập đơn giản: đăng ký cần họ tên, email, số điện thoại, mật khẩu nhập 2 lần; đăng nhập bằng email và mật khẩu.
- Luồng mua: giỏ hàng → nhấn **Thanh toán** → trang thanh toán → trả tiền qua **COD** hoặc **MoMo (môi trường test)**.

## 1. Thiết kế cơ sở dữ liệu (Tinh gọn còn 8 bảng)

Mọi bảng đều có `id` (khóa chính), `created_at`, `updated_at`. Ký hiệu **FK** là khóa ngoại, **UQ** là duy nhất. Chi tiết đầy đủ xem tại [02-co-so-du-lieu.md](02-co-so-du-lieu.md).

| # | Bảng | Cột chính | Ghi chú |
| --- | --- | --- | --- |
| 1 | `users` | role, full\_name, email (UQ), phone (UQ), password, default\_address (JSON), status, remember\_token | Gộp vai trò (`customer`, `staff`, `manager`) và địa chỉ mặc định |
| 2 | `categories` | parent\_id (FK), name, slug (UQ), sort\_order | Danh mục sản phẩm đa cấp |
| 3 | `products` | category\_id (FK), brand, name, slug (UQ), thumbnail, description, specs (JSON), warranty\_months, status | Gộp thương hiệu và ảnh đại diện |
| 4 | `product_variants` | product\_id (FK), sku (UQ), color, config, price, sale\_price, cost\_price, on\_hand, reserved | Gộp phiên bản và tồn kho (`có thể bán = on_hand − reserved`) |
| 5 | `cart_items` | user\_id (FK), variant\_id (FK), quantity | Giỏ hàng trực tiếp theo `user_id`, UQ `(user_id, variant_id)` |
| 6 | `orders` | code (UQ), user\_id (FK), status, payment\_method, payment\_status, subtotal, shipping\_fee, total, shipping\_address (JSON), carrier, tracking\_no, status\_history (JSON), note, expires\_at | Gộp thông tin vận chuyển và lịch sử trạng thái |
| 7 | `order_items` | order\_id (FK), variant\_id (FK), product\_name, variant\_name, sku, unit\_price, quantity, line\_total | Lưu cứng tên và giá lúc mua |
| 8 | `payments` | order\_id (FK), method, amount, status, gateway\_order\_id (UQ), request\_id, transaction\_id (UQ), result\_code, message, pay\_url, raw\_response (JSON), paid\_at | Giao dịch COD và MoMo Test |

### 1.5. Quan hệ chính

- Một `role` có nhiều `users`; `roles` và `permissions` quan hệ nhiều-nhiều.
- Một `product` có nhiều `product_variants`; mỗi biến thể có một dòng tồn kho và nhiều serial.
- Một `user` có một `cart`; một giỏ có nhiều `cart_items`.
- Một `user` có nhiều `orders`; một đơn có nhiều `order_items`, `payments` (do thanh toán lại) và `shipments`.
- Một serial đã bán gắn với một `order_item` và một phiếu bảo hành.

**Chỉ mục nên có:** `orders(user_id, created_at)`, `orders(status, created_at)`, `products(category_id, status)`, `product_variants(product_id)`, `payments(order_id, status)`.

### 1.6. Chi tiết các bảng chính

Mỗi bảng dưới đây là một migration và một Model riêng, nối với nhau bằng khóa ngoại. Đơn hàng là `orders`, chi tiết đơn hàng là `order_items`.

**Bảng `roles` (vai trò)**

| Cột | Kiểu | Ràng buộc, ý nghĩa |
| --- | --- | --- |
| id | BIGINT UNSIGNED | Khóa chính |
| code | VARCHAR(30) | UQ: customer, staff, manager |
| name | VARCHAR(100) | Tên hiển thị |

**Bảng `users` (người dùng)**

| Cột | Kiểu | Ràng buộc, ý nghĩa |
| --- | --- | --- |
| id | BIGINT UNSIGNED | Khóa chính |
| role\_id | BIGINT UNSIGNED | FK → roles.id, mặc định là customer |
| full\_name | VARCHAR(150) | Họ tên, bắt buộc |
| email | VARCHAR(191) | UQ, bắt buộc, dùng để đăng nhập |
| phone | VARCHAR(20) | UQ, bắt buộc |
| password | VARCHAR(255) | Mật khẩu đã băm |
| status | TINYINT | 1 hoạt động, 0 khóa |
| remember\_token | VARCHAR(100) | Có thể trống, cho "Ghi nhớ đăng nhập" |

**Bảng `categories` (danh mục)**

| Cột | Kiểu | Ràng buộc, ý nghĩa |
| --- | --- | --- |
| id | BIGINT UNSIGNED | Khóa chính |
| parent\_id | BIGINT UNSIGNED | FK → categories.id, có thể trống |
| name | VARCHAR(150) | Tên danh mục |
| slug | VARCHAR(180) | UQ |

**Bảng `products` (sản phẩm)**

| Cột | Kiểu | Ràng buộc, ý nghĩa |
| --- | --- | --- |
| id | BIGINT UNSIGNED | Khóa chính |
| category\_id | BIGINT UNSIGNED | FK → categories.id |
| brand\_id | BIGINT UNSIGNED | FK → brands.id |
| name | VARCHAR(200) | Tên sản phẩm |
| slug | VARCHAR(220) | UQ |
| description | TEXT | Mô tả |
| specs | JSON | Thông số kỹ thuật |
| warranty\_months | SMALLINT | Số tháng bảo hành |
| status | TINYINT | 1 đang bán, 0 ẩn |

Giá và SKU nằm ở `product_variants`, vì mỗi phiên bản có giá khác nhau.

**Bảng `carts` (giỏ hàng)**

| Cột | Kiểu | Ràng buộc, ý nghĩa |
| --- | --- | --- |
| id | BIGINT UNSIGNED | Khóa chính |
| user\_id | BIGINT UNSIGNED | FK → users.id, UQ, xóa user thì xóa giỏ |

**Bảng `cart_items` (sản phẩm trong giỏ)**

| Cột | Kiểu | Ràng buộc, ý nghĩa |
| --- | --- | --- |
| id | BIGINT UNSIGNED | Khóa chính |
| cart\_id | BIGINT UNSIGNED | FK → carts.id, xóa giỏ thì xóa dòng |
| variant\_id | BIGINT UNSIGNED | FK → product\_variants.id |
| quantity | INT UNSIGNED | ≥ 1 |

UQ (cart\_id, variant\_id). Giỏ không lưu giá, giá luôn lấy từ `product_variants` khi hiển thị và khi đặt hàng.

**Bảng `orders` (đơn hàng)**

| Cột | Kiểu | Ràng buộc, ý nghĩa |
| --- | --- | --- |
| id | BIGINT UNSIGNED | Khóa chính |
| code | VARCHAR(30) | UQ, mã đơn, ví dụ `DH20261224001` |
| user\_id | BIGINT UNSIGNED | FK → users.id, người mua |
| status | VARCHAR(20) | Trạng thái đơn (mục 4.4) |
| payment\_method | VARCHAR(20) | `cod` hoặc `momo` |
| payment\_status | VARCHAR(20) | `unpaid`, `paid`, `failed`, `refunded` |
| subtotal | DECIMAL(15,0) | Tiền hàng |
| shipping\_fee | DECIMAL(15,0) | Phí giao hàng |
| total | DECIMAL(15,0) | subtotal + shipping\_fee |
| shipping\_address | JSON | Người nhận, SĐT, địa chỉ lúc đặt |
| note | TEXT | Có thể trống |

**Bảng `order_items` (chi tiết đơn hàng)**

| Cột | Kiểu | Ràng buộc, ý nghĩa |
| --- | --- | --- |
| id | BIGINT UNSIGNED | Khóa chính |
| order\_id | BIGINT UNSIGNED | FK → orders.id |
| variant\_id | BIGINT UNSIGNED | FK → product\_variants.id |
| product\_name | VARCHAR(200) | Tên lúc mua |
| variant\_name | VARCHAR(150) | Màu, cấu hình lúc mua |
| sku | VARCHAR(60) | SKU lúc mua |
| unit\_price | DECIMAL(15,0) | Giá lúc mua |
| quantity | INT UNSIGNED | Số lượng |
| line\_total | DECIMAL(15,0) | unit\_price × quantity |

**Bảng `payments` (thanh toán)**

| Cột | Kiểu | Ràng buộc, ý nghĩa |
| --- | --- | --- |
| id | BIGINT UNSIGNED | Khóa chính |
| order\_id | BIGINT UNSIGNED | FK → orders.id |
| method | VARCHAR(20) | `cod` hoặc `momo` |
| amount | DECIMAL(15,0) | Số tiền cần thu |
| status | VARCHAR(20) | `pending`, `success`, `failed` |
| gateway\_order\_id | VARCHAR(64) | UQ, `orderId` gửi sang MoMo, có thể trống với COD |
| request\_id | VARCHAR(64) | `requestId` gửi sang MoMo |
| transaction\_id | VARCHAR(64) | UQ, `transId` MoMo trả về, có thể trống |
| result\_code | INT | `resultCode` MoMo trả về, 0 là thành công |
| raw\_response | JSON | Dữ liệu MoMo gửi về, để đối soát |
| paid\_at | DATETIME | Có thể trống |

MoMo yêu cầu `orderId` không được trùng giữa các lần gọi, nên mỗi lần khách bấm thanh toán lại sẽ tạo một dòng `payments` mới với `gateway_order_id` = mã đơn + hậu tố thời gian, ví dụ `DH20261224001-1735006000`.

Các bảng trên đều có thêm `created_at` và `updated_at`.

## 2. Bảng phân quyền

✅ được phép · ❌ không được · 👤 chỉ dữ liệu của chính mình

| Chức năng | Khách vãng lai | Người mua | Nhân viên | Quản lý |
| --- | --- | --- | --- | --- |
| Xem, tìm kiếm sản phẩm | ✅ | ✅ | ✅ | ✅ |
| Đăng ký, đăng nhập | ✅ | — | — | — |
| Giỏ hàng, thanh toán | ❌ (chuyển tới đăng nhập) | ✅ | ❌ | ❌ |
| Sửa hồ sơ, địa chỉ | ❌ | 👤 | 👤 | 👤 |
| Xem đơn hàng | ❌ | 👤 | ✅ | ✅ |
| Hủy đơn (trước khi đóng gói) | ❌ | 👤 | ✅ | ✅ |
| Xác nhận, đóng gói, giao đơn | ❌ | ❌ | ✅ | ✅ |
| Thêm, sửa nội dung sản phẩm | ❌ | ❌ | ✅ | ✅ |
| Đổi giá, ẩn hoặc xóa sản phẩm | ❌ | ❌ | ❌ | ✅ |
| Xem giá vốn | ❌ | ❌ | ❌ | ✅ |
| Quản lý danh mục, thương hiệu | ❌ | ❌ | ❌ | ✅ |
| Nhập kho, gán serial | ❌ | ❌ | ✅ | ✅ |
| Điều chỉnh tồn kho | ❌ | ❌ | ❌ | ✅ |
| Viết đánh giá | ❌ | 👤 | ❌ | ❌ |
| Duyệt, ẩn đánh giá | ❌ | ❌ | ✅ | ✅ |
| Gửi yêu cầu bảo hành, đổi trả | ❌ | 👤 | ✅ | ✅ |
| Xử lý bảo hành | ❌ | ❌ | ✅ | ✅ |
| Duyệt đổi trả, hoàn tiền | ❌ | ❌ | ❌ | ✅ |
| Xem báo cáo doanh thu, lợi nhuận | ❌ | ❌ | ❌ | ✅ |
| Quản lý tài khoản nhân viên, phân quyền | ❌ | ❌ | ❌ | ✅ |
| Xem nhật ký thao tác | ❌ | ❌ | ❌ | ✅ |

Quyền phải được kiểm tra ở **backend**, không chỉ ẩn nút trên giao diện. Với quyền 👤, controller phải kiểm tra thêm chủ sở hữu dữ liệu (Policy).

## 3. Đăng ký và đăng nhập

Tự viết `Auth\RegisterController` và `Auth\LoginController` với Blade (không cài Breeze), vì form có thêm số điện thoại và cần đơn giản. Không dùng xác minh email, không dùng 2FA. Chi tiết: [06-controllers.md](06-controllers.md), [09-trang-ban-hang.md](09-trang-ban-hang.md).

### 3.1. Đăng ký

Form gồm 5 ô: **Họ tên**, **Email**, **Số điện thoại**, **Mật khẩu**, **Nhập lại mật khẩu**.

| Ô | Tên trường | Quy tắc kiểm tra (Form Request) |
| --- | --- | --- |
| Họ tên | `full_name` | `required, string, max:150` |
| Email | `email` | `required, email, max:191, unique:users,email` |
| Số điện thoại | `phone` | `required, regex:/^0(3\|5\|7\|8\|9)[0-9]{8}$/, unique:users,phone` |
| Mật khẩu | `password` | `required, string, min:8, confirmed` |
| Nhập lại mật khẩu | `password_confirmation` | So khớp nhờ luật `confirmed` |

Xử lý:

1. Kiểm tra dữ liệu, báo lỗi tiếng Việt ngay dưới từng ô (file `lang/vi/validation.php`).
2. Tạo user với `password = Hash::make(...)`, `status = 1`, `role_id` **luôn** là vai trò `customer` (không nhận vai trò từ request).
3. Tạo luôn một `cart` rỗng cho user.
4. Đăng nhập tự động và chuyển về trang chủ.

### 3.2. Đăng nhập, đăng xuất

- Form: **Email**, **Mật khẩu**, ô chọn **Ghi nhớ đăng nhập**.
- Sai thông tin thì báo chung "Email hoặc mật khẩu không đúng", không nói rõ sai ô nào.
- Tài khoản có `status = 0` không đăng nhập được.
- Giới hạn 5 lần sai mỗi phút theo email + IP (dùng `RateLimiter` của Laravel).
- Sau khi đăng nhập: khách về trang trước đó (ví dụ đang bấm "Thêm vào giỏ"), nhân viên và quản lý vào `/admin`.
- Đăng xuất bằng form POST có CSRF.

## 4. Giỏ hàng và thanh toán

### 4.1. Giỏ hàng

- Trang chi tiết sản phẩm: chọn biến thể, số lượng, bấm **Thêm vào giỏ**. Chưa đăng nhập thì chuyển tới trang đăng nhập rồi quay lại.
- Thêm trùng biến thể thì cộng dồn số lượng. Không cho vượt số lượng có thể bán (`on_hand − reserved`).
- Trang giỏ hàng (`/cart`): danh sách sản phẩm với ảnh, tên, phiên bản, đơn giá, ô số lượng, thành tiền, nút xóa; cuối trang có **Tạm tính** và nút **Thanh toán**.
- Nếu một biến thể đã hết hàng hoặc bị ẩn, giỏ hiển thị cảnh báo và không cho bấm Thanh toán cho tới khi khách xóa dòng đó.

### 4.2. Trang thanh toán

Bấm **Thanh toán** → `GET /checkout`. Giỏ rỗng thì quay về `/cart`.

Trang gồm:

1. **Thông tin nhận hàng:** họ tên, số điện thoại, tỉnh/thành, phường/xã, số nhà và đường, ghi chú. Điền sẵn từ địa chỉ mặc định nếu có, có ô chọn "Lưu vào sổ địa chỉ".
2. **Tóm tắt đơn:** sản phẩm, tạm tính, phí giao hàng, **tổng cộng**.
3. **Phương thức thanh toán:** chọn một trong hai
   - Thanh toán khi nhận hàng (COD)
   - Ví MoMo
4. Nút **Đặt hàng**.

### 4.3. Xử lý khi bấm Đặt hàng

`POST /checkout` gọi `CheckoutService::placeOrder()`, chạy trong `DB::transaction()`:

1. Lấy giỏ của user, khóa các dòng `inventory` liên quan (`lockForUpdate`).
2. Tính lại toàn bộ giá ở server từ `product_variants`, không tin số tiền từ trình duyệt.
3. Kiểm tra tồn kho, tăng `reserved` theo số lượng mua.
4. Tạo `orders`, `order_items`, ghi `order_status_logs`.
5. Xóa các dòng trong giỏ.
6. Tạo một dòng `payments` với `status = pending`.

Sau transaction:

- **COD:** đơn ở trạng thái `pending`, chuyển tới trang "Đặt hàng thành công".
- **MoMo:** đơn ở trạng thái `awaiting_payment`, gọi API tạo thanh toán MoMo (mục 5) rồi chuyển hướng khách tới `payUrl`.

### 4.4. Trạng thái đơn

```text
COD:   pending → confirmed → packing → shipping → delivered → completed
MoMo:  awaiting_payment → pending → confirmed → packing → shipping → delivered → completed
```

- `awaiting_payment` quá **15 phút** không thanh toán → `cancelled`, trả lại hàng đang giữ (giảm `reserved`). Việc này do Job chạy theo lịch (`schedule:run` mỗi phút).
- Trong lúc còn `awaiting_payment`, trang chi tiết đơn có nút **Thanh toán lại** (tạo `payments` mới, gọi MoMo lại).
- Khi đóng gói, nhân viên gán serial hoặc IMEI. Khi xuất kho, giảm cả `on_hand` và `reserved`. Khi giao thành công, kích hoạt bảo hành.
- Đơn hủy chuyển sang `cancelled` và trả lại hàng đang giữ. Đơn hoàn về chuyển sang `returned`, chỉ nhập lại kho sau khi kiểm tra máy.

## 5. Tích hợp MoMo (môi trường test)

Dùng cổng **MoMo Payment Gateway v2**, kiểu `captureWallet` (quét QR bằng app MoMo test hoặc đăng nhập ví test trên trang MoMo).

### 5.1. Cấu hình

`.env`:

```env
MOMO_ENDPOINT=https://test-payment.momo.vn
MOMO_PARTNER_CODE=MOMOBKUN20180529
MOMO_ACCESS_KEY=klm05TvNBzhg7h7j
MOMO_SECRET_KEY=at67qH6mk8w5Y1nAyMoYKMWACiEi2bsa
MOMO_REDIRECT_URL="${APP_URL}/payment/momo/return"
MOMO_IPN_URL="${APP_URL}/payment/momo/ipn"
```

`config/services.php` đọc các biến trên vào mục `momo`. Đây là bộ khóa test công khai trong code mẫu của MoMo. Nếu khóa không còn dùng được, hãy đăng ký tài khoản doanh nghiệp test tại developers.momo.vn để lấy khóa riêng. **Không** đưa khóa thật lên Git.

> Lưu ý: MoMo giới hạn số tiền mỗi giao dịch `captureWallet` (khoảng 1.000đ – 50.000.000đ). Đơn vượt mức thì ẩn lựa chọn MoMo, chỉ cho COD.

### 5.2. Tạo yêu cầu thanh toán

`MomoService::createPayment(Payment $payment)` gửi `POST {MOMO_ENDPOINT}/v2/gateway/api/create`:

| Trường | Giá trị |
| --- | --- |
| partnerCode, accessKey | Lấy từ cấu hình |
| requestId | Chuỗi duy nhất, lưu vào `payments.request_id` |
| orderId | `payments.gateway_order_id` |
| amount | `orders.total` (số nguyên, VND) |
| orderInfo | "Thanh toán đơn hàng DH20261224001" |
| redirectUrl, ipnUrl | Lấy từ cấu hình |
| requestType | `captureWallet` |
| extraData | Chuỗi rỗng hoặc base64 |
| lang | `vi` |
| signature | HMAC-SHA256 bằng secretKey (xem dưới) |

Chuỗi ký (các trường xếp theo bảng chữ cái):

```text
accessKey=...&amount=...&extraData=...&ipnUrl=...&orderId=...&orderInfo=...&partnerCode=...&redirectUrl=...&requestId=...&requestType=captureWallet
```

```php
$signature = hash_hmac('sha256', $rawHash, config('services.momo.secret_key'));
$res = Http::timeout(30)->post($endpoint.'/v2/gateway/api/create', $body)->json();
// $res['resultCode'] == 0  → redirect()->away($res['payUrl'])
// khác 0                   → payments.status = failed, báo lỗi, cho thanh toán lại
```

### 5.3. Nhận kết quả

MoMo báo kết quả qua hai đường, cả hai cùng gọi một hàm `MomoService::handleResult(array $data)`:

| Đường | Route | Ghi chú |
| --- | --- | --- |
| Redirect (trình duyệt khách quay về) | `GET /payment/momo/return` | Luôn chạy được trên localhost |
| IPN (server MoMo gọi server mình) | `POST /payment/momo/ipn` | Miễn CSRF; cần URL công khai (ngrok) mới nhận được khi chạy XAMPP |

`handleResult` làm các bước:

1. Kiểm tra chữ ký. Chuỗi ký của kết quả:
   `accessKey=...&amount=...&extraData=...&message=...&orderId=...&orderInfo=...&orderType=...&partnerCode=...&payType=...&requestId=...&responseTime=...&resultCode=...&transId=...`
   So sánh bằng `hash_equals()`. Sai chữ ký thì bỏ qua.
2. Tìm `payments` theo `gateway_order_id = orderId`, so `amount` khớp.
3. Nếu payment đã `success` thì dừng (MoMo có thể gọi nhiều lần).
4. `resultCode = 0`: trong transaction, cập nhật `payments` (`success`, `transaction_id`, `paid_at`, `raw_response`), đơn sang `payment_status = paid`, `status = pending`, ghi log trạng thái.
5. `resultCode` khác 0: `payments.status = failed`; đơn giữ `awaiting_payment` để khách thanh toán lại cho tới khi hết 15 phút.
6. Route IPN trả về HTTP `204`. Route redirect chuyển khách tới trang kết quả đơn hàng.

Vì IPN không tới được máy chạy XAMPP, trên localhost đường redirect là đường chính. Có thể gọi thêm API `POST /v2/gateway/api/query` (ký `accessKey, orderId, partnerCode, requestId`) để hỏi lại trạng thái giao dịch cho chắc chắn trước khi đánh dấu đã trả tiền.

### 5.4. Thử nghiệm

- Cài app **MoMo UAT (bản test)** để quét QR, hoặc dùng tài khoản và thẻ test trong mục "Test instructions" của developers.momo.vn.
- Các trường hợp cần thử: thanh toán thành công; khách bấm hủy trên trang MoMo; để quá 15 phút; tải lại trang redirect nhiều lần (không được cộng tiền hai lần); sửa tham số trên URL redirect (phải bị chặn vì sai chữ ký).

## 6. Phân tích tổng quan hệ thống

### 6.1. Thành phần

- **Trang bán hàng:** đăng ký, đăng nhập, tìm và lọc sản phẩm, giỏ hàng, thanh toán, theo dõi đơn, tra cứu bảo hành.
- **Trang quản trị:** sản phẩm, kho, đơn hàng, bảo hành, báo cáo.
- **Ứng dụng Laravel:** xác thực, phân quyền và toàn bộ nghiệp vụ.
- **Dịch vụ ngoài:** MoMo (test), đơn vị vận chuyển, email, lưu trữ ảnh.

### 6.2. Rủi ro kỹ thuật cần xử lý sớm

| Vấn đề | Cách xử lý |
| --- | --- |
| Bán vượt tồn kho | Khóa dòng `inventory` và kiểm tra `on_hand - reserved >= số lượng` trong transaction |
| MoMo gọi lại nhiều lần | Xác minh chữ ký, so số tiền, mỗi `gateway_order_id` chỉ được xử lý thành công một lần |
| Giả mạo kết quả qua URL redirect | Kiểm tra chữ ký, có thể hỏi lại bằng API query |
| Sửa giá từ phía trình duyệt | Server tự tính toàn bộ số tiền |
| Giữ hàng mãi vì khách không trả tiền | Job tự hủy đơn `awaiting_payment` quá 15 phút |
| Đoán hoặc dò mật khẩu | Băm bằng Hash của Laravel, giới hạn đăng nhập sai bằng RateLimiter |
| Tìm kiếm chậm khi nhiều hàng | Ban đầu dùng FULLTEXT của MySQL, sau đó Laravel Scout với Meilisearch |

### 6.3. Kiến trúc Laravel MVC

Hệ thống là một ứng dụng Laravel duy nhất, giao diện render bằng Blade. Luồng xử lý: Route → Middleware → Controller → Service → Model → View.

| Thành phần | Vai trò | Ví dụ |
| --- | --- | --- |
| Model (Eloquent) | Ánh xạ bảng và quan hệ | `Product`, `ProductVariant`, `Cart`, `Order`, `Payment` |
| View (Blade) | Giao diện, dùng Tailwind hoặc Bootstrap | `shop/cart/index.blade.php`, `shop/checkout/index.blade.php` |
| Controller | Nhận request, gọi xử lý, trả view | `CartController`, `CheckoutController`, `MomoController`, `Admin\OrderController` |
| Form Request | Kiểm tra dữ liệu đầu vào | `RegisterRequest`, `AddToCartRequest`, `CheckoutRequest` |
| Service | Nghiệp vụ nhiều bước | `CartService`, `CheckoutService`, `InventoryService`, `MomoService` |
| Middleware, Policy | Kiểm tra vai trò và chủ sở hữu | `auth`, `role:staff,manager`, `OrderPolicy` |
| Job (Queue/Schedule) | Việc chạy nền | `CancelUnpaidOrders`, gửi email xác nhận đơn |

```text
app/
  Http/Controllers/{Auth, Shop, Admin}/
  Http/Middleware/
  Http/Requests/
  Models/
  Policies/
  Services/
  Jobs/
database/{migrations, seeders}/
resources/views/{auth, shop, admin, layouts}/
routes/web.php
```

### 6.4. Route chính

| Phương thức | URL | Controller | Middleware |
| --- | --- | --- | --- |
| GET, POST | `/register` | `Auth\RegisterController` | `guest` |
| GET, POST | `/login` | `Auth\LoginController` | `guest` |
| POST | `/logout` | `Auth\LoginController@logout` | `auth` |
| GET | `/cart` | `CartController@index` | `auth` |
| POST | `/cart/items` | `CartController@store` | `auth` |
| PATCH, DELETE | `/cart/items/{item}` | `CartController@update`, `@destroy` | `auth` |
| GET | `/checkout` | `CheckoutController@index` | `auth` |
| POST | `/checkout` | `CheckoutController@store` | `auth` |
| POST | `/orders/{order}/pay` | `CheckoutController@retry` (thanh toán lại) | `auth`, Policy |
| GET | `/orders/{order}` | `OrderController@show` | `auth`, Policy |
| GET | `/payment/momo/return` | `MomoController@return` | — |
| POST | `/payment/momo/ipn` | `MomoController@ipn` | miễn CSRF |

- **CSDL:** tạo bảng bằng migration, tiền dùng `DECIMAL(15,0)`, giữ hàng trong `DB::transaction()`.
- **Phân quyền:** dùng Gate và Policy trên các bảng ở mục 1.1. Nếu dùng gói `spatie/laravel-permission`, hãy thay `role_id` và các bảng quyền bằng bảng của gói.

### 6.5. Lộ trình triển khai

1. **Bản đầu:** đăng ký, đăng nhập, sản phẩm, tồn kho, giỏ hàng, thanh toán COD và MoMo test, phân quyền.
2. **Giai đoạn 2:** vận chuyển, serial và bảo hành.
3. **Giai đoạn 3:** đánh giá, đổi trả, báo cáo, tìm kiếm nâng cao, gợi ý sản phẩm.

Nếu cửa hàng bán máy có serial ngay từ ngày đầu, hãy đưa serial và bảo hành vào bản đầu.
