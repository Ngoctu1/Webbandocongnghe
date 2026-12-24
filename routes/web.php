<?php

use App\Http\Controllers\Account;
use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth;
use App\Http\Controllers\Shop;
use Illuminate\Support\Facades\Route;

// 1. Trang bán hàng công khai
Route::get('/', [Shop\HomeController::class, 'index'])->name('home');
Route::get('/danh-muc/{category:slug}', [Shop\ProductController::class, 'category'])->name('categories.show');
Route::get('/san-pham', [Shop\ProductController::class, 'index'])->name('products.index');
Route::get('/san-pham/{product:slug}', [Shop\ProductController::class, 'show'])->name('products.show');

// 2. Đăng ký & Đăng nhập
Route::middleware('guest')->group(function () {
    Route::get('/dang-ky', [Auth\RegisterController::class, 'create'])->name('register');
    Route::post('/dang-ky', [Auth\RegisterController::class, 'store'])->middleware('throttle:10,1')->name('register.store');
    Route::get('/dang-nhap', [Auth\LoginController::class, 'create'])->name('login');
    Route::post('/dang-nhap', [Auth\LoginController::class, 'store'])->name('login.store');
});
Route::post('/dang-xuat', [Auth\LoginController::class, 'destroy'])->middleware('auth')->name('logout');

// 3. Callback thanh toán MoMo
Route::get('/payment/momo/return', [Shop\MomoController::class, 'return'])->name('momo.return');
Route::post('/payment/momo/ipn', [Shop\MomoController::class, 'ipn'])->name('momo.ipn');

