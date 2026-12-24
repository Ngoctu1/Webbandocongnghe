# Giỏ hàng và thanh toán (COD, MoMo test)

Mã nguồn các Service liên quan: [07-services-requests-policies.md](07-services-requests-policies.md). Giao diện: [09-trang-ban-hang.md](09-trang-ban-hang.md).

## 1. Tổng quan luồng

```mermaid
flowchart TD
    A["Trang sản phẩm"] -->|"Thêm vào giỏ"| L{"Đã đăng nhập?"}
    L -->|"Chưa"| LG["Đăng nhập / Đăng ký"] --> A
    L -->|"Rồi"| C["Giỏ hàng /gio-hang"]
    A -->|"Mua ngay"| L
    C -->|"Bấm Thanh toán"| K["Trang thanh toán /thanh-toan"]
    K -->|"Đặt hàng (COD)"| O1["Đơn: Chờ xác nhận"]
    K -->|"Đặt hàng (MoMo)"| O2["Đơn: Chờ thanh toán"]
    O2 --> M["Trang thanh toán MoMo test"]
    M -->|"Thành công"| R1["Đơn: Chờ xác nhận, Đã thanh toán"]
    M -->|"Hủy / lỗi"| R2["Đơn vẫn Chờ thanh toán, có nút Thanh toán lại"]
    R2 -->|"Quá 15 phút"| X["Đơn: Đã hủy, trả hàng về kho"]
```

## 2. Giỏ hàng

### Quy tắc

| Quy tắc | Chi tiết |
| --- | --- |
| Ai được dùng | Chỉ tài khoản vai trò `customer` đã đăng nhập |
| Một giỏ / khách | Tạo khi đăng ký; `CartService::getCart()` tạo lại nếu thiếu |
| Cộng dồn | Thêm cùng biến thể → cộng số lượng |
| Giới hạn | 1–10 mỗi dòng và không vượt `on_hand − reserved` |
| Giá | Không lưu trong giỏ, luôn lấy giá hiện tại của biến thể |
| Giữ hàng | Giỏ **không** giữ hàng; chỉ giữ khi đặt hàng |
| Dòng lỗi | Sản phẩm bị ẩn/xóa, hết hàng, vượt tồn → hiện cảnh báo đỏ, khóa nút Thanh toán |
| Biểu tượng giỏ | Header hiện tổng số món (View Composer) |

### Thao tác

| Thao tác | Route | Ghi chú |
| --- | --- | --- |
| Thêm | `POST /gio-hang` (`variant_id`, `quantity`, `buy_now?`) | `buy_now=1` → chuyển thẳng tới `/thanh-toan` |
| Đổi số lượng | `PATCH /gio-hang/{item}` | Nút − / + gửi form, hoặc fetch rồi cập nhật tổng |
| Xóa | `DELETE /gio-hang/{item}` | Có hộp xác nhận |

## 3. Trang thanh toán

`GET /thanh-toan` kiểm tra trước khi hiển thị:

1. Giỏ rỗng → về `/gio-hang` với thông báo "Giỏ hàng trống".
2. Có dòng lỗi → về `/gio-hang`.
3. Tính `subtotal`, `shipping_fee` (miễn phí từ 500.000đ, còn lại 30.000đ), `total`.
4. Nếu `total` ngoài hạn mức MoMo (1.000đ – 50.000.000đ) → lựa chọn MoMo bị vô hiệu kèm giải thích.

Dữ liệu gửi lên khi bấm **Đặt hàng** (`POST /thanh-toan`):

| Trường | Bắt buộc | Ghi chú |
| --- | --- | --- |
| `receiver_name` | ✅ | Điền sẵn từ địa chỉ mặc định hoặc họ tên tài khoản |
| `phone` | ✅ | |
| `province`, `ward`, `street` | ✅ | |
| `note` | | tối đa 500 ký tự |
| `payment_method` | ✅ | `cod` hoặc `momo` |
| `save_address` | | lưu vào sổ địa chỉ |

Nút **Đặt hàng** bị vô hiệu sau lần bấm đầu (tránh tạo 2 đơn), kết hợp `throttle:10,1` ở server.

## 4. Đặt hàng

