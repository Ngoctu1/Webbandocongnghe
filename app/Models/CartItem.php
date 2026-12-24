<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CartItem extends Model
{
    protected $fillable = [
        'user_id',
        'variant_id',
        'quantity',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function invalidReason(): ?string
    {
        $variant = $this->variant;
        if (! $variant) {
            return 'Phiên bản sản phẩm đã ngừng kinh doanh.';
        }
        $product = $variant->product;
        if (! $product || (int) $product->status !== 1) {
            return 'Sản phẩm hiện đã tạm ngừng bán.';
        }
        if ($variant->final_price <= 0) {
            return 'Sản phẩm chưa cập nhật giá bán.';
        }
        if ($variant->available <= 0) {
            return 'Sản phẩm đã hết hàng.';
        }
        if ($this->quantity > $variant->available) {
            return "Chỉ còn {$variant->available} sản phẩm trong kho.";
        }

        return null;
    }
}