// 4. Giỏ hàng, Thanh toán & Tài khoản khách hàng
Route::middleware(['auth', 'active'])->group(function () {
    Route::middleware('role:customer')->group(function () {
        Route::get('/gio-hang', [Shop\CartController::class, 'index'])->name('cart.index');
        Route::post('/gio-hang', [Shop\CartController::class, 'store'])->name('cart.store');
        Route::patch('/gio-hang/{item}', [Shop\CartController::class, 'update'])->name('cart.update');
        Route::delete('/gio-hang/{item}', [Shop\CartController::class, 'destroy'])->name('cart.destroy');

        Route::get('/thanh-toan', [Shop\CheckoutController::class, 'index'])->name('checkout.index');
        Route::post('/thanh-toan', [Shop\CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('checkout.store');

        Route::get('/payment/momo/sandbox/{order:code}', [Shop\MomoController::class, 'sandbox'])->name('momo.sandbox');
    });

    Route::prefix('tai-khoan')->name('account.')->group(function () {
        Route::get('/', [Account\ProfileController::class, 'edit'])->name('profile');
        Route::put('/', [Account\ProfileController::class, 'update'])->name('profile.update');
        Route::put('/dia-chi', [Account\ProfileController::class, 'updateAddress'])->name('address.update');
        Route::put('/mat-khau', [Account\ProfileController::class, 'updatePassword'])->name('password.update');
    });

    Route::get('/don-hang', [Account\OrderController::class, 'index'])->name('orders.index');
    Route::get('/don-hang/{order:code}', [Account\OrderController::class, 'show'])->name('orders.show');
    Route::post('/don-hang/{order:code}/huy', [Account\OrderController::class, 'cancel'])->name('orders.cancel');
    Route::post('/don-hang/{order:code}/thanh-toan-lai', [Account\OrderController::class, 'pay'])->name('orders.pay');
});

// 5. Trang quản trị Admin
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'active', 'role:staff,manager', 'can:dashboard.view'])
    ->group(function () {
        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

        // Đơn hàng
        Route::get('/orders', [Admin\OrderController::class, 'index'])->middleware('can:order.view')->name('orders.index');
        Route::get('/orders/{order}', [Admin\OrderController::class, 'show'])->middleware('can:order.view')->name('orders.show');
        Route::patch('/orders/{order}/status', [Admin\OrderController::class, 'updateStatus'])->name('orders.status');
        Route::post('/orders/{order}/shipments', [Admin\OrderController::class, 'storeShipment'])->middleware('can:order.process')->name('orders.shipments');
        Route::post('/orders/{order}/cod-paid', [Admin\OrderController::class, 'markCodPaid'])->middleware('can:order.process')->name('orders.codPaid');

        // Sản phẩm & Biến thể
        Route::get('/products', [Admin\ProductController::class, 'index'])->middleware('can:product.update')->name('products.index');
        Route::get('/products/create', [Admin\ProductController::class, 'create'])->middleware('can:product.create')->name('products.create');
        Route::post('/products', [Admin\ProductController::class, 'store'])->middleware('can:product.create')->name('products.store');
        Route::get('/products/{product}/edit', [Admin\ProductController::class, 'edit'])->middleware('can:product.update')->name('products.edit');
        Route::put('/products/{product}', [Admin\ProductController::class, 'update'])->middleware('can:product.update')->name('products.update');
        Route::patch('/products/{product}/status', [Admin\ProductController::class, 'toggleStatus'])->middleware('can:product.price')->name('products.status');
        Route::delete('/products/{product}', [Admin\ProductController::class, 'destroy'])->middleware('can:product.delete')->name('products.destroy');

        Route::post('/products/{product}/variants', [Admin\VariantController::class, 'store'])->middleware('can:product.update')->name('variants.store');
        Route::put('/variants/{variant}', [Admin\VariantController::class, 'update'])->middleware('can:product.update')->name('variants.update');
        Route::delete('/variants/{variant}', [Admin\VariantController::class, 'destroy'])->middleware('can:product.delete')->name('variants.destroy');

        // Danh mục
        Route::get('/categories', [Admin\CategoryController::class, 'index'])->middleware('can:category.manage')->name('categories.index');
        Route::post('/categories', [Admin\CategoryController::class, 'store'])->middleware('can:category.manage')->name('categories.store');
        Route::put('/categories/{category}', [Admin\CategoryController::class, 'update'])->middleware('can:category.manage')->name('categories.update');
        Route::delete('/categories/{category}', [Admin\CategoryController::class, 'destroy'])->middleware('can:category.manage')->name('categories.destroy');

        // Kho hàng
        Route::get('/inventory', [Admin\InventoryController::class, 'index'])->middleware('can:inventory.receive')->name('inventory.index');
        Route::post('/inventory/receive', [Admin\InventoryController::class, 'receive'])->middleware('can:inventory.receive')->name('inventory.receive');
        Route::post('/inventory/adjust', [Admin\InventoryController::class, 'adjust'])->middleware('can:inventory.adjust')->name('inventory.adjust');

        // Giao dịch thanh toán
        Route::get('/payments', [Admin\PaymentController::class, 'index'])->middleware('can:payment.view')->name('payments.index');

        // Khách hàng
        Route::get('/customers', [Admin\CustomerController::class, 'index'])->middleware('can:customer.view')->name('customers.index');
        Route::get('/customers/{user}', [Admin\CustomerController::class, 'show'])->middleware('can:customer.view')->name('customers.show');
        Route::patch('/customers/{user}/status', [Admin\CustomerController::class, 'toggleStatus'])->middleware('can:customer.lock')->name('customers.status');

        // Nhân viên & Phân quyền
        Route::get('/staff', [Admin\StaffController::class, 'index'])->middleware('can:staff.manage')->name('staff.index');
        Route::post('/staff', [Admin\StaffController::class, 'store'])->middleware('can:staff.manage')->name('staff.store');
        Route::put('/staff/{user}', [Admin\StaffController::class, 'update'])->middleware('can:staff.manage')->name('staff.update');
        Route::delete('/staff/{user}', [Admin\StaffController::class, 'destroy'])->middleware('can:staff.manage')->name('staff.destroy');

        // Báo cáo doanh thu
        Route::get('/reports', [Admin\ReportController::class, 'index'])->middleware('can:report.view')->name('reports.index');
    });
