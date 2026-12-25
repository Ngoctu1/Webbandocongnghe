<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        return $this->renderListing($request, null);
    }

    public function category(Category $category, Request $request)
    {
        $category->load('children.children');

        return $this->renderListing($request, $category);
    }

    public function show(Product $product)
    {
        if ((int) $product->status !== 1) {
            abort(404);
        }

        $product->load([
            'variants' => fn ($q) => $q->where('price', '>', 0),
            'category.parent',
        ]);

        $related = Product::active()
            ->with('variants')
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->whereHas('variants', fn ($q) => $q->where('price', '>', 0))
            ->take(4)
            ->get();

        return view('shop.products.show', compact('product', 'related'));
    }

    private function renderListing(Request $request, ?Category $currentCategory)
    {
        $query = Product::active()
            ->with(['variants', 'category'])
            ->whereHas('variants', fn ($q) => $q->where('price', '>', 0));

        if ($currentCategory) {
            $query->whereIn('category_id', $currentCategory->selfAndDescendantIds());
        }

        if ($request->filled('q')) {
            $kw = trim((string) $request->input('q'));
            $query->where(function ($sub) use ($kw) {
                $sub->where('name', 'like', "%{$kw}%")
                    ->orWhere('brand', 'like', "%{$kw}%")
                    ->orWhereHas('variants', fn ($vq) => $vq->where('sku', 'like', "%{$kw}%")->orWhere('config', 'like', "%{$kw}%"));
            });
        }

        $selectedBrands = array_filter((array) $request->input('brand', []));
        if (! empty($selectedBrands)) {
            $query->whereIn('brand', $selectedBrands);
        }

        if ($request->filled('min_price')) {
            $min = (int) $request->input('min_price');
            $query->whereHas('variants', function ($vq) use ($min) {
                $vq->whereRaw('CASE WHEN sale_price IS NOT NULL AND sale_price > 0 AND sale_price < price THEN sale_price ELSE price END >= ?', [$min]);
            });
        }

        if ($request->filled('max_price')) {
            $max = (int) $request->input('max_price');
            $query->whereHas('variants', function ($vq) use ($max) {
                $vq->whereRaw('CASE WHEN sale_price IS NOT NULL AND sale_price > 0 AND sale_price < price THEN sale_price ELSE price END <= ?', [$max]);
            });
        }

        $query->withMin(['variants as effective_min_price' => fn ($q) => $q->where('price', '>', 0)], DB::raw('CASE WHEN sale_price IS NOT NULL AND sale_price > 0 AND sale_price < price THEN sale_price ELSE price END'));

        $sort = $request->input('sort', 'newest');
        match ($sort) {
            'price_asc'  => $query->orderBy('effective_min_price', 'asc'),
            'price_desc' => $query->orderBy('effective_min_price', 'desc'),
            default      => $query->latest('id'),
        };

        $products = $query->paginate(12)->withQueryString();
        $brands = Product::active()->select('brand')->distinct()->orderBy('brand')->pluck('brand');
        $categories = Category::whereNull('parent_id')->with('children')->orderBy('sort_order')->get();

        return view('shop.products.index', compact('products', 'brands', 'categories', 'currentCategory', 'sort'));
    }
}
