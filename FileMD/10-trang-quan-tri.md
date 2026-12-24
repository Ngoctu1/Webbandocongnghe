# Trang quản trị (`/admin`)

Dành cho vai trò `staff` (nhân viên) và `manager` (quản lý). Mọi route nằm trong nhóm middleware `auth, active, role:staff,manager, can:dashboard.view`; mỗi trang kiểm tra thêm mã quyền riêng (xem [04-middleware-phan-quyen.md](04-middleware-phan-quyen.md)). Menu chỉ hiện mục mà người dùng có quyền (`@can`), nhưng quyền vẫn luôn được kiểm tra ở server.

## 1. Cấu trúc view

```text
resources/views/admin/
  layouts/app.blade.php         # sidebar trái, thanh trên (tên, vai trò, đăng xuất), breadcrumb
  dashboard.blade.php
  products/   index, create, edit (gồm phần biến thể và ảnh)
  categories/ index, form
  brands/     index, form
  inventory/  index, receive, adjust, movements
  orders/     index, show
  payments/   index
  customers/  index, show
  staff/      index, form
  roles/      permissions
  reports/    index
  audit-logs/ index
```

## 2. Sidebar

| Mục | Trang con | Quyền | NV | QL |
| --- | --- | --- | --- | --- |
| Tổng quan | Dashboard | `dashboard.view` | ✅ | ✅ |
| Đơn hàng | Danh sách, chi tiết | `order.view` | ✅ | ✅ |
| Sản phẩm | Sản phẩm | `product.update` | ✅ | ✅ |
| | Danh mục | `category.manage` | | ✅ |
| | Thương hiệu | `brand.manage` | | ✅ |
| Kho hàng | Tồn kho, Nhập kho, Lịch sử | `inventory.receive` | ✅ | ✅ |
| | Điều chỉnh tồn | `inventory.adjust` | | ✅ |
| Thanh toán | Giao dịch | `payment.view` | ✅ | ✅ |
| Khách hàng | Danh sách | `customer.view` | ✅ | ✅ |
| Báo cáo | Doanh thu | `report.view` | | ✅ |
| Hệ thống | Nhân viên, Phân quyền | `staff.manage` | | ✅ |
| | Nhật ký thao tác | `audit.view` | | ✅ |
| Giai đoạn 2–3 | Đánh giá, Bảo hành, Đổi trả | `review.moderate`, `warranty.handle`, `return.approve` | | |

## 3. Chi tiết từng trang

### 3.1. Dashboard

| Khối | Nội dung | Quyền |
| --- | --- | --- |
| Thẻ số liệu | Đơn chờ xác nhận, đơn đang đóng gói, đơn đang giao, đơn chờ thanh toán | mọi nhân viên |
| Doanh thu | Hôm nay, tháng này (đơn đã thanh toán hoặc hoàn tất); biểu đồ 7 ngày | `report.view` |
| Đơn mới | 10 đơn mới nhất: mã, khách, tổng, trạng thái, link | mọi nhân viên |
| Sắp hết hàng | Biến thể có thể bán ≤ 5: SKU, tên, tồn, link nhập kho | `inventory.receive` |

### 3.2. Đơn hàng

**Danh sách** (`/admin/orders`)

| Thành phần | Chi tiết |
| --- | --- |
| Tab trạng thái | Tất cả, Chờ thanh toán, Chờ xác nhận, Đã xác nhận, Đóng gói, Đang giao, Đã giao, Hoàn tất, Đã hủy, Hoàn trả (kèm số lượng) |
| Bộ lọc | Mã đơn, SĐT/email khách, phương thức (COD/MoMo), trạng thái thanh toán, từ ngày – đến ngày |
| Cột | Mã đơn, ngày đặt, khách hàng, SĐT, tổng tiền, thanh toán (phương thức + badge), trạng thái, thao tác |

**Chi tiết** (`/admin/orders/{order}`)

