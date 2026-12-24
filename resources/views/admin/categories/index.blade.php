@extends('admin.layouts.app')
@section('title', 'Quản lý danh mục')
@section('page_title', 'Danh mục sản phẩm')

@section('content')
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4">
                <h6 class="fw-bold mb-3">Thêm danh mục mới</h6>
                <form action="{{ route('admin.categories.store') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Tên danh mục *</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Danh mục cha</label>
                        <select name="parent_id" class="form-select">
                            <option value="">-- Cấp 1 (Gốc) --</option>
                            @foreach($parentOptions as $p)
                                <option value="{{ $p->id }}">{{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Thứ tự hiển thị</label>
                        <input type="number" name="sort_order" value="0" class="form-control">
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Thêm danh mục</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-0">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Tên danh mục</th>
                            <th>Slug</th>
                            <th class="text-center">Số SP</th>
                            <th class="text-end pe-3">Xóa</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($categories as $cat)
                            <tr class="fw-semibold">
                                <td class="ps-3">{{ $cat->name }}</td>
                                <td><code>{{ $cat->slug }}</code></td>
                                <td class="text-center">{{ $cat->products_count }}</td>
                                <td class="text-end pe-3">
                                    <form action="{{ route('admin.categories.destroy', $cat) }}" method="POST" class="d-inline" onsubmit="return confirm('Xóa danh mục này?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger">Xóa</button>
                                    </form>
                                </td>
                            </tr>
                            @foreach($cat->children as $child)
                                <tr>
                                    <td class="ps-4 text-secondary">↳ {{ $child->name }}</td>
                                    <td><code>{{ $child->slug }}</code></td>
                                    <td class="text-center">{{ $child->products_count }}</td>
                                    <td class="text-end pe-3">
                                        <form action="{{ route('admin.categories.destroy', $child) }}" method="POST" class="d-inline" onsubmit="return confirm('Xóa danh mục con này?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger">Xóa</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
