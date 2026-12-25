<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VariantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $variant = $this->route('variant');
        $variantId = is_object($variant) ? $variant->id : $variant;

        return [
            'sku'        => ['required', 'string', 'max:60', Rule::unique('product_variants', 'sku')->ignore($variantId)],
            'color'      => ['nullable', 'string', 'max:50'],
            'config'     => ['nullable', 'string', 'max:100'],
            'price'      => ['nullable', 'integer', 'min:0'],
            'sale_price' => ['nullable', 'integer', 'min:0'],
            'cost_price' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function permittedData(): array
    {
        $user = $this->user();
        $data = [
            'sku'    => trim((string) $this->input('sku')),
            'color'  => $this->filled('color') ? trim((string) $this->input('color')) : null,
            'config' => $this->filled('config') ? trim((string) $this->input('config')) : null,
        ];

        if ($user && $user->hasPermission('product.price')) {
            if ($this->has('price')) {
                $data['price'] = (int) ($this->input('price') ?? 0);
            }
            if ($this->has('sale_price')) {
                $data['sale_price'] = $this->filled('sale_price') ? (int) $this->input('sale_price') : null;
            }
        }

        if ($user && $user->hasPermission('product.cost_view') && $this->has('cost_price')) {
            $data['cost_price'] = $this->filled('cost_price') ? (int) $this->input('cost_price') : null;
        }

        return $data;
    }

    public function after(): array
    {
        return [function ($validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $variant = $this->route('variant');
            $data = $this->permittedData();
            $price = $data['price'] ?? ($variant?->price ?? 0);
            $cost = array_key_exists('cost_price', $data) ? $data['cost_price'] : $variant?->cost_price;
            $sale = array_key_exists('sale_price', $data) ? $data['sale_price'] : $variant?->sale_price;

            if ($price > 0 && $cost !== null && $price <= $cost) {
                $validator->errors()->add('price', 'Giá gốc phải lớn hơn giá vốn.');
            }
            if ($sale !== null && $sale > 0) {
                if ($sale >= $price) {
                    $validator->errors()->add('sale_price', 'Giá khuyến mãi phải nhỏ hơn giá gốc.');
                }
                if ($cost !== null && $sale <= $cost) {
                    $validator->errors()->add('sale_price', 'Giá khuyến mãi phải lớn hơn giá vốn.');
                }
            }
        }];
    }
}
