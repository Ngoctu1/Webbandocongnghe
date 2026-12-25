<?php

namespace App\Services;

use App\Exceptions\OutOfStockException;
use App\Models\OrderItem;
use App\Models\InventoryAdjustment;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class InventoryService
{
    public function reserve(int $variantId, int $qty, string $label = ''): void
    {
        $affected = ProductVariant::whereKey($variantId)
            ->whereRaw('on_hand - reserved >= ?', [$qty])
            ->update(['reserved' => DB::raw('reserved + '.(int) $qty)]);

        if ($affected === 0) {
            $variant = ProductVariant::find($variantId);
            $avail = $variant ? $variant->available : 0;
            $name = $label !== '' ? " ({$label})" : '';
            throw new OutOfStockException($variantId, "Sản phẩm{$name} chỉ còn {$avail} sản phẩm có thể đặt.");
        }
    }

    public function release(int $variantId, int $qty): void
    {
        ProductVariant::whereKey($variantId)
            ->where('reserved', '>=', $qty)
            ->update(['reserved' => DB::raw('reserved - '.(int) $qty)]);
    }

    public function ship(OrderItem $item): void
    {
        $qty = (int) $item->quantity;
        $affected = ProductVariant::whereKey($item->variant_id)
            ->where('on_hand', '>=', $qty)
            ->where('reserved', '>=', $qty)
            ->update([
                'on_hand'  => DB::raw('on_hand - '.$qty),
                'reserved' => DB::raw('reserved - '.$qty),
            ]);

        if ($affected === 0) {
            throw new OutOfStockException($item->variant_id, "Tồn kho không đủ để xuất cho {$item->product_name}.");
        }
    }

    public function receive(int $variantId, int $qty): void
    {
        DB::transaction(function () use ($variantId, $qty) {
            $variant = ProductVariant::whereKey($variantId)->lockForUpdate()->firstOrFail();
            $variant->update(['on_hand' => $variant->on_hand + $qty]);
        });
    }

    public function restockReturned(OrderItem $item): void
    {
        $variant = ProductVariant::whereKey($item->variant_id)->lockForUpdate()->firstOrFail();
        $variant->increment('on_hand', (int) $item->quantity);
    }

    public function adjust(int $variantId, int $delta, ?string $reason = null, ?int $userId = null): void
    {
        if ($delta === 0) {
            throw new InvalidArgumentException('Số lượng điều chỉnh phải khác 0.');
        }

        DB::transaction(function () use ($variantId, $delta, $reason, $userId) {
            $variant = ProductVariant::whereKey($variantId)->lockForUpdate()->firstOrFail();
            $newOnHand = $variant->on_hand + $delta;

            if ($newOnHand < $variant->reserved) {
                throw new InvalidArgumentException("Không thể giảm tồn thực xuống dưới số lượng đang giữ cho đơn ({$variant->reserved}).");
            }

            $variant->update(['on_hand' => $newOnHand]);
            InventoryAdjustment::create([
                'variant_id' => $variant->id,
                'sku' => $variant->sku,
                'user_id' => $userId,
                'quantity_before' => $newOnHand - $delta,
                'delta' => $delta,
                'quantity_after' => $newOnHand,
                'reason' => $reason ?: 'Điều chỉnh tồn kho',
            ]);
        });
    }
}
