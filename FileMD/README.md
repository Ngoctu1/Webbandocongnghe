# Tài liệu hệ thống web bán đồ công nghệ

Laravel (MVC, Blade) · MySQL · Thanh toán COD và MoMo (môi trường test) · Cập nhật 24/12/2026

## Mục lục

| File | Nội dung |
| --- | --- |
| [00-danh-gia-va-nhat-ky-thay-doi.md](00-danh-gia-va-nhat-ky-thay-doi.md) | Đánh giá bản thiết kế gốc, các vấn đề và trạng thái xử lý, nhật ký thay đổi |
| [01-thiet-ke-tong-the.md](01-thiet-ke-tong-the.md) | Thiết kế tổng thể: CSDL tóm tắt, bảng phân quyền, đăng ký/đăng nhập, giỏ hàng, MoMo, kiến trúc, lộ trình |
| [02-co-so-du-lieu.md](02-co-so-du-lieu.md) | Thiết kế CSDL tinh gọn **8 bảng**, kiểu dữ liệu, khóa ngoại, sơ đồ ER |
| [03-models.md](03-models.md) | 5 Enums và 8 Models tương ứng với 8 bảng CSDL |
| [04-middleware-phan-quyen.md](04-middleware-phan-quyen.md) | Middleware, Gate theo bảng quyền, danh sách mã quyền, Policy |
| [05-routes.md](05-routes.md) | Toàn bộ route phía khách và quản trị, mẫu `routes/web.php` |
| [06-controllers.md](06-controllers.md) | Từng controller và phương thức: Auth, Shop, Account, Admin |
| [07-services-requests-policies.md](07-services-requests-policies.md) | Services (Cart, Checkout, Inventory, Order, Momo), Form Requests, Exceptions, Jobs |
| [08-gio-hang-thanh-toan.md](08-gio-hang-thanh-toan.md) | Luồng giỏ hàng → thanh toán, tích hợp MoMo test, trạng thái đơn |
| [09-trang-ban-hang.md](09-trang-ban-hang.md) | Các trang phía khách: bố cục, thành phần, hành vi |
| [10-trang-quan-tri.md](10-trang-quan-tri.md) | Các trang quản trị: sidebar, đơn hàng, sản phẩm, kho, khách hàng, báo cáo |
| [11-cai-dat-cau-hinh.md](11-cai-dat-cau-hinh.md) | Cài đặt trên XAMPP, `.env`, seeders, tài khoản mẫu, thứ tự xây dựng |
| [12-kiem-thu.md](12-kiem-thu.md) | Danh sách trường hợp kiểm thử |

> Khi các file có chỗ khác nhau, thứ tự ưu tiên là: **02** (CSDL), **03–08** (mã nguồn), rồi mới tới **01** (tổng thể).

## Phạm vi bản đầu

- Đăng ký (họ tên, email, SĐT, mật khẩu nhập 2 lần), đăng nhập bằng email.
- Xem, tìm, lọc sản phẩm theo danh mục, thương hiệu, giá.
- Giỏ hàng → Thanh toán → COD hoặc MoMo test; tự hủy đơn MoMo quá 15 phút.
- Tài khoản: hồ sơ, sổ địa chỉ, đơn hàng của tôi, hủy đơn, thanh toán lại.
- Quản trị: dashboard, đơn hàng, sản phẩm, danh mục, thương hiệu, kho, thanh toán, khách hàng, nhân viên, phân quyền, báo cáo, nhật ký.
- Không có mã giảm giá.

## Vai trò

| Vai trò | Mô tả |
| --- | --- |
| Khách vãng lai | Xem, tìm sản phẩm; đăng ký, đăng nhập |
| Người mua (`customer`) | Giỏ hàng, đặt hàng, thanh toán, quản lý tài khoản và đơn của mình |
| Nhân viên (`staff`) | Xử lý đơn, nhập kho, soạn nội dung sản phẩm |
| Quản lý (`manager`) | Toàn quyền: giá, danh mục, báo cáo, nhân viên, phân quyền |

## Quy ước

- Tất cả file `.md` của dự án lưu trong thư mục `FileMD`.
- Mỗi thay đổi thiết kế ghi thêm một dòng vào nhật ký trong [00-danh-gia-va-nhat-ky-thay-doi.md](00-danh-gia-va-nhat-ky-thay-doi.md).
