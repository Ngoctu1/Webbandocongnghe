# Routes

Toàn bộ nằm trong `routes/web.php` (render Blade, không làm API riêng). URL phía khách dùng tiếng Việt không dấu, phía quản trị dùng tiền tố `/admin`.

## 1. Trang bán hàng

| Phương thức | URL | Tên route | Controller@method | Middleware |
| --- | --- | --- | --- | --- |
| GET | `/` | `home` | `Shop\HomeController@index` | |
| GET | `/danh-muc/{category:slug}` | `categories.show` | `Shop\ProductController@category` | |
| GET | `/san-pham` | `products.index` | `Shop\ProductController@index` | (tìm kiếm, lọc) |
| GET | `/san-pham/{product:slug}` | `products.show` | `Shop\ProductController@show` | |
| GET | `/bao-hanh` | `warranty.lookup` | `Shop\WarrantyController@lookup` | |

## 2. Đăng ký, đăng nhập

| Phương thức | URL | Tên route | Controller@method | Middleware |
| --- | --- | --- | --- | --- |
| GET | `/dang-ky` | `register` | `Auth\RegisterController@create` | guest |
| POST | `/dang-ky` | `register.store` | `Auth\RegisterController@store` | guest, throttle:5,1 |
| GET | `/dang-nhap` | `login` | `Auth\LoginController@create` | guest |
| POST | `/dang-nhap` | `login.store` | `Auth\LoginController@store` | guest |
| POST | `/dang-xuat` | `logout` | `Auth\LoginController@destroy` | auth |

## 3. Giỏ hàng và thanh toán

| Phương thức | URL | Tên route | Controller@method | Middleware |
| --- | --- | --- | --- | --- |
| GET | `/gio-hang` | `cart.index` | `Shop\CartController@index` | auth, active, role:customer |
| POST | `/gio-hang` | `cart.store` | `Shop\CartController@store` | như trên |
| PATCH | `/gio-hang/{item}` | `cart.update` | `Shop\CartController@update` | như trên |
| DELETE | `/gio-hang/{item}` | `cart.destroy` | `Shop\CartController@destroy` | như trên |
| GET | `/thanh-toan` | `checkout.index` | `Shop\CheckoutController@index` | như trên |
| POST | `/thanh-toan` | `checkout.store` | `Shop\CheckoutController@store` | như trên, throttle:10,1 |
| GET | `/payment/momo/return` | `momo.return` | `Shop\MomoController@return` | (công khai) |
| POST | `/payment/momo/ipn` | `momo.ipn` | `Shop\MomoController@ipn` | miễn CSRF |

## 4. Tài khoản của khách

| Phương thức | URL | Tên route | Controller@method | Middleware |
| --- | --- | --- | --- | --- |
| GET | `/tai-khoan` | `account.profile` | `Account\ProfileController@edit` | auth, active |
| PUT | `/tai-khoan` | `account.profile.update` | `Account\ProfileController@update` | |
| PUT | `/tai-khoan/mat-khau` | `account.password.update` | `Account\ProfileController@updatePassword` | |
| GET | `/tai-khoan/dia-chi` | `account.addresses.index` | `Account\AddressController@index` | |
| POST | `/tai-khoan/dia-chi` | `account.addresses.store` | `Account\AddressController@store` | |
| PUT | `/tai-khoan/dia-chi/{address}` | `account.addresses.update` | `Account\AddressController@update` | Policy |
| DELETE | `/tai-khoan/dia-chi/{address}` | `account.addresses.destroy` | `Account\AddressController@destroy` | Policy |
| GET | `/don-hang` | `orders.index` | `Account\OrderController@index` | |
| GET | `/don-hang/{order:code}` | `orders.show` | `Account\OrderController@show` | Policy view |
| POST | `/don-hang/{order:code}/huy` | `orders.cancel` | `Account\OrderController@cancel` | Policy cancel |
| POST | `/don-hang/{order:code}/thanh-toan-lai` | `orders.pay` | `Account\OrderController@pay` | Policy pay |