```text
Đơn DH261224000123                          [Chờ xác nhận]   [Xác nhận] [Hủy đơn]
┌─ Khách hàng ───────────┐ ┌─ Giao tới ─────────────┐ ┌─ Thanh toán ──────────────┐
│ Nguyễn Văn A           │ │ Nguyễn Văn A 0912...   │ │ MoMo · Đã thanh toán      │
│ a@gmail.com 0912...    │ │ 12 Lê Lợi, P. Bến Thành│ │ Mã GD 4088xxxxxx          │
└────────────────────────┘ └────────────────────────┘ └───────────────────────────┘
Sản phẩm: SKU | Tên | Phiên bản | Đơn giá | SL | Thành tiền | Serial
Tạm tính / Phí giao / Tổng cộng
Lịch sử trạng thái: thời gian | từ → sang | người thực hiện | ghi chú
Giao dịch thanh toán: các lần thanh toán, result_code, message
```

Hành động theo trạng thái (chỉ hiện nút hợp lệ theo `OrderStatus::next()`):

| Trạng thái hiện tại | Nút | Ghi chú |
| --- | --- | --- |
| Chờ thanh toán | Hủy đơn | Thường để job tự hủy |
| Chờ xác nhận | Xác nhận, Hủy đơn | Gọi điện xác nhận với khách nếu COD |
| Đã xác nhận | Bắt đầu đóng gói, Hủy đơn | |
| Đóng gói | Gán serial, Giao hàng, Hủy đơn | Form gán serial: mỗi dòng `track_serial` có N ô chọn serial `in_stock` đúng biến thể. Nút Giao hàng mở form nhập đơn vị vận chuyển + mã vận đơn → chuyển `shipping`, xuất kho |
| Đang giao | Đã giao, Giao thất bại (hoàn trả) | |
| Đã giao | Đã thu tiền COD (nếu COD chưa thu), Hoàn tất, Hoàn trả | Không cho Hoàn tất khi COD chưa thu tiền |

Mỗi lần chuyển trạng thái có ô ghi chú tùy chọn, được lưu vào `order_status_logs`.

### 3.3. Sản phẩm

**Danh sách** (`/admin/products`): tìm theo tên/SKU, lọc danh mục, thương hiệu, trạng thái (Đang bán/Ẩn). Cột: ảnh, tên, danh mục, thương hiệu, số biến thể, khoảng giá, tổng tồn, trạng thái, thao tác.

**Thêm/Sửa** (`/admin/products/create`, `/admin/products/{id}/edit`)

| Phần | Trường | Quyền |
| --- | --- | --- |
| Thông tin chung | Tên, danh mục, thương hiệu, số tháng bảo hành, mô tả (textarea hoặc trình soạn thảo) | `product.create` / `product.update` |
| Thông số | Bảng cặp "Tên thông số – Giá trị", thêm/xóa dòng; lưu vào `specs` JSON | như trên |
| Biến thể | Bảng: SKU, màu, cấu hình, giá niêm yết, giá bán, giá vốn, quản lý serial, tồn kho (chỉ đọc); thêm/sửa/xóa | Giá niêm yết, giá bán: `product.price`; giá vốn: `product.cost_view` |
| Ảnh | Upload nhiều ảnh, chọn biến thể cho ảnh, kéo sắp xếp, xóa | `product.update` |
| Trạng thái | Công tắc Đang bán/Ẩn | `product.price` |

Quy trình giữa nhân viên và quản lý:

1. Nhân viên tạo sản phẩm, biến thể (không có giá), ảnh. Sản phẩm ở trạng thái **Ẩn**.
2. Quản lý vào sửa, nhập giá cho biến thể, bật **Đang bán**.
3. Không bật được Đang bán nếu chưa có biến thể nào có giá > 0.

Với người không có quyền giá: các ô giá hiển thị chỉ đọc (hoặc ẩn với giá vốn), và server bỏ các trường đó khỏi dữ liệu nhận được.

### 3.4. Danh mục, thương hiệu

- **Danh mục:** dạng cây (thụt lề theo cấp), cột tên, slug, danh mục cha, thứ tự, số sản phẩm. Form: tên, slug (tự sinh, sửa được), danh mục cha, thứ tự.
- **Thương hiệu:** tên, slug, logo (upload), số sản phẩm.
- Không xóa được nếu còn sản phẩm; báo lỗi rõ ràng.

