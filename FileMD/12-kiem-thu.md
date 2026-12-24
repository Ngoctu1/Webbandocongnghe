# Kiểm thử

Kiểm thử tự động dùng PHPUnit/Pest có sẵn trong Laravel (`php artisan test`), CSDL test riêng `webbandocongnghe_test` (khai báo trong `phpunit.xml`). Gọi MoMo được giả lập bằng `Http::fake()`.

## 1. Đăng ký, đăng nhập

| # | Trường hợp | Kết quả mong đợi |
| --- | --- | --- |
| A1 | Đăng ký đủ thông tin hợp lệ | Tạo user vai trò customer, có giỏ rỗng, đã đăng nhập, về trang chủ |
| A2 | Bỏ trống từng ô | Báo lỗi đúng ô |
| A3 | Email đã tồn tại | "Email đã được sử dụng" |
| A4 | SĐT đã tồn tại / sai định dạng (`12345`, `0123456789`) | Báo lỗi ô SĐT |
| A5 | Mật khẩu < 8 ký tự | Báo lỗi |
| A6 | Nhập lại mật khẩu không khớp | "Xác nhận mật khẩu không khớp" |
| A7 | Gửi thêm `role_id=3` trong form đăng ký | User vẫn là customer |
| A8 | Đăng nhập đúng | Khách về trang trước đó; nhân viên vào `/admin` |
| A9 | Đăng nhập sai mật khẩu | Thông báo chung, không lộ email có tồn tại hay không |
| A10 | Sai 6 lần trong 1 phút | Bị chặn, báo thời gian chờ |
| A11 | Tài khoản bị khóa | Không đăng nhập được; đang đăng nhập thì bị đăng xuất ở request kế tiếp |
| A12 | Đăng xuất | Session bị hủy, quay về trang chủ |

## 2. Giỏ hàng

| # | Trường hợp | Kết quả mong đợi |
| --- | --- | --- |
| C1 | Chưa đăng nhập bấm Thêm vào giỏ | Chuyển tới đăng nhập, xong quay lại sản phẩm |
| C2 | Thêm biến thể còn hàng | Có dòng mới, số trên biểu tượng giỏ tăng |
| C3 | Thêm lại cùng biến thể | Cộng dồn số lượng |
| C4 | Thêm vượt số có thể bán | Báo "Chỉ còn N sản phẩm", giỏ không đổi |
| C5 | Sửa số lượng 0, -1, 11, "abc" | Bị từ chối |
| C6 | Sửa/xóa dòng giỏ của người khác (đổi id trên URL) | 403 |
| C7 | Sản phẩm bị ẩn sau khi đã vào giỏ | Dòng hiện cảnh báo, không bấm được Thanh toán |
| C8 | Nhân viên truy cập `/gio-hang` | 403 |
| C9 | Mua ngay | Thêm vào giỏ rồi chuyển tới `/thanh-toan` |

## 3. Đặt hàng

| # | Trường hợp | Kết quả mong đợi |
| --- | --- | --- |
| O1 | Giỏ rỗng vào `/thanh-toan` | Về giỏ, báo "Giỏ hàng trống" |
| O2 | Đặt COD hợp lệ | Đơn `pending`, `unpaid`; `reserved` tăng; giỏ rỗng; có log trạng thái; payment COD `pending` |
| O3 | Sửa giá trong HTML/request trước khi gửi | Tổng tiền vẫn theo giá server |
| O4 | Hai khách cùng đặt món cuối cùng | Chỉ một đơn thành công, người còn lại báo hết hàng; `reserved` không vượt `on_hand` |
| O5 | Bấm Đặt hàng 2 lần liên tiếp | Chỉ tạo 1 đơn (giỏ đã rỗng ở lần 2) |
| O6 | Đơn trên 50.000.000đ chọn MoMo | Bị từ chối, yêu cầu chọn COD |
| O7 | Phí giao: tạm tính 499.000đ và 500.000đ | 30.000đ và miễn phí |
| O8 | Thiếu thông tin nhận hàng | Báo lỗi, giỏ giữ nguyên |

## 4. MoMo

