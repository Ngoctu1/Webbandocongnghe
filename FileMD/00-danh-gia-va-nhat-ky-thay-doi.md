# Đánh giá thiết kế ban đầu và nhật ký thay đổi

File gốc: `e:\Download\Thiết kế hệ thống web bán đồ công nghệ.md`. Bản hiện hành: [01-thiet-ke-tong-the.md](01-thiet-ke-tong-the.md).

## 1. Điểm mạnh của bản gốc

- Tách `products` và `product_variants`: giá và SKU nằm ở biến thể.
- Lưu lại tên, giá và địa chỉ tại thời điểm mua trong `order_items` và `orders.shipping_address`.
- Tách `on_hand` và `reserved` trong tồn kho, có `stock_movements` làm sổ cái.
- Quản lý serial/IMEI và bảo hành theo từng máy.
- Có `order_status_logs` và `audit_logs` để truy vết.
- Đã tính trước các rủi ro: bán vượt tồn, cổng thanh toán gọi lại nhiều lần, sửa giá từ trình duyệt.

## 2. Vấn đề đã phát hiện

### Lỗi logic

| # | Vấn đề | Trạng thái |
| --- | --- | --- |
| 1 | Nhân viên được thêm sản phẩm nhưng không được đổi giá, mà giá nằm ở biến thể | **Đã xử lý:** nhân viên tạo sản phẩm ở trạng thái ẩn, quản lý đặt giá rồi hiển thị (xem [10-trang-quan-tri.md](10-trang-quan-tri.md)) |
| 2 | Nhân viên được nhập kho nhưng không được xem giá vốn | **Đã xử lý:** ô giá vốn trong phiếu nhập chỉ hiện với quyền `product.cost_view` |
| 3 | "Hủy trước khi giao" chưa rõ | **Đã xử lý:** khách chỉ hủy được khi đơn ở `awaiting_payment`, `pending`, `confirmed` |
| 4 | Thiếu bảng phiếu nhập, nhà cung cấp | Chưa áp dụng, nhập kho ghi thẳng vào `stock_movements` |
| 5 | Giá vốn bị ghi đè làm sai báo cáo lợi nhuận | Chưa áp dụng |
| 6 | Phụ kiện không serial không bảo hành được | Chưa áp dụng |
| 7 | Mã giảm giá thiếu giới hạn theo khách | **Không còn:** đã bỏ mã giảm giá |
| 8 | Hoàn tiền một phần thiếu dữ liệu | Một phần: đã thêm `line_total` vào `order_items` |

### Nên cải thiện

| # | Vấn đề | Trạng thái |
| --- | --- | --- |
| 9 | Lọc theo cấu hình khó vì `config` là chữ tự do | Chưa áp dụng |
| 10 | Trạng thái đơn trộn với trạng thái thanh toán | **Đã xử lý:** thêm `payment_method`, `payment_status`, trạng thái `awaiting_payment` |
| 11 | Gọi `orders` là "hóa đơn" chưa đúng với hóa đơn điện tử | **Đã xử lý:** đổi tên gọi thành "đơn hàng" |
| 12 | Địa chỉ nên lưu mã hành chính cho API vận chuyển | Chưa áp dụng |
| 13 | Khách vãng lai không có giỏ hàng | Giữ nguyên: bắt buộc đăng nhập mới dùng giỏ |
| 14 | Chưa có soft delete, chưa ghi rõ hành vi xóa khóa ngoại | **Đã xử lý:** xem [02-co-so-du-lieu.md](02-co-so-du-lieu.md) |
| 15 | Mất lịch sử serial khi bán lại | Chưa áp dụng |
| 16 | `users` thiếu cột cho 2FA | **Không còn:** bỏ 2FA cho đơn giản |

## 3. Nhật ký thay đổi

| Ngày | Thay đổi |
| --- | --- |
| 24/12/2026 | Đánh giá bản gốc, liệt kê các vấn đề ở mục 2 |
| 24/12/2026 | Bỏ mã giảm giá: xóa `coupons`, `orders.coupon_id`, `orders.discount`, quyền và rủi ro liên quan |
| 24/12/2026 | Đăng ký gồm họ tên, email, số điện thoại, mật khẩu nhập 2 lần; đăng nhập bằng email |
| 24/12/2026 | Luồng giỏ hàng → Thanh toán → COD hoặc MoMo test; thêm bảng `payments` chi tiết, trạng thái `awaiting_payment`, job hủy đơn quá 15 phút |
| 24/12/2026 | Tự viết controller đăng ký và đăng nhập thay cho Laravel Breeze |
| 24/12/2026 | Tách tài liệu thành nhiều file trong thư mục `FileMD` |
| 24/12/2026 | **Tinh gọn CSDL từ 22 bảng xuống còn đúng 8 bảng nghiệp vụ** (`users`, `categories`, `products`, `product_variants`, `cart_items`, `orders`, `order_items`, `payments`), dùng `SESSION_DRIVER=file` và `CACHE_STORE=file` để không sinh bảng hệ thống thừa |
| 24/12/2026 | Hoàn thiện toàn bộ mã nguồn Laravel MVC (Auth, Shop, Giỏ hàng, COD & MoMo Test, Admin) |
| 24/12/2026 | Tải bộ ảnh thật cho toàn bộ 13 sản phẩm & 3 banner lưu vào `public/images/`, cập nhật đường dẫn ảnh vào CSDL (`products.thumbnail`), hỗ trợ Admin vừa upload file vừa dán link ảnh URL, và thiết kế **Banner Slide 3 chạy tự động chủ đề Giáng Sinh** trên trang chủ |
| 24/12/2026 | Cập nhật Footer và thông tin liên hệ cửa hàng thành địa chỉ Trường Đại học Xây dựng Hà Nội (HUCE — 55 Giải Phóng, Đồng Tâm, Hai Bà Trưng, Hà Nội) và số điện thoại `1900 1234` |
