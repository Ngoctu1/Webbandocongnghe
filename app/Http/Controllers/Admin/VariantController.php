<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\VariantRequest;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;

class VariantController extends Controller
{
    public function store(VariantRequest $request, Product $product)
    {
        $data = $request->permittedData();
        $data['price'] = $data['price'] ?? 0;
        $data['on_hand'] = 0;
        $data['reserved'] = 0;

        $product->variants()->create($data);

        return back()->with('success', 'Đã thêm phiên bản mới.');
    }

    public function update(VariantRequest $request, ProductVariant $variant)
    {
        $variant->update($request->permittedData());

        return back()->with('success', "Đã cập nhật phiên bản {$variant->sku}.");
    }

    public function destroy(ProductVariant $variant)
    {
        if ($variant->on_hand > 0 || $variant->reserved > 0) {
            return back()->withErrors(['variant' => 'Không thể xóa phiên bản đang còn tồn kho hoặc đang giữ hàng cho đơn.']);
        }

        if (OrderItem::where('variant_id', $variant->id)->exists()) {
            return back()->withErrors(['variant' => 'Phiên bản đã từng bán trong đơn hàng nên không thể xóa.']);
        }

        $variant->delete();

        return back()->with('success', 'Đã xóa phiên bản.');
    }
}
