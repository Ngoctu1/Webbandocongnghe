<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentRecordStatus;
use App\Enums\PaymentStatus;
use App\Enums\RoleCode;
use App\Jobs\CancelExpiredOrders;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\MomoService;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class EcommerceFlowTest extends TestCase
{
    use RefreshDatabase;

    private function createSampleVariant(int $price = 1000000, ?int $salePrice = 900000, int $stock = 5): ProductVariant
    {
        $cat = Category::create([
            'name'       => 'Điện thoại',
            'slug'       => 'dien-thoai',
            'sort_order' => 1,
        ]);

        $product = Product::create([
            'category_id'     => $cat->id,
            'brand'           => 'Apple',
            'name'            => 'iPhone Test',
            'slug'            => 'iphone-test',
            'warranty_months' => 12,
            'status'          => 1,
        ]);

        return $product->variants()->create([
            'sku'        => 'IP-TEST-01',
            'color'      => 'Đen',
            'config'     => '128GB',
            'price'      => $price,
            'sale_price' => $salePrice,
            'cost_price' => 700000,
            'on_hand'    => $stock,
            'reserved'   => 0,
        ]);
    }

    public function test_register_requires_5_fields_and_forces_customer_role(): void
    {
        $response = $this->post(route('register.store'), [
            'full_name'             => 'Trần Minh Quân',
            'email'                 => 'quan@example.com',
            'phone'                 => '0912345678',
            'password'              => 'secret123',
            'password_confirmation' => 'secret123',
            'role'                  => 'manager', // cố tình gửi role cao hơn
        ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticated();

        $user = User::where('email', 'quan@example.com')->firstOrFail();
        $this->assertSame('customer', $user->roleCode());
        $this->assertSame('0912345678', $user->phone);
    }

    public function test_register_rejects_mismatched_password_confirmation(): void
    {
        $response = $this->from(route('register'))->post(route('register.store'), [
            'full_name'             => 'Trần Minh Quân',
            'email'                 => 'quan2@example.com',
            'phone'                 => '0912345679',
            'password'              => 'secret123',
            'password_confirmation' => 'khacnhau123',
        ]);

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors('password');
        $this->assertGuest();
    }

    public function test_cart_and_cod_checkout_reserves_stock_and_calculates_server_price(): void
    {
        $variant = $this->createSampleVariant(price: 1000000, salePrice: 900000, stock: 5);
        $customer = User::factory()->create();

        // Thêm 2 chiếc vào giỏ
        $this->actingAs($customer)->post(route('cart.store'), [
            'variant_id' => $variant->id,
            'quantity'   => 2,
        ])->assertSessionHasNoErrors();

        // Đặt hàng COD (tổng = 900.000 * 2 = 1.800.000 -> miễn phí ship)
        $res = $this->actingAs($customer)->post(route('checkout.store'), [
            'receiver_name'  => 'Người Nhận Test',
            'phone'          => '0987654321',
            'province'       => 'TP. Hồ Chí Minh',
            'ward'           => 'Phường Bến Nghé',
            'street'         => '12 Lê Lợi',
            'payment_method' => 'cod',
            'total'          => 1000, // cố tình gửi giá giả từ client
        ]);

        $order = Order::firstOrFail();
        $res->assertRedirect(route('orders.show', $order));

        $this->assertSame(1800000, $order->total);
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame(PaymentStatus::Unpaid, $order->payment_status);
        $this->assertSame(2, $variant->fresh()->reserved);
        $this->assertSame(0, $customer->cartItems()->count());
    }

    public function test_momo_checkout_and_signed_callback_flow_and_idempotency(): void
    {
        config(['services.momo.simulated' => false]);
        Http::fake([
            '*/v2/gateway/api/create' => Http::response([
                'resultCode' => 0,
                'payUrl'     => 'https://test-payment.momo.vn/pay/demo-token',
                'message'    => 'Thành công',
            ], 200),
        ]);

        $variant = $this->createSampleVariant(price: 400000, salePrice: null, stock: 4);
        $customer = User::factory()->create();

        $this->actingAs($customer)->post(route('cart.store'), [
            'variant_id' => $variant->id,
            'quantity'   => 1,
        ]);

        // Tạm tính 400.000 < 500.000 -> phí ship 30.000 -> tổng 430.000
        $res = $this->actingAs($customer)->post(route('checkout.store'), [
            'receiver_name'  => 'Khách MoMo',
            'phone'          => '0911222333',
            'province'       => 'Hà Nội',
            'ward'           => 'Phường Tràng Tiền',
            'street'         => '10 Đinh Tiên Hoàng',
            'payment_method' => 'momo',
        ]);

        $res->assertRedirect('https://test-payment.momo.vn/pay/demo-token');

        $order = Order::firstOrFail();
        $this->assertSame(OrderStatus::AwaitingPayment, $order->status);
        $this->assertSame(430000, $order->total);

        $payment = $order->payments()->firstOrFail();
        $momoService = app(MomoService::class);

        // Giả mạo tham số với chữ ký sai -> bị chặn
        $tampered = [
            'partnerCode'  => config('services.momo.partner_code'),
            'orderId'      => $payment->gateway_order_id,
            'requestId'    => $payment->request_id,
            'amount'       => '430000',
            'orderInfo'    => 'Thanh toan',
            'orderType'    => 'momo_wallet',
            'transId'      => '4099887766',
            'resultCode'   => '0',
            'message'      => 'OK',
            'payType'      => 'qr',
            'responseTime' => '1735000000000',
            'extraData'    => '',
            'signature'    => 'invalid-signature',
        ];
        $this->get(route('momo.return', $tampered));
        $this->assertSame(PaymentStatus::Unpaid, $order->fresh()->payment_status);

        // Chữ ký HMAC-SHA256 hợp lệ -> ghi nhận thành công
        $validUrl = $momoService->buildSimulatedReturnUrl($payment, 0);
        $this->get($validUrl)->assertRedirect(route('orders.show', $order));
        // Tải lại URL lần 2 (idempotent)
        $this->get($validUrl)->assertRedirect(route('orders.show', $order));

        $order->refresh();
        $payment->refresh();
        $this->assertSame(PaymentRecordStatus::Success, $payment->status);
        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertCount(2, $order->status_history); // khởi tạo + thanh toán thành công (không bị nhân đôi)
    }

    public function test_receiving_stock_keeps_existing_cost_price(): void
    {
        $variant = $this->createSampleVariant(stock: 5);
        $manager = User::factory()->create();
        $manager->role = RoleCode::Manager;
        $manager->save();

        $this->actingAs($manager)->post(route('admin.inventory.receive'), [
            'variant_id' => $variant->id,
            'quantity' => 3,
            'unit_cost' => 123,
        ])->assertSessionHasNoErrors();

        $this->assertSame(8, $variant->fresh()->on_hand);
        $this->assertSame(700000, $variant->fresh()->cost_price);
    }

    public function test_order_factory_creates_complete_randomized_orders(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-24 12:00:00'));
        $variant = $this->createSampleVariant(stock: 100);
        User::factory()->create();
        Order::factory()->count(100)->create();

        $this->assertSame(100, Order::count());
        $this->assertSame(100, \App\Models\OrderItem::count());
        $this->assertSame(100, \App\Models\Payment::count());
        foreach (Order::with(['items', 'payments'])->get() as $order) {
            $this->assertCount(1, $order->items);
            $this->assertCount(1, $order->payments);
            $this->assertSame($order->subtotal + $order->shipping_fee, $order->total);
            $this->assertSame(15, $order->created_at->day);
        }
        $this->assertSame(100, $variant->fresh()->on_hand);
        $this->travelBack();
    }

    public function test_dashboard_charts_group_factory_orders_by_year_and_status(): void
    {
        $this->createSampleVariant();
        User::factory()->create();
        $manager = User::factory()->create();
        $manager->role = RoleCode::Manager;
        $manager->save();
        Order::factory()->count(10)->create([
            'status' => OrderStatus::Completed, 'created_at' => \Illuminate\Support\Carbon::parse('2025-03-15'),
        ]);
        Order::factory()->count(10)->create([
            'status' => OrderStatus::Completed, 'created_at' => \Illuminate\Support\Carbon::parse('2026-04-15'),
        ]);
        Order::factory()->count(2)->create([
            'status' => OrderStatus::Cancelled, 'created_at' => \Illuminate\Support\Carbon::parse('2026-05-15'),
        ]);
        Order::factory()->count(1)->create([
            'status' => OrderStatus::Returned, 'created_at' => \Illuminate\Support\Carbon::parse('2026-06-15'),
        ]);
        $this->actingAs($manager)->get(route('admin.dashboard', ['year' => 2026]))
            ->assertOk()
            ->assertViewHas('orderStatusTotals', ['completed' => 10, 'cancelled' => 2, 'returned' => 1])
            ->assertViewHas('yearTotal', 9000000);
    }

    public function test_variant_prices_and_inventory_adjustment_history(): void
    {
        $variant = $this->createSampleVariant(stock: 5);
        $manager = User::factory()->create();
        $manager->role = RoleCode::Manager;
        $manager->save();

        $this->actingAs($manager)->put(route('admin.variants.update', $variant), [
            'sku' => $variant->sku, 'sale_price' => 1100000,
        ])->assertSessionHasErrors('sale_price');
        $this->put(route('admin.variants.update', $variant), [
            'sku' => $variant->sku, 'sale_price' => 650000,
        ])->assertSessionHasErrors('sale_price');
        $this->put(route('admin.variants.update', $variant), [
            'sku' => $variant->sku, 'price' => 600000,
        ])->assertSessionHasErrors('price');
        $this->put(route('admin.variants.update', $variant), [
            'sku' => $variant->sku, 'sale_price' => 950000,
        ])->assertSessionHasNoErrors();

        $this->post(route('admin.inventory.adjust'), [
            'variant_id' => $variant->id, 'delta' => 2, 'reason' => 'Kiểm kê',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('inventory_adjustments', [
            'variant_id' => $variant->id, 'user_id' => $manager->id,
            'quantity_before' => 5, 'delta' => 2, 'quantity_after' => 7, 'reason' => 'Kiểm kê',
        ]);

        $variant->product->variants()->create([
            'sku' => 'ZERO-DRAFT', 'price' => 0, 'on_hand' => 0, 'reserved' => 0,
        ]);
        $product = $variant->product->fresh('variants');
        $this->assertSame(950000, $product->minFinalPrice());
        $this->assertSame($variant->id, $product->cheapestVariant()->id);
    }

    public function test_simulated_paid_momo_cancel_is_refunded_and_excluded_from_revenue(): void
    {
        config(['services.momo.simulated' => true]);
        $variant = $this->createSampleVariant(price: 1000000, salePrice: null);
        $customer = User::factory()->create();
        $this->actingAs($customer)->post(route('cart.store'), ['variant_id' => $variant->id, 'quantity' => 1]);
        $this->post(route('checkout.store'), [
            'receiver_name' => 'Khách', 'phone' => '0912345678',
            'province' => 'Hà Nội', 'ward' => 'Hoàn Kiếm', 'street' => '1 Tràng Tiền',
            'payment_method' => 'momo',
        ])->assertSessionHasNoErrors();

        $order = Order::firstOrFail();
        $this->get(route('momo.sandbox', $order))->assertOk();
        $payment = $order->payments()->firstOrFail();
        $this->get(app(MomoService::class)->buildSimulatedReturnUrl($payment, 0));
        $this->assertSame(1000000, (int) Order::recognizedRevenue()->sum('total'));
        app(OrderService::class)->cancel($order, null, 'Khách đổi ý');
        $this->assertSame(PaymentStatus::Refunded, $order->fresh()->payment_status);
        $this->assertSame(PaymentRecordStatus::Refunded, $payment->fresh()->status);
        $this->assertSame(0, (int) Order::recognizedRevenue()->sum('total'));
    }

    public function test_returned_order_restocks_only_once(): void
    {
        $variant = $this->createSampleVariant(stock: 5);
        $customer = User::factory()->create();
        $this->actingAs($customer)->post(route('cart.store'), ['variant_id' => $variant->id, 'quantity' => 2]);
        $this->post(route('checkout.store'), [
            'receiver_name' => 'Khách', 'phone' => '0912345678',
            'province' => 'Hà Nội', 'ward' => 'Hoàn Kiếm', 'street' => '1 Tràng Tiền',
            'payment_method' => 'cod',
        ])->assertSessionHasNoErrors();

        $order = Order::firstOrFail();
        $orders = app(OrderService::class);
        $orders->changeStatus($order, OrderStatus::Confirmed);
        $orders->changeStatus($order, OrderStatus::Shipping);
        $this->assertSame(3, $variant->fresh()->on_hand);
        $orders->changeStatus($order, OrderStatus::Returned);
        $this->assertSame(5, $variant->fresh()->on_hand);
        $this->assertSame(0, $variant->fresh()->reserved);

        try {
            $orders->changeStatus($order, OrderStatus::Returned);
            $this->fail('Không được hoàn kho hai lần.');
        } catch (\App\Exceptions\InvalidOrderTransitionException) {
            $this->assertSame(5, $variant->fresh()->on_hand);
        }
    }

    public function test_admin_filters_factory_orders_by_status(): void
    {
        $variant = $this->createSampleVariant(stock: 100);
        User::factory()->create();
        Order::factory()->count(10)->create(['status' => OrderStatus::Completed]);
        Order::factory()->count(4)->create(['status' => OrderStatus::Pending]);
        $manager = User::factory()->create();
        $manager->role = RoleCode::Manager;
        $manager->save();
        $this->actingAs($manager)->get(route('admin.orders.index', ['status' => 'completed']))
            ->assertOk()
            ->assertViewHas('orders', fn ($orders) => $orders->total() === 10)
            ->assertViewHas('statusCounts', fn ($counts) => (int) $counts['completed'] === 10 && (int) $counts['pending'] === 4);
        $this->assertSame(100, $variant->fresh()->on_hand);
    }

    public function test_simulated_momo_accepts_order_above_fifty_million(): void
    {
        config(['services.momo.simulated' => true]);
        Http::fake();

        $variant = $this->createSampleVariant(price: 60000000, salePrice: null);
        $customer = User::factory()->create();
        $this->actingAs($customer)->post(route('cart.store'), [
            'variant_id' => $variant->id,
            'quantity' => 1,
        ])->assertSessionHasNoErrors();

        $response = $this->post(route('checkout.store'), [
            'receiver_name' => 'Khách Hàng1',
            'phone' => '0987654321',
            'province' => 'Hà Nội',
            'ward' => 'Hoàn Kiếm',
            'street' => '1 Tràng Tiền',
            'payment_method' => 'momo',
        ]);

        $order = Order::firstOrFail();
        $response->assertRedirect(route('momo.sandbox', $order));
        $this->assertSame(60000000, $order->total);
        $this->get(route('momo.sandbox', $order))->assertOk();
        $payment = $order->payments()->firstOrFail();
        $this->get(app(MomoService::class)->buildSimulatedReturnUrl($payment, 0))
            ->assertRedirect(route('orders.show', $order));
        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);
        Http::assertNothingSent();
    }

    public function test_simulated_momo_checkout_and_retry_save_payment_without_gateway(): void
    {
        config(['services.momo.simulated' => true]);
        Http::fake();

        $variant = $this->createSampleVariant(price: 400000, salePrice: null);
        $customer = User::factory()->create();
        $this->actingAs($customer)->post(route('cart.store'), [
            'variant_id' => $variant->id,
            'quantity' => 1,
        ])->assertSessionHasNoErrors();

        $response = $this->post(route('checkout.store'), [
            'receiver_name' => 'Khách MoMo',
            'phone' => '0911222333',
            'province' => 'Hà Nội',
            'ward' => 'Tràng Tiền',
            'street' => '10 Đinh Tiên Hoàng',
            'payment_method' => 'momo',
        ]);

        $order = Order::firstOrFail();
        $response->assertRedirect(route('momo.sandbox', $order));
        $this->assertSame(OrderStatus::AwaitingPayment, $order->status);
        $this->assertSame(PaymentStatus::Unpaid, $order->payment_status);
        $this->get(route('momo.sandbox', $order))->assertOk();
        $payment = $order->payments()->firstOrFail();
        $this->get(route('momo.sandbox', $order))->assertOk();
        $this->assertSame(1, $order->payments()->count());

        $momo = app(MomoService::class);
        $this->get($momo->buildSimulatedReturnUrl($payment, 1006));
        $this->assertSame(PaymentRecordStatus::Failed, $payment->fresh()->status);
        $this->assertSame(PaymentStatus::Unpaid, $order->fresh()->payment_status);

        $this->post(route('orders.pay', $order))->assertRedirect(route('momo.sandbox', $order));
        $this->get(route('momo.sandbox', $order))->assertOk();
        $retry = $order->payments()->latest('id')->firstOrFail();
        $this->get($momo->buildSimulatedReturnUrl($retry, 0))->assertRedirect(route('orders.show', $order));
        $this->assertSame(PaymentRecordStatus::Success, $retry->fresh()->status);
        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);
        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
        Http::assertNothingSent();
    }

    public function test_expired_momo_order_is_cancelled_and_releases_reserved_stock(): void
    {
        Http::fake([
            '*/v2/gateway/api/query' => Http::response(['resultCode' => 1005, 'message' => 'Expired'], 200),
        ]);

        $variant = $this->createSampleVariant(price: 600000, salePrice: null, stock: 3);
        $variant->update(['reserved' => 1]);
        $customer = User::factory()->create();

        $order = Order::create([
            'code'             => 'DH261224999999',
            'user_id'          => $customer->id,
            'status'           => OrderStatus::AwaitingPayment,
            'payment_method'   => 'momo',
            'payment_status'   => 'unpaid',
            'subtotal'         => 600000,
            'shipping_fee'     => 0,
            'total'            => 600000,
            'shipping_address' => ['receiver_name' => 'A', 'phone' => '0912345678', 'province' => 'HCM', 'ward' => 'P1', 'street' => 'S1'],
            'status_history'   => [],
            'expires_at'       => now()->subMinute(),
        ]);
        $order->items()->create([
            'variant_id'   => $variant->id,
            'product_name' => 'iPhone Test',
            'variant_name' => 'Đen',
            'sku'          => $variant->sku,
            'unit_price'   => 600000,
            'quantity'     => 1,
            'line_total'   => 600000,
        ]);

        (new CancelExpiredOrders)->handle(app(MomoService::class), app(OrderService::class));

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(0, $variant->fresh()->reserved);
    }

    public function test_rbac_permissions_and_admin_order_shipping_deducts_stock(): void
    {
        $variant = $this->createSampleVariant(price: 1000000, salePrice: null, stock: 5);
        $customer = User::factory()->create();

        $staff = User::factory()->create(['email' => 'nv@test.local', 'phone' => '0901111222']);
        $staff->role = RoleCode::Staff;
        $staff->save();

        $manager = User::factory()->create(['email' => 'ql@test.local', 'phone' => '0901111333']);
        $manager->role = RoleCode::Manager;
        $manager->save();

        // Khách vào /admin -> 403
        $this->actingAs($customer)->get(route('admin.dashboard'))->assertForbidden();

        // Nhân viên vào dashboard được nhưng không vào báo cáo doanh thu được
        $this->actingAs($staff)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($staff)->get(route('admin.reports.index'))->assertForbidden();

        // Nhân viên sửa biến thể gửi kèm price -> giá không bị đổi
        $this->actingAs($staff)->put(route('admin.variants.update', $variant), [
            'sku'    => $variant->sku,
            'color'  => 'Titan Xanh',
            'config' => '128GB',
            'price'  => 9999999,
        ]);
        $this->assertSame(1000000, $variant->fresh()->price);
        $this->assertSame('Titan Xanh', $variant->fresh()->color);

        // Quản lý đổi giá được
        $this->actingAs($manager)->put(route('admin.variants.update', $variant), [
            'sku'    => $variant->sku,
            'color'  => 'Titan Xanh',
            'config' => '128GB',
            'price'  => 1200000,
        ]);
        $this->assertSame(1200000, $variant->fresh()->price);

        // Tạo đơn COD và xử lý qua các bước -> xuất kho trừ on_hand & reserved
        $this->actingAs($customer)->post(route('cart.store'), ['variant_id' => $variant->id, 'quantity' => 2]);
        $this->actingAs($customer)->post(route('checkout.store'), [
            'receiver_name'  => 'Khách',
            'phone'          => '0912345678',
            'province'       => 'HCM',
            'ward'           => 'Bến Nghé',
            'street'         => '1 Lê Duẩn',
            'payment_method' => 'cod',
        ]);

        $order = Order::latest('id')->firstOrFail();
        $this->assertSame(5, $variant->fresh()->on_hand);
        $this->assertSame(2, $variant->fresh()->reserved);

        $this->actingAs($staff)->patch(route('admin.orders.status', $order), ['status' => 'confirmed']);
        $this->actingAs($staff)->post(route('admin.orders.shipments', $order), [
            'carrier'     => 'GHN',
            'tracking_no' => 'GHN123456',
        ]);

        $this->assertSame(OrderStatus::Shipping, $order->fresh()->status);
        $this->assertSame(3, $variant->fresh()->on_hand);
        $this->assertSame(0, $variant->fresh()->reserved);

        $this->actingAs($staff)->post(route('admin.orders.codPaid', $order));
        $this->actingAs($staff)->patch(route('admin.orders.status', $order), ['status' => 'completed']);

        $this->assertSame(OrderStatus::Completed, $order->fresh()->status);
        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);

        // Kiểm tra hiển thị toàn bộ các trang Blade phía Khách & Admin đều trả HTTP 200
        $product = $variant->product;
        $this->get(route('home'))->assertOk();
        $this->get(route('products.index', ['q' => 'iPhone']))->assertOk();
        $this->get(route('categories.show', $product->category))->assertOk();
        $this->get(route('products.show', $product))->assertOk();
        auth()->logout();
        $this->get(route('login'))->assertOk();
        $this->get(route('register'))->assertOk();

        $this->actingAs($customer)->get(route('cart.index'))->assertOk();
        $this->actingAs($customer)->get(route('account.profile'))->assertOk();
        $this->actingAs($customer)->get(route('orders.index'))->assertOk();
        $this->actingAs($customer)->get(route('orders.show', $order))->assertOk();

        $this->actingAs($manager)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($manager)->get(route('admin.orders.index'))->assertOk();
        $this->actingAs($manager)->get(route('admin.orders.show', $order))->assertOk();
        $this->actingAs($manager)->get(route('admin.products.index'))->assertOk();
        $this->actingAs($manager)->get(route('admin.products.create'))->assertOk();
        $this->actingAs($manager)->get(route('admin.products.edit', $product))->assertOk();
        $this->actingAs($manager)->get(route('admin.categories.index'))->assertOk();
        $this->actingAs($manager)->get(route('admin.inventory.index'))->assertOk();
        $this->actingAs($manager)->get(route('admin.payments.index'))->assertOk();
        $this->actingAs($manager)->get(route('admin.customers.index'))->assertOk();
        $this->actingAs($manager)->get(route('admin.customers.show', $customer))->assertOk();
        $this->actingAs($manager)->get(route('admin.staff.index'))->assertOk();
        $this->actingAs($manager)->get(route('admin.reports.index'))->assertOk();
    }
}
