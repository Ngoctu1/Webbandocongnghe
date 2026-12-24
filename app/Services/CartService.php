<?php

namespace App\Services;

use App\Exceptions\OutOfStockException;
use App\Exceptions\ProductUnavailableException;
use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Support\Collection;

class CartService
{
    public function getItems(User $user): Collection
    {
        return $user->cartItems()->with('variant.product')->orderBy('id')->get();
    }

    public function add(User $user, int $variantId, int $qty): CartItem
    {
        $variant = ProductVariant::with('product')->find($variantId);
        if (! $variant || ! $variant->product || (int) $variant->product->status !== 1 || $variant->final_price <= 0) {
            throw new ProductUnavailableException('Sản phẩm hiện không còn mở bán.');
        }

        $item = $user->cartItems()->firstOrNew(['variant_id' => $variantId]);
        $newQty = (int) ($item->exists ? $item->quantity : 0) + $qty;

        if ($newQty > 10) {
            throw new OutOfStockException($variantId, 'Mỗi phiên bản sản phẩm chỉ được mua tối đa 10 chiếc trong một đơn.');
        }

        if ($newQty > $variant->available) {
            throw new OutOfStockException($variantId, "Chỉ còn {$variant->available} sản phẩm trong kho.");
        }

        $item->quantity = $newQty;
        $item->save();

        return $item;
    }

    public function updateQuantity(CartItem $item, int $qty): void
    {
        $variant = $item->variant()->with('product')->first();
        if (! $variant || ! $variant->product || (int) $variant->product->status !== 1) {
            throw new ProductUnavailableException('Sản phẩm không còn kinh doanh.');
        }

        if ($qty > $variant->available) {
            throw new OutOfStockException($variant->id, "Chỉ còn {$variant->available} sản phẩm trong kho.");
        }

        $item->update(['quantity' => $qty]);
    }

    public function count(User $user): int
    {
        return (int) $user->cartItems()->sum('quantity');
    }

    public function subtotal(Collection $items): int
    {
        return (int) $items->sum(fn (CartItem $item) => ($item->variant?->final_price ?? 0) * $item->quantity);
    }

    public function invalidItems(Collection $items): Collection
    {
        return $items->filter(fn (CartItem $item) => $item->invalidReason() !== null);
    }
}