```mermaid
sequenceDiagram
    actor K as Khách
    participant C as CheckoutController
    participant S as CheckoutService
    participant I as InventoryService
    participant DB as MySQL
    K->>C: POST /thanh-toan
    C->>C: CheckoutRequest kiểm tra dữ liệu
    C->>S: placeOrder(user, data)
    S->>DB: BEGIN, khóa giỏ
    S->>S: Tính lại giá từ product_variants
    loop từng dòng
        S->>I: reserve(variant, qty)
        I->>DB: UPDATE inventory SET reserved = reserved + qty WHERE on_hand - reserved >= qty
    end
    S->>DB: INSERT orders, order_items, order_status_logs
    S->>DB: DELETE cart_items, COMMIT
    S-->>C: Order
    alt COD
        C-->>K: Chuyển tới /don-hang/{code} "Đặt hàng thành công"
    else MoMo
        C->>C: MomoService::createPayment(order)
        C-->>K: Chuyển tới payUrl của MoMo
    end
```

Nếu một dòng không đủ hàng, toàn bộ transaction bị hủy, giỏ giữ nguyên, khách được đưa về giỏ với thông báo.

## 5. Thanh toán MoMo (môi trường test)

### 5.1. Cấu hình

`.env`:

```env
MOMO_ENDPOINT=https://test-payment.momo.vn
MOMO_PARTNER_CODE=MOMOBKUN20180529
MOMO_ACCESS_KEY=klm05TvNBzhg7h7j
MOMO_SECRET_KEY=at67qH6mk8w5Y1nAyMoYKMWACiEi2bsa
MOMO_REQUEST_TYPE=captureWallet
MOMO_REDIRECT_URL="${APP_URL}/payment/momo/return"
MOMO_IPN_URL="${APP_URL}/payment/momo/ipn"
```

`config/services.php`:

```php
'momo' => [
    'endpoint'     => env('MOMO_ENDPOINT', 'https://test-payment.momo.vn'),
    'partner_code' => env('MOMO_PARTNER_CODE'),
    'access_key'   => env('MOMO_ACCESS_KEY'),
    'secret_key'   => env('MOMO_SECRET_KEY'),
    'request_type' => env('MOMO_REQUEST_TYPE', 'captureWallet'),
    'redirect_url' => env('MOMO_REDIRECT_URL'),
    'ipn_url'      => env('MOMO_IPN_URL'),
    'min_amount'   => 1000,
    'max_amount'   => 50000000,
],
```

> [!IMPORTANT]
> Bộ khóa trên là khóa test công khai trong code mẫu của MoMo, có thể bị đổi. Nếu API trả lỗi xác thực, hãy đăng ký tài khoản test tại developers.momo.vn và thay khóa. Hạn mức số tiền cũng cần đối chiếu lại tài liệu MoMo.

| `MOMO_REQUEST_TYPE` | Cách trả tiền trên trang MoMo test |
| --- | --- |
| `captureWallet` | Quét QR bằng app **MoMo UAT** (bản test) |
| `payWithATM` | Nhập thẻ ATM nội địa test (thông tin thẻ ở mục "Test instructions" của developers.momo.vn) — tiện khi không cài được app test |

### 5.2. Luồng thanh toán

```mermaid
sequenceDiagram
    actor K as Khách
    participant W as Web Laravel
    participant M as MoMo test
    W->>W: Tạo payments (pending, gateway_order_id = mã đơn-timestamp)
    W->>M: POST /v2/gateway/api/create (ký HMAC-SHA256)
    M-->>W: resultCode = 0, payUrl
    W-->>K: Chuyển tới payUrl
    K->>M: Quét QR / nhập thẻ test
    M-->>K: Chuyển về redirectUrl kèm kết quả và chữ ký
    K->>W: GET /payment/momo/return?...
    W->>W: Kiểm tra chữ ký, số tiền, cập nhật payments + đơn
    W-->>K: Trang đơn hàng "Thanh toán thành công"
    M--)W: POST /payment/momo/ipn (chỉ khi server có URL công khai)
    W-->>M: HTTP 204
```

### 5.3. Chữ ký

| Lúc | Các trường ký (xếp theo bảng chữ cái, nối `key=value&...`) |
| --- | --- |
| Tạo thanh toán | `accessKey, amount, extraData, ipnUrl, orderId, orderInfo, partnerCode, redirectUrl, requestId, requestType` |
| Nhận kết quả (redirect, IPN) | `accessKey, amount, extraData, message, orderId, orderInfo, orderType, partnerCode, payType, requestId, responseTime, resultCode, transId` |
| Hỏi trạng thái (query) | `accessKey, orderId, partnerCode, requestId` |