### 3.5. Kho hàng

| Trang | Nội dung |
| --- | --- |
| Tồn kho | SKU, sản phẩm, phiên bản, tồn thực (`on_hand`), đang giữ (`reserved`), có thể bán; lọc "sắp hết", "hết hàng"; nút Nhập thêm |
| Nhập kho | Form nhiều dòng: tìm biến thể theo SKU/tên, số lượng, giá vốn (chỉ hiện với `product.cost_view`), ô serial (mỗi dòng một serial, chỉ hiện khi biến thể `track_serial`), ghi chú. Kiểm tra số serial = số lượng và không trùng |
| Điều chỉnh tồn | Chọn biến thể, số lượng tăng/giảm, lý do bắt buộc (kiểm kê, hư hỏng, hàng hoàn về đã kiểm tra…). Không cho giảm xuống dưới số đang giữ |
| Lịch sử | `stock_movements`: thời gian, SKU, loại, số lượng (+/−), tham chiếu (link đơn hàng), người thực hiện, ghi chú; lọc theo loại, ngày, SKU |

### 3.6. Thanh toán

Danh sách `payments`: thời gian, mã đơn (link), phương thức, số tiền, trạng thái, mã giao dịch MoMo, `result_code`, thông báo. Nút "Xem dữ liệu" mở modal hiển thị `raw_response`. Lọc theo phương thức, trạng thái, ngày. Dùng để đối soát với trang quản lý của MoMo.

### 3.7. Khách hàng

- **Danh sách:** họ tên, email, SĐT, ngày đăng ký, số đơn, tổng chi tiêu, trạng thái; tìm kiếm.
- **Chi tiết:** thông tin, sổ địa chỉ, danh sách đơn hàng.
- Nút **Khóa / Mở khóa** (`customer.lock`): khách bị khóa sẽ bị đăng xuất ở lần truy cập kế tiếp.

### 3.8. Nhân viên và phân quyền (quản lý)

- **Nhân viên:** danh sách tài khoản vai trò `staff`, `manager`. Form: họ tên, email, SĐT, vai trò, mật khẩu (khi tạo), trạng thái. Không được hạ vai trò, khóa hoặc xóa chính mình.
- **Phân quyền:** bảng checkbox mã quyền × vai trò (`staff`, `manager`). Vai trò `manager` luôn giữ `staff.manage` để tránh mất quyền quản trị.

### 3.9. Báo cáo (quản lý)

| Báo cáo | Nội dung |
| --- | --- |
| Doanh thu | Theo ngày/tháng trong khoảng chọn: số đơn, doanh thu (tổng `total` của đơn đã thanh toán hoặc hoàn tất), biểu đồ cột |
| Sản phẩm bán chạy | Top 10 theo số lượng và theo doanh thu |
| Lợi nhuận gộp ước tính | Doanh thu − Σ(số lượng × `cost_price` hiện tại); ghi rõ là ước tính |
| Theo phương thức | Tỷ lệ COD / MoMo |

Có nút xuất CSV.

### 3.10. Nhật ký thao tác (quản lý)

Danh sách `audit_logs`: thời gian, người thao tác, hành động, đối tượng (Model + id), IP; nút xem so sánh `old_data` / `new_data`. Lọc theo người, đối tượng, hành động, ngày.

## 4. Thành phần giao diện dùng chung

| Thành phần | Mô tả |
| --- | --- |
| Bảng dữ liệu | Tiêu đề cột, phân trang 20, giữ tham số lọc |
| Badge trạng thái | Màu theo trạng thái: xám (chờ thanh toán), vàng (chờ xác nhận), xanh dương (đang xử lý, đang giao), xanh lá (đã giao, hoàn tất, đã thanh toán), đỏ (đã hủy, thất bại) |
| Hộp xác nhận | Cho hành động xóa, hủy đơn, khóa tài khoản |
| Thông báo | Toast góc phải cho `session('success')` và lỗi |
| Form | Lỗi hiển thị dưới ô, giữ dữ liệu cũ khi lỗi |