## 5. Quản trị (`/admin`)

Nhóm chung: `auth, active, role:staff,manager, can:dashboard.view`, tiền tố tên `admin.`.

| Phương thức | URL | Tên route | Controller@method | Quyền thêm |
| --- | --- | --- | --- | --- |
| GET | `/admin` | `admin.dashboard` | `Admin\DashboardController@index` | |
| resource | `/admin/products` | `admin.products.*` | `Admin\ProductController` | create/store: `product.create`; edit/update: `product.update`; destroy: `product.delete` |
| PATCH | `/admin/products/{product}/status` | `admin.products.status` | `Admin\ProductController@toggleStatus` | `product.price` |
| POST | `/admin/products/{product}/variants` | `admin.variants.store` | `Admin\VariantController@store` | `product.update` |
| PUT | `/admin/variants/{variant}` | `admin.variants.update` | `Admin\VariantController@update` | `product.update` (giá cần `product.price`) |
| DELETE | `/admin/variants/{variant}` | `admin.variants.destroy` | `Admin\VariantController@destroy` | `product.delete` |
| POST | `/admin/products/{product}/images` | `admin.images.store` | `Admin\ProductImageController@store` | `product.update` |
| DELETE | `/admin/images/{image}` | `admin.images.destroy` | `Admin\ProductImageController@destroy` | `product.update` |
| resource (trừ show) | `/admin/categories` | `admin.categories.*` | `Admin\CategoryController` | `category.manage` |
| resource (trừ show) | `/admin/brands` | `admin.brands.*` | `Admin\BrandController` | `brand.manage` |
| GET | `/admin/inventory` | `admin.inventory.index` | `Admin\InventoryController@index` | `inventory.receive` |
| GET, POST | `/admin/inventory/receive` | `admin.inventory.receive` | `Admin\InventoryController@receiveForm`, `@receive` | `inventory.receive` |
| GET, POST | `/admin/inventory/adjust` | `admin.inventory.adjust` | `Admin\InventoryController@adjustForm`, `@adjust` | `inventory.adjust` |
| GET | `/admin/inventory/movements` | `admin.inventory.movements` | `Admin\InventoryController@movements` | `inventory.receive` |
| GET | `/admin/orders` | `admin.orders.index` | `Admin\OrderController@index` | `order.view` |
| GET | `/admin/orders/{order}` | `admin.orders.show` | `Admin\OrderController@show` | `order.view` |
| PATCH | `/admin/orders/{order}/status` | `admin.orders.status` | `Admin\OrderController@updateStatus` | `order.process` / `order.cancel` |
| POST | `/admin/orders/{order}/serials` | `admin.orders.serials` | `Admin\OrderController@assignSerials` | `order.process` |
| POST | `/admin/orders/{order}/shipments` | `admin.orders.shipments` | `Admin\OrderController@storeShipment` | `order.process` |
| POST | `/admin/orders/{order}/cod-paid` | `admin.orders.codPaid` | `Admin\OrderController@markCodPaid` | `order.process` |
| GET | `/admin/payments` | `admin.payments.index` | `Admin\PaymentController@index` | `payment.view` |
| GET | `/admin/customers` | `admin.customers.index` | `Admin\CustomerController@index` | `customer.view` |
| GET | `/admin/customers/{user}` | `admin.customers.show` | `Admin\CustomerController@show` | `customer.view` |
| PATCH | `/admin/customers/{user}/status` | `admin.customers.status` | `Admin\CustomerController@toggleStatus` | `customer.lock` |
| resource (trừ show) | `/admin/staff` | `admin.staff.*` | `Admin\StaffController` | `staff.manage` |
| GET, PUT | `/admin/roles/{role}/permissions` | `admin.roles.permissions` | `Admin\RoleController@edit`, `@update` | `staff.manage` |
| GET | `/admin/audit-logs` | `admin.audit.index` | `Admin\AuditLogController@index` | `audit.view` |
| GET | `/admin/reports` | `admin.reports.index` | `Admin\ReportController@index` | `report.view` |

