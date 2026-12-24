<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;

class HomeController extends Controller
{
    public function index()
    {
        $categories = Category::whereNull('parent_id')
            ->with('children')
            ->orderBy('sort_order')
            ->get();

        $newProducts = Product::active()
            ->with(['variants', 'category'])
            ->whereHas('variants', fn ($q) => $q->where('price', '>', 0))
            ->latest('id')
            ->take(8)
            ->get();

        $saleProducts = Product::active()
            ->with(['variants', 'category'])
            ->whereHas('variants', fn ($q) => $q->whereNotNull('sale_price')->whereColumn('sale_price', '<', 'price')->where('sale_price', '>', 0))
            ->take(8)
            ->get();

        return view('shop.home', compact('categories', 'newProducts', 'saleProducts'));
    }
}
