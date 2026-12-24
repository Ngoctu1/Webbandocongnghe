# Controllers

Thư mục `app/Http/Controllers`. Nguyên tắc: controller chỉ nhận request, gọi Form Request để kiểm tra, gọi Service để xử lý nghiệp vụ, rồi trả view hoặc redirect. Nghiệp vụ nhiều bước nằm ở Service (xem [07-services-requests-policies.md](07-services-requests-policies.md)).

```text
app/Http/Controllers/
  Controller.php
  Auth/      RegisterController, LoginController
  Shop/      HomeController, ProductController, CartController, CheckoutController,
             MomoController, WarrantyController
  Account/   ProfileController, AddressController, OrderController
  Admin/     DashboardController, ProductController, VariantController, ProductImageController,
             CategoryController, BrandController, InventoryController, OrderController,
             PaymentController, CustomerController, StaffController, RoleController,
             ReportController, AuditLogController
```

## 1. Auth

### `Auth\RegisterController`

| Method | Việc làm | Trả về |
| --- | --- | --- |
| `create()` | Hiển thị form đăng ký | `auth.register` |
| `store(RegisterRequest $r)` | Tạo user (role customer), tạo giỏ rỗng, đăng nhập | redirect `home` + thông báo "Đăng ký thành công" |

```php
public function store(RegisterRequest $request)
{
    $user = DB::transaction(function () use ($request) {
        $user = new User($request->safe()->only(['full_name', 'email', 'phone', 'password']));
        $user->role_id = Role::where('code', 'customer')->value('id');
        $user->status  = 1;
        $user->save();                       // password tự băm nhờ cast 'hashed'
        $user->cart()->create();
        return $user;
    });

    Auth::login($user);
    $request->session()->regenerate();
    return redirect()->route('home')->with('success', 'Đăng ký thành công.');
}
```

### `Auth\LoginController`

| Method | Việc làm | Trả về |
| --- | --- | --- |
| `create()` | Hiển thị form đăng nhập | `auth.login` |
| `store(LoginRequest $r)` | Giới hạn 5 lần sai/phút, `Auth::attempt` với `status = 1`, tạo lại session | Nhân viên → `admin.dashboard`; khách → `redirect()->intended(route('home'))` |
| `destroy(Request $r)` | Đăng xuất, hủy session, tạo lại CSRF token | redirect `home` |

```php
public function store(LoginRequest $request)
{
    $key = Str::lower($request->email).'|'.$request->ip();
    if (RateLimiter::tooManyAttempts($key, 5)) {
        $s = RateLimiter::availableIn($key);
        throw ValidationException::withMessages(['email' => "Bạn thử quá nhiều lần. Thử lại sau {$s} giây."]);
    }

    $ok = Auth::attempt(
        ['email' => $request->email, 'password' => $request->password, 'status' => 1],
        $request->boolean('remember')
    );

    if (! $ok) {
        RateLimiter::hit($key, 60);
        throw ValidationException::withMessages(['email' => 'Email hoặc mật khẩu không đúng.']);
    }

    RateLimiter::clear($key);
    $request->session()->regenerate();

    return $request->user()->isStaff()
        ? redirect()->route('admin.dashboard')
        : redirect()->intended(route('home'));
}
```

## 2. Shop

### `Shop\HomeController`

| Method | Việc làm | View |
| --- | --- | --- |
| `index()` | Lấy banner, danh mục cấp 1, sản phẩm mới, sản phẩm đang giảm giá (8 mỗi nhóm, chỉ `status = 1`) | `shop.home` |

### `Shop\ProductController`

| Method | Việc làm | View |
| --- | --- | --- |
| `index(Request $r)` | Tìm theo từ khóa (`q`, FULLTEXT), lọc `brand[]`, `min_price`, `max_price`, sắp xếp `sort` (mới nhất, giá tăng, giá giảm); phân trang 20 | `shop.products.index` |
| `category(Category $c, Request $r)` | Như `index` nhưng giới hạn trong danh mục và các danh mục con | `shop.products.index` |
| `show(Product $p)` | 404 nếu `status = 0`; nạp `variants.inventory`, `images`, `brand`, `category`; sản phẩm cùng danh mục | `shop.products.show` |

### `Shop\CartController`

Dùng `CartService`. Mọi thao tác chỉ trên giỏ của `auth()->user()`.

| Method | Việc làm | Trả về |
| --- | --- | --- |
| `index()` | Lấy giỏ, nạp `items.variant.product.images`, `items.variant.inventory`; đánh dấu dòng hết hàng/ẩn | `shop.cart.index` |
| `store(AddToCartRequest $r)` | `CartService::add($user, $variantId, $qty)`; vượt tồn → báo lỗi | `back()` + "Đã thêm vào giỏ"; nếu có `buy_now=1` → `checkout.index` |
| `update(UpdateCartItemRequest $r, CartItem $item)` | Policy; `CartService::updateQuantity` | `back()` |
| `destroy(CartItem $item)` | Policy; xóa dòng | `back()` |