| # | Trường hợp | Kết quả mong đợi |
| --- | --- | --- |
| M1 | Đặt hàng MoMo | Đơn `awaiting_payment`, `expires_at` = +15 phút, payment `pending`, chuyển tới `payUrl` |
| M2 | Thanh toán thành công trên MoMo test | Quay về trang đơn: "Thanh toán thành công"; payment `success` có `transaction_id`; đơn `pending` + `paid` |
| M3 | Bấm hủy trên trang MoMo | Payment `failed`; đơn vẫn `awaiting_payment`; có nút Thanh toán lại |
| M4 | Thanh toán lại | Tạo payment mới với `gateway_order_id` mới; thành công thì đơn `paid` |
| M5 | Tải lại trang redirect nhiều lần | Không đổi gì thêm, không ghi log trạng thái trùng |
| M6 | Sửa `amount` hoặc `resultCode` trên URL redirect | Sai chữ ký → báo không hợp lệ, không cập nhật |
| M7 | IPN gửi sau redirect (đã xử lý) | Trả 204, không cập nhật lại |
| M8 | Không thanh toán, chờ quá 15 phút | Job hỏi MoMo; chưa trả → đơn `cancelled`, `reserved` giảm |
| M9 | Trả tiền xong rồi đóng trình duyệt, không có IPN | Job hỏi MoMo thấy `resultCode = 0` → đơn `paid`, không bị hủy |
| M10 | MoMo không phản hồi (giả lập timeout) | Báo "Không kết nối được MoMo", đơn vẫn chờ thanh toán |
| M11 | Khóa sai trong `.env` | API trả lỗi, payment `failed` có `message`, hiển thị lỗi thân thiện |

Ví dụ test tự động:

```php
it('ghi nhận thanh toán MoMo thành công một lần duy nhất', function () {
    $order = Order::factory()->awaitingMomo()->create(['total' => 100000]);
    $payment = $order->payments()->create([
        'method' => 'momo', 'amount' => 100000, 'status' => 'pending',
        'gateway_order_id' => $order->code.'-1', 'request_id' => 'r1',
    ]);
    $data = momoResult($payment, resultCode: 0, transId: '123');   // helper tạo dữ liệu có chữ ký đúng

    $this->get(route('momo.return', $data))->assertRedirect(route('orders.show', $order));
    $this->get(route('momo.return', $data));                        // lần 2

    expect($payment->fresh()->status->value)->toBe('success')
        ->and($order->fresh()->status)->toBe(OrderStatus::Pending)
        ->and($order->statusLogs()->where('to_status', 'pending')->count())->toBe(1);
});
```

## 5. Quản trị và phân quyền

| # | Trường hợp | Kết quả mong đợi |
| --- | --- | --- |
| P1 | Khách vào `/admin` | 403 |
| P2 | Nhân viên tạo sản phẩm | Sản phẩm ở trạng thái Ẩn |
| P3 | Nhân viên gửi trường `price` khi sửa biến thể | Giá không đổi |
| P4 | Nhân viên không thấy giá vốn ở sản phẩm và phiếu nhập | Đúng |
| P5 | Nhân viên gọi thẳng URL đổi trạng thái sản phẩm, điều chỉnh tồn, báo cáo, nhân viên | 403 |
| P6 | Quản lý bật Đang bán cho sản phẩm chưa có giá | Bị từ chối |
| P7 | Chuyển trạng thái sai luật (Chờ xác nhận → Đang giao) | Báo lỗi |
| P8 | Giao hàng khi chưa gán đủ serial | Báo lỗi |
| P9 | Chuyển sang Đang giao | `on_hand` và `reserved` cùng giảm, có `stock_movements` loại ship |
| P10 | Hủy đơn đang đóng gói đã gán serial | Serial về `in_stock`, `reserved` giảm |
| P11 | Nhập kho 3 máy `track_serial` với 2 serial | Báo lỗi |
| P12 | Đổi giá biến thể | Có dòng `audit_logs` `price_changed` |
| P13 | Quản lý tự hạ quyền hoặc tự khóa mình | Bị chặn |
| P14 | Hoàn tất đơn COD chưa thu tiền | Bị chặn |

## 6. Bảo mật chung

| # | Kiểm tra |
| --- | --- |
| S1 | Mọi form POST/PUT/PATCH/DELETE có `@csrf`; chỉ IPN được miễn |
| S2 | Xem đơn của người khác qua `/don-hang/{code}` → 403 |
| S3 | Nội dung người dùng nhập (tên, ghi chú) hiển thị bằng `{{ }}`, không dùng `{!! !!}` |
| S4 | `cost_price`, `password`, `remember_token` không xuất hiện trong HTML/JSON phía khách |
| S5 | `.env` không đưa lên Git; `APP_DEBUG=false` khi triển khai |
| S6 | Upload ảnh chỉ nhận `jpg, jpeg, png, webp`, tối đa 2 MB |
