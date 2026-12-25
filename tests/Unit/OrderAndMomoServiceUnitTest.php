<?php

namespace Tests\Unit;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentRecordStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\InvalidOrderTransitionException;
use App\Exceptions\MomoException;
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

class OrderAndMomoServiceUnitTest extends TestCase
{
    use RefreshDatabase;

    private OrderService $orderService;
    private MomoService $momoService;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.momo.partner_code' => 'MOMO_PARTNER_TEST',
            'services.momo.access_key'   => 'ACCESS_KEY_TEST',
            'services.momo.secret_key'   => 'SECRET_KEY_UNIT_TEST_123456',
            'services.momo.endpoint'     => 'https://test-payment.momo.vn',
        ]);
        $this->orderService = app(OrderService::class);
        $this->momoService = app(MomoService::class);
    }

    private function createOrderWithReservedVariant(PaymentMethod $method = PaymentMethod::Cod, OrderStatus $status = OrderStatus::Pending): array
    {
        $user = User::factory()->create();
        $cat = Category::create(['name' => 'Âm thanh', 'slug' => 'am-thanh', 'sort_order' => 1]);
        $product = Product::create([
            'category_id'     => $cat->id,
            'brand'           => 'Sony',
            'name'            => 'Sony WH-1000XM5',
            'slug'            => 'sony-wh-1000xm5',
            'warranty_months' => 12,
            'status'          => 1,
        ]);
        $variant = $product->variants()->create([
            'sku'        => 'SONY-UT-01',
            'color'      => 'Đen',
            'config'     => 'ANC',
            'price'      => 6000000,
            'cost_price' => 5000000,
            'on_hand'    => 10,
            'reserved'   => 2,
        ]);

        $order = Order::create([
            'code'             => 'DH261225000101',
            'user_id'          => $user->id,
            'status'           => $status,
            'payment_method'   => $method,
            'payment_status'   => PaymentStatus::Unpaid,
            'subtotal'         => 12000000,
            'shipping_fee'     => 0,
            'total'            => 12000000,
            'shipping_address' => ['receiver_name' => 'A', 'phone' => '0912345678', 'province' => 'HN', 'ward' => 'P1', 'street' => '55 GP'],
            'status_history'   => [],
            'expires_at'       => $method === PaymentMethod::Momo ? now()->addMinutes(15) : null,
        ]);

        $order->items()->create([
            'variant_id'   => $variant->id,
            'product_name' => 'Sony WH-1000XM5',
            'variant_name' => 'Đen - ANC',
            'sku'          => $variant->sku,
            'unit_price'   => 6000000,
            'quantity'     => 2,
            'line_total'   => 12000000,
        ]);

        $payment = $order->payments()->create([
            'method'           => $method,
            'amount'           => 12000000,
            'status'           => PaymentRecordStatus::Pending,
            'gateway_order_id' => $method === PaymentMethod::Momo ? 'DH261225000101-1700000000-111' : null,
            'request_id'       => 'req-uuid-001',
        ]);

        return [$order, $variant, $payment];
    }

    /** UT-ORD-01: Chốt chặn tài chính cấm chuyển đơn COD sang Completed khi chưa xác nhận thu tiền */
    public function test_order_service_blocks_cod_completion_when_payment_status_is_still_unpaid(): void
    {
        [$order] = $this->createOrderWithReservedVariant(PaymentMethod::Cod, OrderStatus::Shipping);

        $this->expectException(InvalidOrderTransitionException::class);
        $this->orderService->changeStatus($order, OrderStatus::Completed, null, 'Thử hoàn tất khi chưa thu COD');
    }

    /** UT-ORD-02: Hủy đơn hàng ở trạng thái trước xuất kho hoàn trả reserved và hủy Payment pending */
    public function test_order_service_cancelling_order_releases_reserved_stock_and_marks_pending_payment_failed(): void
    {
        [$order, $variant, $payment] = $this->createOrderWithReservedVariant(PaymentMethod::Cod, OrderStatus::Confirmed);

        $this->orderService->cancel($order, null, 'Khách đổi ý');

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertNotNull($order->fresh()->cancelled_at);
        $this->assertSame(0, $variant->fresh()->reserved);
        $this->assertSame(PaymentRecordStatus::Failed, $payment->fresh()->status);
    }

    /** UT-MOMO-01: Kiểm thử hàm ký số MomoService::sign sắp xếp khóa a-z và băm chuẩn HMAC-SHA256 */
    public function test_momo_sign_sorts_parameters_alphabetically_and_generates_deterministic_hmac_sha256(): void
    {
        $sig1 = $this->momoService->sign(['orderId' => 'DH01', 'amount' => '500000', 'accessKey' => 'AK']);
        $sig2 = $this->momoService->sign(['accessKey' => 'AK', 'amount' => '500000', 'orderId' => 'DH01']);

        $expected = hash_hmac('sha256', 'accessKey=AK&amount=500000&orderId=DH01', 'SECRET_KEY_UNIT_TEST_123456');
        $this->assertSame($expected, $sig1);
        $this->assertSame($sig1, $sig2);
    }

    /** UT-MOMO-02: Xác thực chữ ký Callback chấp nhận gói tin hợp lệ và từ chối ngay khi sửa số tiền */
    public function test_momo_verify_callback_signature_accepts_valid_hmac_and_rejects_tampered_amount(): void
    {
        $payload = [
            'partnerCode'  => 'MOMO_PARTNER_TEST',
            'orderId'      => 'DH261225000101-1700000000-111',
            'requestId'    => 'req-uuid-001',
            'amount'       => '12000000',
            'orderInfo'    => 'Thanh toan don hang',
            'orderType'    => 'momo_wallet',
            'transId'      => '4012345678',
            'resultCode'   => '0',
            'message'      => 'Thành công',
            'payType'      => 'qr',
            'responseTime' => '1735100000000',
            'extraData'    => '',
        ];
        $payload['signature'] = $this->momoService->buildCallbackSignature($payload);

        $this->assertTrue($this->momoService->verifyCallbackSignature($payload));

        // Kẻ tấn công giả mạo sửa amount từ 12.000.000 xuống 12.000 nhưng giữ chữ ký cũ
        $tampered = $payload;
        $tampered['amount'] = '12000';
        $this->assertFalse($this->momoService->verifyCallbackSignature($tampered));
    }

    /** UT-MOMO-03: applyResult đảm bảo bất biến Idempotent và chặn gói tin lệch tổng tiền đơn hàng */
    public function test_momo_apply_result_is_idempotent_and_rejects_amount_mismatch(): void
    {
        [$order, , $payment] = $this->createOrderWithReservedVariant(PaymentMethod::Momo, OrderStatus::AwaitingPayment);

        // Trường hợp chữ ký đúng nhưng số tiền MoMo báo về khác số tiền bản ghi Payment -> từ chối
        $wrongAmountPayload = [
            'partnerCode'  => 'MOMO_PARTNER_TEST',
            'orderId'      => $payment->gateway_order_id,
            'requestId'    => $payment->request_id,
            'amount'       => '1000',
            'orderInfo'    => 'Test',
            'orderType'    => 'momo_wallet',
            'transId'      => '4099999991',
            'resultCode'   => '0',
            'message'      => 'OK',
            'payType'      => 'qr',
            'responseTime' => '1735100000000',
            'extraData'    => '',
        ];
        $this->assertNull($this->momoService->applyResult($wrongAmountPayload));
        $this->assertSame(PaymentStatus::Unpaid, $order->fresh()->payment_status);

        // Gói tin đúng số tiền gọi lặp 2 lần (Redirect + IPN đến cùng lúc) -> chỉ chuyển trạng thái 1 lần
        $validPayload = $wrongAmountPayload;
        $validPayload['amount'] = '12000000';

        $this->momoService->applyResult($validPayload);
        $this->momoService->applyResult($validPayload);

        $order->refresh();
        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertCount(1, $order->status_history);
    }

    /** UT-MOMO-04: createPayment xử lý an toàn khi cổng MoMo trả mã lỗi từ chối giao dịch */
    public function test_momo_create_payment_handles_gateway_error_and_marks_payment_failed(): void
    {
        Http::fake([
            '*/v2/gateway/api/create' => Http::response([
                'resultCode' => 1001,
                'message'    => 'Tài khoản ví không đủ số dư',
            ], 200),
        ]);

        [$order] = $this->createOrderWithReservedVariant(PaymentMethod::Momo, OrderStatus::AwaitingPayment);

        try {
            $this->momoService->createPayment($order);
            $this->fail('Expected MomoException when gateway rejects payment.');
        } catch (MomoException $e) {
            $this->assertStringContainsString('không đủ số dư', $e->getMessage());
            $latest = $order->payments()->latest('id')->first();
            $this->assertSame(PaymentRecordStatus::Failed, $latest->status);
            $this->assertSame(1001, $latest->result_code);
        }
    }

    /** UT-MOMO-05: Job CancelExpiredOrders đối soát query MoMo thấy khách đã trả tiền thì bảo vệ đơn không hủy */
    public function test_cancel_expired_orders_job_preserves_order_if_momo_query_confirms_paid(): void
    {
        config(['services.momo.simulated' => false]);
        [$order, $variant, $payment] = $this->createOrderWithReservedVariant(PaymentMethod::Momo, OrderStatus::AwaitingPayment);
        $order->update(['expires_at' => now()->subMinutes(2)]);

        Http::fake([
            '*/v2/gateway/api/query' => Http::response([
                'orderId'    => $payment->gateway_order_id,
                'amount'     => 12000000,
                'transId'    => '4088888888',
                'resultCode' => 0,
                'message'    => 'Giao dịch thành công',
            ], 200),
        ]);

        (new CancelExpiredOrders())->handle($this->momoService, $this->orderService);

        $order->refresh();
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertSame(2, $variant->fresh()->reserved);
    }
}