### `Shop\CheckoutController`

| Method | Việc làm | Trả về |
| --- | --- | --- |
| `index()` | Giỏ rỗng hoặc có dòng lỗi → về giỏ; lấy địa chỉ mặc định, tính phí ship, kiểm tra tổng ≤ giới hạn MoMo | `shop.checkout.index` |
| `store(CheckoutRequest $r)` | `CheckoutService::placeOrder()`; COD → trang đơn; MoMo → `MomoService::createPayment()` rồi `redirect()->away($payUrl)` | xem dưới |

```php
public function store(CheckoutRequest $request, CheckoutService $checkout, MomoService $momo)
{
    try {
        $order = $checkout->placeOrder($request->user(), $request->validated());
    } catch (OutOfStockException $e) {
        return redirect()->route('cart.index')->withErrors(['cart' => $e->getMessage()]);
    }

    if ($order->payment_method === PaymentMethod::Cod) {
        return redirect()->route('orders.show', $order)->with('success', 'Đặt hàng thành công.');
    }

    try {
        $payUrl = $momo->createPayment($order);
        return redirect()->away($payUrl);
    } catch (MomoException $e) {
        return redirect()->route('orders.show', $order)
            ->withErrors(['payment' => 'Không kết nối được MoMo. Bạn có thể bấm "Thanh toán lại".']);
    }
}
```

### `Shop\MomoController`

| Method | Việc làm | Trả về |
| --- | --- | --- |
| `return(Request $r)` | `$payment = MomoService::handleResult($r->query())` | `$payment` null → `orders.index` + lỗi; ngược lại redirect `orders.show` của `$payment->order` + thông báo thành công/thất bại |
| `ipn(Request $r)` | `MomoService::handleResult($r->json()->all())` (MoMo gửi JSON) | `response()->noContent()` (HTTP 204) |

Chữ ký sai → `return` báo "Kết quả thanh toán không hợp lệ", `ipn` vẫn trả 204 nhưng ghi log cảnh báo.

### `Shop\WarrantyController` (giai đoạn 2)

| Method | Việc làm | View |
| --- | --- | --- |
| `lookup(Request $r)` | Tra theo `serial` (số serial/IMEI): sản phẩm, ngày bắt đầu, ngày hết hạn | `shop.warranty.lookup` |

## 3. Account

### `Account\ProfileController`

| Method | Việc làm |
| --- | --- |
| `edit()` | Form họ tên, email, số điện thoại; form đổi mật khẩu |
| `update(UpdateProfileRequest $r)` | Cập nhật `full_name`, `email`, `phone` (unique bỏ qua chính mình) |
| `updatePassword(UpdatePasswordRequest $r)` | Kiểm tra `current_password`, mật khẩu mới `confirmed`, lưu |

### `Account\AddressController`

| Method | Việc làm |
| --- | --- |
| `index()` | Danh sách địa chỉ + form thêm |
| `store(AddressRequest $r)` | Thêm; nếu `is_default` thì bỏ mặc định ở các địa chỉ khác (hoặc là địa chỉ đầu tiên) |
| `update(AddressRequest $r, Address $a)` | Policy; sửa |
| `destroy(Address $a)` | Policy; xóa |

### `Account\OrderController`

| Method | Việc làm | View / Trả về |
| --- | --- | --- |
| `index(Request $r)` | Đơn của tôi, lọc theo trạng thái (tab), phân trang 10 | `account.orders.index` |
| `show(Order $o)` | Policy `view`; nạp `items`, `payments`, `statusLogs`, `shipments` | `account.orders.show` |
| `cancel(Order $o)` | Policy `cancel`; `OrderService::cancel($o, $user, 'Khách hủy')` | `back()` |
| `pay(Order $o)` | Policy `pay`; `MomoService::createPayment($o)` | `redirect()->away($payUrl)` |

## 4. Admin

Mọi controller dưới đây nằm trong nhóm route `/admin` (xem [05-routes.md](05-routes.md)). Danh sách đều có tìm kiếm, lọc, phân trang 20.

### `Admin\DashboardController`

| Method | Việc làm |
| --- | --- |
| `index()` | Số đơn hôm nay theo trạng thái, doanh thu hôm nay/tháng (đơn `paid` hoặc `completed`; chỉ hiện với `report.view`), 10 đơn mới nhất, biến thể sắp hết hàng (có thể bán ≤ 5) |

### `Admin\ProductController`

