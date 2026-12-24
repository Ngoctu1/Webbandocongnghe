<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::with(['category', 'variants'])->latest('id');

        if ($request->filled('q')) {
            $kw = trim((string) $request->input('q'));
            $query->where(function ($sub) use ($kw) {
                $sub->where('name', 'like', "%{$kw}%")
                    ->orWhere('brand', 'like', "%{$kw}%")
                    ->orWhereHas('variants', fn ($vq) => $vq->where('sku', 'like', "%{$kw}%"));
            });
        }
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->input('category_id'));
        }
        if ($request->filled('status')) {
            $query->where('status', (int) $request->input('status'));
        }

        $products = $query->paginate(20)->withQueryString();
        $categories = Category::orderBy('name')->get();

        return view('admin.products.index', compact('products', 'categories'));
    }

    public function create()
    {
        $categories = Category::with('parent')->orderBy('parent_id')->orderBy('sort_order')->get();

        return view('admin.products.create', compact('categories'));
    }

    public function store(ProductRequest $request)
    {
        $baseSlug = Str::slug($request->input('name'));
        $slug = $baseSlug;
        $counter = 2;
        while (Product::where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$counter++;
        }

        $thumbPath = null;
        if ($request->hasFile('thumbnail_file')) {
            $file = $request->file('thumbnail_file');
            $filename = $slug.'-'.time().'.'.$file->getClientOriginalExtension();
            $file->move(public_path('images/products'), $filename);
            $thumbPath = 'images/products/'.$filename;
        } elseif ($request->filled('thumbnail_url')) {
            $thumbPath = trim((string) $request->input('thumbnail_url'));
        }

        $product = Product::create([
            'category_id'     => $request->input('category_id'),
            'brand'           => trim((string) $request->input('brand')),
            'name'            => trim((string) $request->input('name')),
            'slug'            => $slug,
            'thumbnail'       => $thumbPath,
            'description'     => $request->input('description'),
            'specs'           => $request->parsedSpecs(),
            'warranty_months' => (int) $request->input('warranty_months'),
            'status'          => 0, // tạo mới ở trạng thái ẩn cho đến khi có biến thể & giá
        ]);

        return redirect()->route('admin.products.edit', $product)
            ->with('success', 'Đã tạo sản phẩm ở trạng thái Ẩn. Hãy thêm phiên bản (SKU, màu, cấu hình) bên dưới.');
    }

    public function edit(Product $product)
    {
        $product->load('variants');
        $categories = Category::with('parent')->orderBy('parent_id')->orderBy('sort_order')->get();

        return view('admin.products.edit', compact('product', 'categories'));
    }

    public function update(ProductRequest $request, Product $product)
    {
        $updates = [
            'category_id'     => $request->input('category_id'),
            'brand'           => trim((string) $request->input('brand')),
            'name'            => trim((string) $request->input('name')),
            'description'     => $request->input('description'),
            'specs'           => $request->parsedSpecs(),
            'warranty_months' => (int) $request->input('warranty_months'),
        ];

        if ($request->hasFile('thumbnail_file')) {
            $file = $request->file('thumbnail_file');
            $filename = $product->slug.'-'.time().'.'.$file->getClientOriginalExtension();
            $file->move(public_path('images/products'), $filename);
            $updates['thumbnail'] = 'images/products/'.$filename;
        } elseif ($request->filled('thumbnail_url')) {
            $updates['thumbnail'] = trim((string) $request->input('thumbnail_url'));
        }

        $product->update($updates);

        return back()->with('success', 'Đã lưu thông tin sản phẩm.');
    }

    public function toggleStatus(Product $product)
    {
        if ((int) $product->status === 0) {
            $hasPricedVariant = $product->variants()->where('price', '>', 0)->exists();
            if (! $hasPricedVariant) {
                return back()->withErrors(['product' => 'Cần có ít nhất 1 phiên bản có giá bán > 0 trước khi mở bán sản phẩm.']);
            }
            $product->update(['status' => 1]);

            return back()->with('success', 'Sản phẩm đã được chuyển sang trạng thái Đang bán.');
        }

        $product->update(['status' => 0]);

        return back()->with('success', 'Đã ẩn sản phẩm khỏi trang bán hàng.');
    }

    public function destroy(Product $product)
    {
        $hasOrders = $product->variants()->whereIn('id', function ($q) {
            $q->select('variant_id')->from('order_items');
        })->exists();

        if ($hasOrders) {
            $product->update(['status' => 0]);

            return back()->withErrors(['product' => 'Sản phẩm đã phát sinh đơn hàng nên không thể xóa cứng; hệ thống đã chuyển sản phẩm sang trạng thái Ẩn.']);
        }

        $product->delete();

        return redirect()->route('admin.products.index')->with('success', 'Đã xóa sản phẩm.');
    }
}
