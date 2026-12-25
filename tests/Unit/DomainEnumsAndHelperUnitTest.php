<?php

namespace Tests\Unit;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\RoleCode;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\User;
use App\Policies\CartItemPolicy;
use App\Policies\OrderPolicy;
use App\Services\ShippingFeeCalculator;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DomainEnumsAndHelperUnitTest extends TestCase
{
    /** UT-ENUM-01: Kiểm thử hàm helper vnd() định dạng tiền tệ Việt Nam */
    public function test_vnd_helper_formats_vietnamese_currency_correctly(): void
    {
        $this->assertSame('0₫', vnd(0));
        $this->assertSame('0₫', vnd(null));
        $this->assertSame('30.000₫', vnd(30000));
        $this->assertSame('32.990.000₫', vnd(32990000));
        $this->assertSame('500.000₫', vnd('500000'));
    }

    /** UT-ENUM-02: Kiểm thử ma trận phân quyền RBAC trên Enum RoleCode */
    public function test_role_code_permissions_enforce_segregation_between_customer_staff_and_manager(): void
    {
        $this->assertSame([], RoleCode::Customer->permissions());

        $staffPerms = RoleCode::Staff->permissions();
        $this->assertContains('product.create', $staffPerms);
        $this->assertContains('inventory.receive', $staffPerms);
        $this->assertContains('order.process', $staffPerms);
        $this->assertNotContains('product.price', $staffPerms);
        $this->assertNotContains('product.cost_view', $staffPerms);
        $this->assertNotContains('inventory.adjust', $staffPerms);
        $this->assertNotContains('report.view', $staffPerms);
        $this->assertNotContains('staff.manage', $staffPerms);

        $managerPerms = RoleCode::Manager->permissions();
        $this->assertContains('product.price', $managerPerms);
        $this->assertContains('product.cost_view', $managerPerms);
        $this->assertContains('inventory.adjust', $managerPerms);
        $this->assertContains('report.view', $managerPerms);
        $this->assertContains('staff.manage', $managerPerms);
        $this->assertCount(17, $managerPerms);
    }

    /** UT-ENUM-03: Kiểm thử đồ thị chuyển trạng thái một chiều 7 trạng thái OrderStatus */
    public function test_order_status_directed_graph_allows_valid_transitions_and_blocks_illegal_jumps(): void
    {
        $this->assertTrue(OrderStatus::AwaitingPayment->canTransitionTo(OrderStatus::Pending));
        $this->assertTrue(OrderStatus::AwaitingPayment->canTransitionTo(OrderStatus::Cancelled));
        $this->assertTrue(OrderStatus::Pending->canTransitionTo(OrderStatus::Confirmed));
        $this->assertTrue(OrderStatus::Confirmed->canTransitionTo(OrderStatus::Shipping));
        $this->assertTrue(OrderStatus::Shipping->canTransitionTo(OrderStatus::Completed));
        $this->assertTrue(OrderStatus::Shipping->canTransitionTo(OrderStatus::Returned));

        // Chặn nhảy cóc hoặc đảo ngược trạng thái cuối
        $this->assertFalse(OrderStatus::Pending->canTransitionTo(OrderStatus::Completed));
        $this->assertFalse(OrderStatus::Shipping->canTransitionTo(OrderStatus::Cancelled));
        $this->assertSame([], OrderStatus::Completed->next());
        $this->assertSame([], OrderStatus::Cancelled->next());
        $this->assertSame([], OrderStatus::Returned->next());
    }

    /** UT-ENUM-04: Kiểm thử điều kiện khách hàng được phép tự hủy đơn trước khi xuất kho */
    public function test_order_status_customer_cancellable_only_before_shipping(): void
    {
        $this->assertTrue(OrderStatus::AwaitingPayment->customerCancellable());
        $this->assertTrue(OrderStatus::Pending->customerCancellable());
        $this->assertTrue(OrderStatus::Confirmed->customerCancellable());

        $this->assertFalse(OrderStatus::Shipping->customerCancellable());
        $this->assertFalse(OrderStatus::Completed->customerCancellable());
        $this->assertFalse(OrderStatus::Cancelled->customerCancellable());
        $this->assertFalse(OrderStatus::Returned->customerCancellable());
    }

    /** UT-ENUM-05: Kiểm thử bộ tính phí vận chuyển ShippingFeeCalculator (ngưỡng 500.000₫) */
    public function test_shipping_fee_calculator_applies_500k_freeship_threshold_and_zero_cart_rule(): void
    {
        config([
            'shop.free_shipping_from' => 500000,
            'shop.shipping_fee'       => 30000,
        ]);
        $calc = new ShippingFeeCalculator();

        $this->assertSame(0, $calc->calculate(0));
        $this->assertSame(0, $calc->calculate(-10000));
        $this->assertSame(30000, $calc->calculate(1));
        $this->assertSame(30000, $calc->calculate(499999));
        $this->assertSame(0, $calc->calculate(500000));
        $this->assertSame(0, $calc->calculate(28990000));
    }

    /** UT-MOD-01: Kiểm thử thuộc tính tính toán của ProductVariant (final_price, discount_percent, available, name) */
    public function test_product_variant_computes_final_price_discount_percent_available_and_name(): void
    {
        $v1 = new ProductVariant([
            'color'      => 'Titan Tự Nhiên',
            'config'     => '256GB',
            'price'      => 10000000,
            'sale_price' => 8500000,
            'on_hand'    => 10,
            'reserved'   => 3,
        ]);
        $this->assertSame(8500000, $v1->final_price);
        $this->assertSame(15, $v1->discount_percent);
        $this->assertSame(7, $v1->available);
        $this->assertSame('Titan Tự Nhiên - 256GB', $v1->name);

        // Khi sale_price = null hoặc >= price và reserved > on_hand
        $v2 = new ProductVariant([
            'color'      => null,
            'config'     => null,
            'price'      => 5000000,
            'sale_price' => 5000000,
            'on_hand'    => 2,
            'reserved'   => 5,
        ]);
        $this->assertSame(5000000, $v2->final_price);
        $this->assertSame(0, $v2->discount_percent);
        $this->assertSame(0, $v2->available);
        $this->assertSame('Tiêu chuẩn', $v2->name);
    }

    /** UT-MOD-02: Kiểm thử các phương thức nghiệp vụ trên thực thể Order */
    public function test_order_model_can_pay_with_momo_formatted_address_and_append_status_history(): void
    {
        $order = new Order([
            'status'           => OrderStatus::AwaitingPayment,
            'payment_method'   => PaymentMethod::Momo,
            'payment_status'   => PaymentStatus::Unpaid,
            'expires_at'       => Carbon::now()->addMinutes(10),
            'shipping_address' => [
                'street'   => 'Số 55 Giải Phóng',
                'ward'     => 'Phường Đồng Tâm',
                'province' => 'Hà Nội',
            ],
            'status_history'   => [],
        ]);

        $this->assertTrue($order->canPayWithMomo());
        $this->assertSame('Số 55 Giải Phóng, Phường Đồng Tâm, Hà Nội', $order->formattedShippingAddress());

        $history = $order->appendStatusHistory('awaiting_payment', 'pending', null, 'MoMo OK');
        $this->assertCount(1, $history);
        $this->assertSame('Hệ thống', $history[0]['by']);
        $this->assertSame('pending', $history[0]['to']);

        // Hết hạn 15 phút -> không cho phép thanh toán lại MoMo
        $order->expires_at = Carbon::now()->subSecond();
        $this->assertFalse($order->canPayWithMomo());
    }

    /** UT-POL-01: Kiểm thử CartItemPolicy và OrderPolicy chống truy cập trái phép IDOR */
    public function test_cart_item_policy_and_order_policy_prevent_idor_unauthorized_access(): void
    {
        $owner = new User(['full_name' => 'Chủ sở hữu']);
        $owner->id = 10;
        $owner->role = RoleCode::Customer;

        $intruder = new User(['full_name' => 'Tài khoản khác']);
        $intruder->id = 20;
        $intruder->role = RoleCode::Customer;

        $staff = new User(['full_name' => 'Nhân viên']);
        $staff->id = 30;
        $staff->role = RoleCode::Staff;

        $cartItem = new CartItem(['user_id' => 10, 'quantity' => 1]);
        $cartPolicy = new CartItemPolicy();
        $this->assertTrue($cartPolicy->update($owner, $cartItem));
        $this->assertFalse($cartPolicy->update($intruder, $cartItem));
        $this->assertFalse($cartPolicy->delete($intruder, $cartItem));

        $order = new Order([
            'user_id'        => 10,
            'status'         => OrderStatus::AwaitingPayment,
            'payment_method' => PaymentMethod::Momo,
            'payment_status' => PaymentStatus::Unpaid,
            'expires_at'     => Carbon::now()->addMinutes(15),
        ]);
        $orderPolicy = new OrderPolicy();

        $this->assertTrue($orderPolicy->view($owner, $order));
        $this->assertFalse($orderPolicy->view($intruder, $order));
        $this->assertTrue($orderPolicy->view($staff, $order));

        $this->assertTrue($orderPolicy->pay($owner, $order));
        $this->assertFalse($orderPolicy->pay($intruder, $order));

        $this->assertTrue($orderPolicy->cancel($owner, $order));
        $this->assertFalse($orderPolicy->cancel($intruder, $order));
    }
}