| Method | Việc làm |
| --- | --- |
| `index(Request $r)` | Lọc theo tên/SKU, danh mục, thương hiệu, trạng thái |
| `create()` | Form sản phẩm |
| `store(ProductRequest $r)` | Tạo sản phẩm, `status = 0`; slug tự sinh `Str::slug(name)`, trùng thì thêm hậu tố; chuyển tới `edit` để thêm biến thể |
| `edit(Product $p)` | Form sản phẩm + bảng biến thể + ảnh |
| `update(ProductRequest $r, Product $p)` | Sửa nội dung (không gồm trạng thái) |
| `toggleStatus(Product $p)` | `product.price`; chỉ cho hiển thị nếu có ít nhất 1 biến thể có giá > 0 |
| `destroy(Product $p)` | `product.delete`; soft delete |

### `Admin\VariantController`

| Method | Việc làm |
| --- | --- |
| `store(VariantRequest $r, Product $p)` | Tạo biến thể (tự tạo dòng `inventory`); trường giá và giá vốn chỉ nhận nếu có quyền tương ứng |
| `update(VariantRequest $r, ProductVariant $v)` | Sửa; đổi giá ghi `audit_logs` với `action = price_changed` |
| `destroy(ProductVariant $v)` | Soft delete; không cho xóa nếu còn tồn kho |

### `Admin\ProductImageController`

| Method | Việc làm |
| --- | --- |
| `store(Request $r, Product $p)` | Upload nhiều ảnh (`image`, tối đa 2 MB), lưu `storage/app/public/products` |
| `destroy(ProductImage $i)` | Xóa file và dòng |

### `Admin\CategoryController`, `Admin\BrandController`

CRUD chuẩn (`index`, `create`, `store`, `edit`, `update`, `destroy`). Không cho xóa nếu còn sản phẩm. Danh mục không được chọn chính nó hoặc con của nó làm cha.

### `Admin\InventoryController`

| Method | Việc làm |
| --- | --- |
| `index(Request $r)` | Bảng biến thể: SKU, tên, tồn, đang giữ, có thể bán; lọc sắp hết |
| `receiveForm()`, `receive(ReceiveStockRequest $r)` | Nhập kho nhiều dòng: biến thể, số lượng, giá vốn (nếu có quyền), danh sách serial (nếu `track_serial`, số serial phải bằng số lượng) → `InventoryService::receive()` |
| `adjustForm()`, `adjust(AdjustStockRequest $r)` | Điều chỉnh tăng/giảm có lý do → `InventoryService::adjust()` |
| `movements(Request $r)` | Lịch sử `stock_movements`, lọc theo biến thể, loại, ngày |

### `Admin\OrderController`

| Method | Việc làm |
| --- | --- |
| `index(Request $r)` | Lọc theo mã đơn, SĐT, trạng thái, phương thức, trạng thái thanh toán, khoảng ngày; tab theo trạng thái kèm số lượng |
| `show(Order $o)` | Chi tiết đơn, khách, địa chỉ, sản phẩm, thanh toán, lịch sử trạng thái, nút chuyển trạng thái hợp lệ (`$o->status->next()`) |
| `updateStatus(UpdateOrderStatusRequest $r, Order $o)` | `OrderService::changeStatus($o, $to, $user, $note)` |
| `assignSerials(AssignSerialsRequest $r, Order $o)` | Khi đơn ở `packing`: gán serial `in_stock` cho từng dòng có `track_serial` |
| `storeShipment(Request $r, Order $o)` | Nhập đơn vị vận chuyển, mã vận đơn; chuyển đơn sang `shipping` |
| `markCodPaid(Order $o)` | Đơn COD đã `delivered`: ghi `payments` thành công, `payment_status = paid` |

### `Admin\PaymentController`

| Method | Việc làm |
| --- | --- |
| `index(Request $r)` | Danh sách thanh toán: mã đơn, phương thức, số tiền, trạng thái, `transaction_id`, `result_code`, thời gian; xem `raw_response` |

### `Admin\CustomerController`

| Method | Việc làm |
| --- | --- |
| `index(Request $r)` | Danh sách khách (role customer), tìm theo tên/email/SĐT, số đơn, tổng chi tiêu |
| `show(User $u)` | Thông tin, địa chỉ, lịch sử đơn |
| `toggleStatus(User $u)` | `customer.lock`; khóa/mở khóa |

### `Admin\StaffController`, `Admin\RoleController`

| Method | Việc làm |
| --- | --- |
| `StaffController@index/create/store/edit/update/destroy` | Quản lý tài khoản nhân viên, chọn vai trò `staff` hoặc `manager`; không được tự hạ quyền hay xóa chính mình |
| `RoleController@edit(Role $r)`, `update` | Bảng checkbox mã quyền của vai trò `staff`/`manager` |

### `Admin\ReportController`

| Method | Việc làm |
| --- | --- |
| `index(Request $r)` | Doanh thu theo ngày/tháng, số đơn, top sản phẩm bán chạy, lợi nhuận gộp ước tính (theo `cost_price` hiện tại) trong khoảng ngày |

### `Admin\AuditLogController`

| Method | Việc làm |
| --- | --- |
| `index(Request $r)` | Lọc theo người thao tác, đối tượng, hành động, ngày; xem `old_data`/`new_data` |
