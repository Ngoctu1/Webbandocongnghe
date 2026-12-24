<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductVariant extends Model
{
    protected $fillable = [
        'product_id',
        'sku',
        'color',
        'config',
        'price',
        'sale_price',
        'cost_price',
        'on_hand',
        'reserved',
    ];

    protected $hidden = [
        'cost_price',
    ];

    protected function casts(): array
    {
        return [
            'price'      => 'integer',
            'sale_price' => 'integer',
            'cost_price' => 'integer',
            'on_hand'    => 'integer',
            'reserved'   => 'integer',
        ];
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function getFinalPriceAttribute(): int
    {
        return ($this->sale_price !== null && $this->sale_price > 0 && $this->sale_price < $this->price)
            ? (int) $this->sale_price
            : (int) $this->price;
    }

    public function getDiscountPercentAttribute(): int
    {
        if ($this->price <= 0 || $this->final_price >= $this->price) {
            return 0;
        }

        return (int) round((1 - $this->final_price / $this->price) * 100);
    }

    public function getAvailableAttribute(): int
    {
        return max(0, (int) $this->on_hand - (int) $this->reserved);
    }

    public function getNameAttribute(): string
    {
        $name = collect([$this->color, $this->config])->filter()->implode(' - ');

        return $name !== '' ? $name : 'Tiêu chuẩn';
    }
}