Giai đoạn 2–3 thêm: `admin.reviews.*` (`review.moderate`), `admin.warranties.*` (`warranty.handle`), `admin.returns.*` (`return.approve`).

## 6. Mẫu `routes/web.php`

```php
use App\Http\Controllers\{Auth, Shop, Account, Admin};

// Công khai
Route::get('/', [Shop\HomeController::class, 'index'])->name('home');
Route::get('/danh-muc/{category:slug}', [Shop\ProductController::class, 'category'])->name('categories.show');
Route::get('/san-pham', [Shop\ProductController::class, 'index'])->name('products.index');
Route::get('/san-pham/{product:slug}', [Shop\ProductController::class, 'show'])->name('products.show');

// Đăng ký, đăng nhập
Route::middleware('guest')->group(function () {
    Route::get('/dang-ky', [Auth\RegisterController::class, 'create'])->name('register');
    Route::post('/dang-ky', [Auth\RegisterController::class, 'store'])->middleware('throttle:5,1')->name('register.store');
    Route::get('/dang-nhap', [Auth\LoginController::class, 'create'])->name('login');
    Route::post('/dang-nhap', [Auth\LoginController::class, 'store'])->name('login.store');
});
Route::post('/dang-xuat', [Auth\LoginController::class, 'destroy'])->middleware('auth')->name('logout');

// MoMo
Route::get('/payment/momo/return', [Shop\MomoController::class, 'return'])->name('momo.return');
Route::post('/payment/momo/ipn', [Shop\MomoController::class, 'ipn'])->name('momo.ipn');

// Khách hàng
Route::middleware(['auth', 'active'])->group(function () {
    Route::middleware('role:customer')->group(function () {
        Route::get('/gio-hang', [Shop\CartController::class, 'index'])->name('cart.index');
        Route::post('/gio-hang', [Shop\CartController::class, 'store'])->name('cart.store');
        Route::patch('/gio-hang/{item}', [Shop\CartController::class, 'update'])->name('cart.update');
        Route::delete('/gio-hang/{item}', [Shop\CartController::class, 'destroy'])->name('cart.destroy');
        Route::get('/thanh-toan', [Shop\CheckoutController::class, 'index'])->name('checkout.index');
        Route::post('/thanh-toan', [Shop\CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('checkout.store');
    });

    Route::prefix('tai-khoan')->name('account.')->group(function () {
        Route::get('/', [Account\ProfileController::class, 'edit'])->name('profile');
        Route::put('/', [Account\ProfileController::class, 'update'])->name('profile.update');
        Route::put('/mat-khau', [Account\ProfileController::class, 'updatePassword'])->name('password.update');
        Route::resource('dia-chi', Account\AddressController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['dia-chi' => 'address'])->names('addresses');
    });

    Route::get('/don-hang', [Account\OrderController::class, 'index'])->name('orders.index');
    Route::get('/don-hang/{order:code}', [Account\OrderController::class, 'show'])->name('orders.show');
    Route::post('/don-hang/{order:code}/huy', [Account\OrderController::class, 'cancel'])->name('orders.cancel');
    Route::post('/don-hang/{order:code}/thanh-toan-lai', [Account\OrderController::class, 'pay'])->name('orders.pay');
});

// Quản trị
Route::prefix('admin')->name('admin.')
    ->middleware(['auth', 'active', 'role:staff,manager', 'can:dashboard.view'])
    ->group(function () {
        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');
        Route::resource('products', Admin\ProductController::class)->except('show');
        // ... các route ở bảng mục 5, mỗi route gắn ->middleware('can:<mã quyền>')
    });
```

`Order` và `Product` có `getRouteKeyName()` riêng cho phía khách; route quản trị dùng `{order:id}`, `{product:id}` nếu muốn dùng id.
