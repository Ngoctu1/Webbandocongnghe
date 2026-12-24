<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::whereNull('parent_id')
            ->with(['children' => fn ($q) => $q->withCount('products'), 'products'])
            ->withCount('products')
            ->orderBy('sort_order')
            ->get();

        $parentOptions = Category::whereNull('parent_id')->orderBy('sort_order')->get();

        return view('admin.categories.index', compact('categories', 'parentOptions'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'       => ['required', 'string', 'max:150'],
            'slug'       => ['nullable', 'string', 'max:180', 'unique:categories,slug'],
            'parent_id'  => ['nullable', 'exists:categories,id'],
            'sort_order' => ['nullable', 'integer'],
        ]);

        $slug = ! empty($data['slug']) ? Str::slug($data['slug']) : Str::slug($data['name']);
        if (Category::where('slug', $slug)->exists()) {
            $slug .= '-'.random_int(10, 99);
        }

        Category::create([
            'name'       => $data['name'],
            'slug'       => $slug,
            'parent_id'  => $data['parent_id'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);

        return back()->with('success', 'Đã thêm danh mục mới.');
    }

    public function update(Request $request, Category $category)
    {
        $data = $request->validate([
            'name'       => ['required', 'string', 'max:150'],
            'slug'       => ['required', 'string', 'max:180', Rule::unique('categories', 'slug')->ignore($category->id)],
            'parent_id'  => ['nullable', 'exists:categories,id'],
            'sort_order' => ['nullable', 'integer'],
        ]);

        if (! empty($data['parent_id']) && in_array((int) $data['parent_id'], $category->selfAndDescendantIds(), true)) {
            return back()->withErrors(['parent_id' => 'Danh mục cha không được là chính danh mục này hoặc danh mục con của nó.']);
        }

        $category->update([
            'name'       => $data['name'],
            'slug'       => Str::slug($data['slug']),
            'parent_id'  => $data['parent_id'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);

        return back()->with('success', 'Đã cập nhật danh mục.');
    }

    public function destroy(Category $category)
    {
        if ($category->products()->exists() || $category->children()->exists()) {
            return back()->withErrors(['category' => 'Không thể xóa danh mục đang chứa sản phẩm hoặc danh mục con.']);
        }

        $category->delete();

        return back()->with('success', 'Đã xóa danh mục.');
    }
}
