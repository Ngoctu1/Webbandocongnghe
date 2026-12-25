<?php

namespace Tests\Unit;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\EmptyCartException;
use App\Exceptions\OutOfStockException;
use App\Exceptions\ProductUnavailableException;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\CartService;
use App\Services\CheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartAndCheckoutServiceUnitTest extends TestCase
{
    use RefreshDatabase;

    private CartService $cartService;
    private CheckoutService $checkoutService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cartService = app(CartService::class);
        $this->checkoutService = app(CheckoutService::class);
    }

    private function seedVariant(string $sku = 'SKU-01', int $price = 400000, ?int $salePrice = null, int $stock = 15, int $status = 1): ProductVariant
    {
        $cat = Category::firstOrCreate(['slug' => 'phu-kien'], ['name' => 'Phụ kiện', 'sort_order' => 1]);
        $product = Product::create([
            'category_id'     => $cat->id,
            'brand'           => 'Anker',
            'name'            => 'Sạc nhanh '.$sku,
            'slug'            => 'sac-nhanh-'.strtolower($sku),
            'warranty_months' => 12,
            'status'          => $status,
        ]);

        return $product->variants()->create([
            'sku'        => $sku,
            'color'      => 'Trắng',
            'config'     => '65W',
            'price'      => $price,
            'sale_price' => $salePrice,
            'cost_price' => 250000,
            'on_hand'    => $stock,
            'reserved'   => 0,
        ]);
    }

    /** UT-CART-01: Thêm trùng biến thể tự động cộng dồn số lượng và tính đúng subtotal */
    public function test_cart_add_merges_duplicate_variant_and_computes_subtotal_and_count(): void
    {
        $user = User::factory()->create();
        $variant = $this->seedVariant(price: 500000, salePrice: 450000, stock: 10);

        $this->cartService->add($user, $variant->id, 2);
        $this->cartService->add($user, $variant->id, 3);

        $items = $this->cartService->getItems($user);
        $this->assertCount(1, $items);
        $this->assertSame(5, $this->cartService->count($user));
        $this->assertSame(2250000, $this->cartService->subtotal($items));
    }

    /** UT-CART-02: Chặn mua quá 10 chiếc trên một biến thể hoặc vượt tồn khả dụng */
    public function test_cart_add_enforces_max_10_items_per_variant_and_available_stock_ceiling(): void
    {
        $user = User::factory()->create();
        $richStock = $this->seedVariant(sku: 'SKU-MAX10', stock: 25);

        $this->cartService->add($user, $richStock->id, 10);

        try {
            $this->cartService->add($user, $richStock->id, 1);
            $this->fail('Expected OutOfStockException when exceeding 10 items per variant.');
        } catch (OutOfStockException $e) {
            $this->assertStringContainsString('tối đa 10', $e->getMessage());
        }

        $lowStock = $this->seedVariant(sku: 'SKU-LOW2', stock: 2);
        $this->expectException(OutOfStockException::class);
        $this->cartService->add($user, $lowStock->id, 3);
    }

    /** UT-CART-03: Chặn thêm sản phẩm ẩn (status=0) và phát hiện dòng giỏ bất hợp lệ invalidItems */
    public function test_cart_rejects_hidden_or_unpriced_product_and_flags_invalid_items(): void
    {
        $user = User::factory()->create();
        $hiddenVariant = $this->seedVariant(sku: 'SKU-HIDDEN', status: 0);

        try {
            $this->cartService->add($user, $hiddenVariant->id, 1);
            $this->fail('Expected ProductUnavailableException for hidden product.');
        } catch (ProductUnavailableException) {
            $this->assertSame(0, $this->cartService->count($user));
        }

        // Thêm khi còn hàng, sau đó tồn kho giảm xuống thấp hơn số lượng trong giỏ
        $activeVariant = $this->seedVariant(sku: 'SKU-DROP', stock: 5);
        $this->cartService->add($user, $activeVariant->id, 4);
        $activeVariant->update(['reserved' => 3]); // available chỉ còn 2 < 4

        $items = $this->cartService->getItems($user);
        $invalid = $this->cartService->invalidItems($items);
        $this->assertCount(1, $invalid);
        $this->assertStringContainsString('Chỉ còn 2', $invalid->first()->invalidReason());
    }

    /** UT-CHK-01: Đặt hàng COD chụp cứng Snapshot bất biến, miễn phí ship (>=500k) và xóa sạch giỏ */
    public function test_place_order_cod_creates_immutable_snapshot_free_shipping_payment_and_clears_cart(): void
    {
        $user = User::factory()->create();
        $variant = $this->seedVariant(sku: 'IP16-SNAP', price: 30000000, salePrice: 28000000, stock: 5);
        $this->cartService->add($user, $variant->id, 1);

        $order = $this->checkoutService->placeOrder($user, [
            'receiver_name'  => 'Nguyễn Ngọc Tú',
            'phone'          => '0912345678',
            'province'       => 'Hà Nội',
            'ward'           => 'Phường Đồng Tâm',
            'street'         => 'Số 55 Giải Phóng',
            'payment_method' => 'cod',
            'save_address'   => true,
        ]);

        // Sau khi đặt hàng, Quản lý đổi tên và tăng giá sản phẩm gốc trên danh mục
        $variant->product->update(['name' => 'Tên Đã Thay Đổi Sau Khi Mua']);
        $variant->update(['price' => 39000000, 'sale_price' => null]);

        $order->refresh();
        $item = $order->items->first();
        $this->assertStringStartsWith('DH', $order->code);
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame(PaymentMethod::Cod, $order->payment_method);
        $this->assertSame(PaymentStatus::Unpaid, $order->payment_status);
        $this->assertSame(28000000, $order->subtotal);
        $this->assertSame(0, $order->shipping_fee);
        $this->assertSame(28000000, $order->total);

        // Snapshot lịch sử đơn hàng giữ nguyên giá và tên lúc mua
        $this->assertSame('Sạc nhanh IP16-SNAP', $item->product_name);
        $this->assertSame(28000000, $item->unit_price);
        $this->assertSame(1, $variant->fresh()->reserved);
        $this->assertSame(0, $user->cartItems()->count());
        $this->assertSame('Số 55 Giải Phóng', $user->fresh()->default_address['street']);
    }

    /** UT-CHK-02: Đặt hàng Ví MoMo dưới 500k tính phí ship 30.000₫, gán awaiting_payment và TTL 15 phút */
    public function test_place_order_momo_sets_awaiting_payment_15_min_ttl_and_30k_shipping_under_500k(): void
    {
        $user = User::factory()->create();
        $variant = $this->seedVariant(sku: 'CABLE-200K', price: 200000, stock: 5);
        $this->cartService->add($user, $variant->id, 2); // subtotal = 400.000 < 500.000

        $order = $this->checkoutService->placeOrder($user, [
            'receiver_name'  => 'Hoàng Nhất Song',
            'phone'          => '0988777666',
            'province'       => 'Hà Nội',
            'ward'           => 'Bách Khoa',
            'street'         => '1 Đại Cồ Việt',
            'payment_method' => 'momo',
        ]);

        $this->assertSame(OrderStatus::AwaitingPayment, $order->status);
        $this->assertSame(400000, $order->subtotal);
        $this->assertSame(30000, $order->shipping_fee);
        $this->assertSame(430000, $order->total);
        $this->assertNotNull($order->expires_at);
        $this->assertTrue($order->expires_at->isFuture());
    }

    /** UT-CHK-03: Đặt hàng khi giỏ hàng rỗng ném EmptyCartException */
    public function test_place_order_throws_empty_cart_exception_when_cart_has_no_items(): void
    {
        $user = User::factory()->create();

        $this->expectException(EmptyCartException::class);
        $this->checkoutService->placeOrder($user, [
            'receiver_name'  => 'Test',
            'phone'          => '0912345678',
            'province'       => 'Hà Nội',
            'ward'           => 'Đồng Tâm',
            'street'         => '55 Giải Phóng',
            'payment_method' => 'cod',
        ]);
    }

    /** UT-CHK-04: Giao dịch ACID tự động Rollback giữ kho của biến thể 1 nếu biến thể 2 hết hàng */
    public function test_place_order_rolls_back_all_reservations_if_any_item_is_out_of_stock(): void
    {
        $user = User::factory()->create();
        $v1 = $this->seedVariant(sku: 'OK-ITEM', price: 300000, stock: 5);
        $v2 = $this->seedVariant(sku: 'RACE-ITEM', price: 300000, stock: 2);

        $this->cartService->add($user, $v1->id, 2);
        $this->cartService->add($user, $v2->id, 2);

        // Giả lập khách khác vừa đặt mất 1 chiếc của v2 ngay trước khi bấm Đặt hàng
        $v2->update(['reserved' => 1]); // available chỉ còn 1 < 2

        try {
            $this->checkoutService->placeOrder($user, [
                'receiver_name'  => 'Test Rollback',
                'phone'          => '0912345678',
                'province'       => 'Hà Nội',
                'ward'           => 'Đồng Tâm',
                'street'         => '55 Giải Phóng',
                'payment_method' => 'cod',
            ]);
            $this->fail('Expected OutOfStockException.');
        } catch (OutOfStockException) {
            // Biến thể v1 không bị treo reserved nhờ DB::transaction Rollback toàn phần
            $this->assertSame(0, $v1->fresh()->reserved);
            $this->assertSame(1, $v2->fresh()->reserved);
            $this->assertSame(2, $user->cartItems()->count());
        }
    }
}
