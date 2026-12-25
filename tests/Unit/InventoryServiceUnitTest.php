<?php

namespace Tests\Unit;

use App\Exceptions\OutOfStockException;
use App\Models\Category;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class InventoryServiceUnitTest extends TestCase
{
    use RefreshDatabase;

    private InventoryService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(InventoryService::class);
    }

    private function makeVariant(int $onHand = 10, int $reserved = 0): ProductVariant
    {
        $cat = Category::create(['name' => 'Laptop', 'slug' => 'laptop', 'sort_order' => 1]);
        $product = Product::create([
            'category_id'     => $cat->id,
            'brand'           => 'ASUS',
            'name'            => 'ROG Strix G16',
            'slug'            => 'rog-strix-g16',
            'warranty_months' => 24,
            'status'          => 1,
        ]);

        return $product->variants()->create([
            'sku'        => 'ROG-UT-01',
            'color'      => 'Xám',
            'config'     => '16GB/512GB',
            'price'      => 32000000,
            'cost_price' => 27000000,
            'on_hand'    => $onHand,
            'reserved'   => $reserved,
        ]);
    }

    /** UT-INV-01: Giữ kho nguyên tử tăng reserved và giảm available khi đủ hàng */
    public function test_reserve_increments_reserved_and_reduces_available_when_stock_sufficient(): void
    {
        $variant = $this->makeVariant(onHand: 10, reserved: 2);

        $this->service->reserve($variant->id, 3, 'ROG Strix G16');

        $variant->refresh();
        $this->assertSame(10, $variant->on_hand);
        $this->assertSame(5, $variant->reserved);
        $this->assertSame(5, $variant->available);
    }

    /** UT-INV-02: Giữ kho ném OutOfStockException khi số lượng đặt vượt quá (on_hand - reserved) */
    public function test_reserve_throws_out_of_stock_exception_when_quantity_exceeds_available(): void
    {
        $variant = $this->makeVariant(onHand: 5, reserved: 4);

        try {
            $this->service->reserve($variant->id, 2, 'ROG Strix G16');
            $this->fail('Expected OutOfStockException was not thrown.');
        } catch (OutOfStockException $e) {
            $this->assertSame($variant->id, $e->variantId);
            $this->assertStringContainsString('chỉ còn 1', $e->getMessage());
        }

        $this->assertSame(4, $variant->fresh()->reserved);
    }

    /** UT-INV-03: Nhả kho tạm giữ (release) hoàn trả chính xác số lượng khi hủy đơn */
    public function test_release_decrements_reserved_safely_on_order_cancellation(): void
    {
        $variant = $this->makeVariant(onHand: 8, reserved: 5);

        $this->service->release($variant->id, 3);

        $variant->refresh();
        $this->assertSame(8, $variant->on_hand);
        $this->assertSame(2, $variant->reserved);
        $this->assertSame(6, $variant->available);
    }

    /** UT-INV-04: Xuất kho giao hàng (ship) khấu trừ đồng thời cả on_hand và reserved */
    public function test_ship_deducts_both_on_hand_and_reserved_atomically(): void
    {
        $variant = $this->makeVariant(onHand: 10, reserved: 4);
        $orderItem = new OrderItem([
            'variant_id'   => $variant->id,
            'product_name' => 'ROG Strix G16',
            'quantity'     => 3,
        ]);

        $this->service->ship($orderItem);

        $variant->refresh();
        $this->assertSame(7, $variant->on_hand);
        $this->assertSame(1, $variant->reserved);
        $this->assertSame(6, $variant->available);
    }

    /** UT-INV-05: Nhập kho bổ sung (receive) cộng dồn tồn thực tế on_hand an toàn */
    public function test_receive_adds_positive_stock_with_row_lock(): void
    {
        $variant = $this->makeVariant(onHand: 4, reserved: 1);

        $this->service->receive($variant->id, 6);

        $variant->refresh();
        $this->assertSame(10, $variant->on_hand);
        $this->assertSame(1, $variant->reserved);
        $this->assertSame(9, $variant->available);
    }

    /** UT-INV-06: Điều chỉnh kiểm kê (adjust) chặn delta = 0 và chặn giảm on_hand xuống dưới reserved */
    public function test_adjust_updates_on_hand_and_rejects_zero_delta_or_dropping_below_reserved(): void
    {
        $variant = $this->makeVariant(onHand: 6, reserved: 4);

        // Điều chỉnh giảm hợp lệ (-2 -> newOnHand = 4 >= reserved = 4)
        $this->service->adjust($variant->id, -2);
        $this->assertSame(4, $variant->fresh()->on_hand);

        // Điều chỉnh bằng 0 -> từ chối
        try {
            $this->service->adjust($variant->id, 0);
            $this->fail('Expected InvalidArgumentException for delta = 0.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('khác 0', $e->getMessage());
        }

        // Điều chỉnh giảm xâm phạm lượng hàng đang giữ cho khách (-1 -> newOnHand = 3 < reserved = 4)
        $this->expectException(InvalidArgumentException::class);
        $this->service->adjust($variant->id, -1);
    }
}