Thuật toán: `hash_hmac('sha256', $rawString, MOMO_SECRET_KEY)`. So sánh bằng `hash_equals()`.

### 5.4. Quy tắc xử lý kết quả

1. Sai chữ ký → bỏ qua, ghi log cảnh báo.
2. Không tìm thấy `payments.gateway_order_id = orderId` → bỏ qua.
3. Payment đã `success` → không làm gì thêm (MoMo và trình duyệt có thể gửi nhiều lần).
4. `amount` khác `payments.amount` → bỏ qua, ghi log lỗi.
5. `resultCode = 0` → payment `success`, lưu `transId`; đơn `payment_status = paid`, `awaiting_payment → pending`.
6. `resultCode ≠ 0` → payment `failed`; đơn giữ `awaiting_payment`, khách có thể **Thanh toán lại** đến khi hết hạn.
7. Đơn đã bị hủy (quá hạn) mà tiền vẫn về → đánh dấu `paid`, ghi log để nhân viên hoàn tiền thủ công.

Mọi bước 2–7 chạy trong một transaction có `lockForUpdate()` trên dòng `payments`.

### 5.5. Chạy trên localhost (XAMPP)

- Trang redirect chạy bình thường vì trình duyệt của khách tự quay về `localhost`.
- IPN **không** tới được `localhost`. Hai cách:
  - Bỏ qua IPN: job `CancelExpiredOrders` gọi API query trước khi hủy, nên đơn đã trả tiền mà khách đóng trình duyệt vẫn được ghi nhận.
  - Dùng ngrok: `ngrok http 80`, rồi đặt `MOMO_IPN_URL=https://<id>.ngrok-free.app/MNMNC/Webbandocongnghe/public/payment/momo/ipn` (hoặc theo virtual host).
- `APP_URL` phải đúng địa chỉ đang chạy, ví dụ `http://localhost/MNMNC/Webbandocongnghe/public` hoặc `http://webbandocongnghe.test`.

### 5.6. Mã kết quả hay gặp

| resultCode | Ý nghĩa | Xử lý |
| --- | --- | --- |
| 0 | Thành công | Ghi nhận đã thanh toán |
| 1000 | Đang chờ người dùng xác nhận | Giữ `pending` |
| 1005 | URL/QR hết hạn | `failed`, cho thanh toán lại |
| 1006 | Người dùng từ chối/hủy | `failed`, cho thanh toán lại |
| 11, 13, 21... | Lỗi tham số, xác thực, số tiền | Kiểm tra cấu hình, ghi log |

Bảng đầy đủ: tài liệu "Result codes" trên developers.momo.vn.

## 6. Thanh toán COD

- Đặt hàng → đơn `pending`, payment COD `pending`.
- Nhân viên xử lý: `confirmed → packing → shipping → delivered`.
- Khi shipper thu tiền, nhân viên bấm **Đã thu tiền COD** → payment `success`, đơn `payment_status = paid`, sau đó chuyển `completed`.

## 7. Trạng thái đơn

```mermaid
stateDiagram-v2
    [*] --> awaiting_payment: Đặt hàng MoMo
    [*] --> pending: Đặt hàng COD
    awaiting_payment --> pending: MoMo thành công
    awaiting_payment --> cancelled: Quá 15 phút / khách hủy
    pending --> confirmed: Nhân viên xác nhận
    pending --> cancelled
    confirmed --> packing
    confirmed --> cancelled
    packing --> shipping: Đã gán đủ serial, xuất kho
    packing --> cancelled
    shipping --> delivered
    shipping --> returned: Giao thất bại
    delivered --> completed
    delivered --> returned
    completed --> [*]
    cancelled --> [*]
    returned --> [*]
```

| Chuyển sang | Tác dụng phụ |
| --- | --- |
| `cancelled` | Giảm `reserved`, trả serial về `in_stock`, payment `pending` → `failed` |
| `shipping` | Kiểm tra đủ serial; giảm `on_hand` và `reserved`; ghi `stock_movements` (ship) |
| `delivered` | Cập nhật `shipments`; (giai đoạn 2) kích hoạt bảo hành |
| `returned` | Không tự nhập lại kho; nhân viên kiểm tra máy rồi nhập lại bằng điều chỉnh kho |
