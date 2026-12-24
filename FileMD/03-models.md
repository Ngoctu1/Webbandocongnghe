# Models và Enums (Hệ thống 8 bảng)

Thư mục: `app/Models` (đúng 8 Model khớp 8 bảng) và `app/Enums` (5 Enum). Cấu trúc bảng xem [02-co-so-du-lieu.md](02-co-so-du-lieu.md).

## 1. Enums (`app/Enums`)

| Enum | Giá trị | Vai trò |
| --- | --- | --- |
| `RoleCode` | `customer`, `staff`, `manager` | Nhãn tiếng Việt và hàm `permissions()` trả danh sách mã quyền tương ứng |
| `OrderStatus` | `awaiting_payment`, `pending`, `confirmed`, `packing`, `shipping`, `delivered`, `completed`, `cancelled`, `returned` | Kiểm soát luồng trạng thái hợp lệ (`next()`, `canTransitionTo()`, `customerCancellable()`) |
| `PaymentMethod` | `cod`, `momo` | Phương thức thanh toán |
| `PaymentStatus` | `unpaid`, `paid`, `failed`, `refunded` | Trạng thái thanh toán trên `orders` |
| `PaymentRecordStatus` | `pending`, `success`, `failed` | Trạng thái từng lần giao dịch trong `payments` |

## 2. Danh sách 8 Model (`app/Models`)

| # | Model | Bảng | Quan hệ chính |
| --- | --- | --- | --- |
| 1 | `User` | `users` | `hasMany(CartItem)`, `hasMany(Order)`; cast `role => RoleCode`, `default_address => array` |
| 2 | `Category` | `categories` | `belongsTo(parent)`, `hasMany(children)`, `hasMany(products)` |
| 3 | `Product` | `products` | `belongsTo(Category)`, `hasMany(ProductVariant)`; cast `specs => array` |
| 4 | `ProductVariant` | `product_variants` | `belongsTo(Product)`; thuộc tính tính toán `final_price`, `discount_percent`, `available` (`on_hand - reserved`) |
| 5 | `CartItem` | `cart_items` | `belongsTo(User)`, `belongsTo(ProductVariant)`; kiểm tra hợp lệ `invalidReason()` |
| 6 | `Order` | `orders` | `belongsTo(User)`, `hasMany(OrderItem)`, `hasMany(Payment)`; cast `shipping_address => array`, `status_history => array` |
| 7 | `OrderItem` | `order_items` | `belongsTo(Order)`, `belongsTo(ProductVariant)` |
| 8 | `Payment` | `payments` | `belongsTo(Order)`; cast `raw_response => array` |

Lưu ý bảo mật trên Model:
- `User`: cột `role` **không** nằm trong `$fillable` để ngăn người dùng tự gửi `role=manager` khi đăng ký hoặc cập nhật hồ sơ.
- `ProductVariant`: cột `cost_price` nằm trong `$hidden` để không bao giờ lộ ra phía khách hàng.
