<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = [
        'category_id',
        'brand',
        'name',
        'slug',
        'thumbnail',
        'description',
        'specs',
        'warranty_months',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'specs'           => 'array',
            'warranty_months' => 'integer',
            'status'          => 'integer',
        ];
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function variants()
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function scopeActive($query)
    {
        return $query->where('status', 1);
    }

    public function minFinalPrice(): int
    {
        $variants = ($this->relationLoaded('variants') ? $this->variants : $this->variants()->get())
            ->filter(fn (ProductVariant $variant) => $variant->final_price > 0);
        if ($variants->isEmpty()) {
            return 0;
        }

        return (int) $variants->min(fn (ProductVariant $v) => $v->final_price);
    }

    public function cheapestVariant(): ?ProductVariant
    {
        $variants = $this->relationLoaded('variants') ? $this->variants : $this->variants()->get();

        return $variants->filter(fn (ProductVariant $v) => $v->final_price > 0)
            ->sortBy(fn (ProductVariant $v) => $v->final_price)->first();
    }

    public function thumbnailUrl(): string
    {
        if ($this->thumbnail) {
            if (str_starts_with($this->thumbnail, 'http://') || str_starts_with($this->thumbnail, 'https://') || str_starts_with($this->thumbnail, 'data:')) {
                return $this->thumbnail;
            }

            $clean = ltrim($this->thumbnail, '/');
            if (str_starts_with($clean, 'images/')) {
                return asset($clean);
            }

            if (file_exists(public_path('images/'.$clean))) {
                return asset('images/'.$clean);
            }

            return asset('storage/'.$clean);
        }

        $label = rawurlencode(mb_substr($this->name, 0, 22));
        return "data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='480' height='360' viewBox='0 0 480 360'><defs><linearGradient id='g' x1='0' y1='0' x2='1' y2='1'><stop offset='0%' stop-color='%230f172a'/><stop offset='100%' stop-color='%231e3a8a'/></linearGradient></defs><rect width='480' height='360' fill='url(%23g)' rx='16'/><text x='50%' y='50%' dominant-baseline='middle' text-anchor='middle' fill='%23e2e8f0' font-family='Segoe UI,Arial,sans-serif' font-size='22' font-weight='600'>{$label}</text></svg>";
    }
}
