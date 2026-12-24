# Middleware và phân quyền

Laravel 11/12: middleware đăng ký trong `bootstrap/app.php` (không còn `Kernel.php`).

## 1. Danh sách middleware

| Alias | Lớp | Dùng cho | Việc làm |
| --- | --- | --- | --- |
| `auth` | có sẵn | Giỏ hàng, thanh toán, tài khoản, quản trị | Chưa đăng nhập → chuyển tới `/dang-nhap`, nhớ URL cũ |
| `guest` | có sẵn | Đăng ký, đăng nhập | Đã đăng nhập → về trang chủ |
| `active` | `EnsureUserIsActive` | Mọi route cần `auth` | Tài khoản bị khóa (`status = 0`) → đăng xuất, báo lỗi |
| `role` | `EnsureUserHasRole` | Nhóm `/admin`, giỏ hàng | `role:staff,manager`, `role:customer` |
| `can` | có sẵn | Từng chức năng quản trị | `can:product.price`, kiểm tra qua Gate |
| — | `ValidateCsrfToken` (có sẵn) | Mọi POST | Miễn cho `payment/momo/ipn` |
| `throttle` | có sẵn | Đăng nhập, đăng ký, đặt hàng | `throttle:10,1` cho POST `/thanh-toan` |

## 2. Đăng ký trong `bootstrap/app.php`

```php
->withMiddleware(function (Middleware $middleware) {
    $middleware->alias([
        'active' => \App\Http\Middleware\EnsureUserIsActive::class,
        'role'   => \App\Http\Middleware\EnsureUserHasRole::class,
    ]);

    // MoMo gọi IPN từ server của họ, không có CSRF token
    $middleware->validateCsrfTokens(except: ['payment/momo/ipn']);

    // Chưa đăng nhập thì chuyển tới route có tên 'login'
    $middleware->redirectGuestsTo(fn () => route('login'));
    $middleware->redirectUsersTo(fn () => route('home'));
})
```

## 3. Mã nguồn middleware tự viết

### `EnsureUserIsActive`

```php
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if ($user && (int) $user->status === 0) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('login')
                ->withErrors(['email' => 'Tài khoản đã bị khóa. Vui lòng liên hệ cửa hàng.']);
        }
        return $next($request);
    }
}
```

### `EnsureUserHasRole`

```php
class EnsureUserHasRole
{
    /** Cách dùng: ->middleware('role:staff,manager') */
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user();
        if (! $user || ! $user->hasRole(...$roles)) {
            abort(403, 'Bạn không có quyền truy cập trang này.');
        }
        return $next($request);
    }
}
```

## 4. Gate theo bảng `permissions`

Trong `AppServiceProvider::boot()`:

```php
Gate::before(function (User $user, string $ability) {
    // Mã quyền dạng "nhom.hanh_dong" thì tra bảng permissions
    if (str_contains($ability, '.')) {
        return $user->hasPermission($ability) ? true : null;
    }
    return null; // để Policy xử lý các ability khác (view, update...)
});
```

Trả về `null` (không phải `false`) để Policy vẫn được chạy với các ability như `view`, `cancel`.

Dùng ở route: `->middleware('can:product.price')`, ở controller: `$this->authorize('order.process')` hoặc `Gate::authorize(...)`, ở Blade: `@can('product.cost_view') ... @endcan`.

## 5. Danh sách mã quyền (seeder)

| Mã quyền | Mô tả | Nhân viên | Quản lý |
| --- | --- | --- | --- |
| `dashboard.view` | Vào trang quản trị | ✅ | ✅ |
| `order.view` | Xem tất cả đơn | ✅ | ✅ |
| `order.process` | Xác nhận, đóng gói, giao đơn | ✅ | ✅ |
| `order.cancel` | Hủy đơn | ✅ | ✅ |
| `product.create` | Thêm sản phẩm (trạng thái ẩn) | ✅ | ✅ |
| `product.update` | Sửa nội dung sản phẩm | ✅ | ✅ |
| `product.price` | Đổi giá, hiển thị sản phẩm | ❌ | ✅ |
| `product.delete` | Ẩn, xóa sản phẩm | ❌ | ✅ |
| `product.cost_view` | Xem, nhập giá vốn | ❌ | ✅ |
| `category.manage` | Quản lý danh mục | ❌ | ✅ |
| `brand.manage` | Quản lý thương hiệu | ❌ | ✅ |
| `inventory.receive` | Nhập kho, gán serial | ✅ | ✅ |
| `inventory.adjust` | Điều chỉnh tồn kho | ❌ | ✅ |
| `payment.view` | Xem danh sách thanh toán | ✅ | ✅ |
| `customer.view` | Xem khách hàng | ✅ | ✅ |
| `customer.lock` | Khóa, mở khóa khách | ❌ | ✅ |
| `review.moderate` | Duyệt, ẩn đánh giá | ✅ | ✅ |
| `warranty.handle` | Xử lý bảo hành | ✅ | ✅ |
| `return.approve` | Duyệt đổi trả, hoàn tiền | ❌ | ✅ |
| `report.view` | Báo cáo doanh thu, lợi nhuận | ❌ | ✅ |
| `staff.manage` | Quản lý nhân viên, phân quyền | ❌ | ✅ |
| `audit.view` | Xem nhật ký thao tác | ❌ | ✅ |

Vai trò `customer` không có mã quyền nào trong bảng; quyền của khách được kiểm tra bằng Policy (chủ sở hữu).

## 6. Policy

| Policy | Phương thức | Điều kiện |
| --- | --- | --- |
| `OrderPolicy` | `view(User $u, Order $o)` | `$o->user_id === $u->id` hoặc `$u->hasPermission('order.view')` |
| | `cancel(User $u, Order $o)` | Chủ đơn và `$o->status->customerCancellable()`; hoặc có `order.cancel` và trạng thái cho phép chuyển sang `cancelled` |
| | `pay(User $u, Order $o)` | Chủ đơn và `$o->canPayWithMomo()` |
| `AddressPolicy` | `update`, `delete` | `$a->user_id === $u->id` |
| `CartItemPolicy` | `update`, `delete` | `$item->cart->user_id === $u->id` |
| `ReviewPolicy` | `create(User $u, OrderItem $i)` | Chủ đơn, đơn `completed`, chưa đánh giá dòng này |

Laravel 11+ tự tìm Policy theo tên Model, không cần đăng ký thủ công.

## 7. Áp dụng theo nhóm route

```text
Công khai          : trang chủ, sản phẩm, danh mục, tìm kiếm, tra cứu bảo hành, MoMo return/ipn
guest              : đăng ký, đăng nhập
auth, active       : tài khoản, đơn hàng của tôi, đăng xuất
auth, active, role:customer : giỏ hàng, thanh toán
auth, active, role:staff,manager, can:dashboard.view : /admin/*
    + can:<mã quyền> trên từng route quản trị
```

Chi tiết từng route xem [05-routes.md](05-routes.md).
