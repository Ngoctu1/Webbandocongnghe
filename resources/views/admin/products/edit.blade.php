@extends('admin.layouts.app')
@section('title', 'Sửa sản phẩm')
@section('page_title', 'Chỉnh sửa: '.$product->name)

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <a href="{{ route('admin.products.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Danh sách</a>

    <div class="d-flex gap-2">
        @can('product.price')
            <form action="{{ route('admin.products.status', $product) }}" method="POST">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn btn-sm {{ $product->status === 1 ? 'btn-warning' : 'btn-success' }}">
                    {{ $product->status === 1 ? 'Ẩn sản phẩm' : 'Mở bán sản phẩm' }}
                </button>
            </form>
        @endcan

        @can('product.delete')
            <form action="{{ route('admin.products.destroy', $product) }}" method="POST" onsubmit="return confirm('Xóa sản phẩm này?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-sm btn-outline-danger">Xóa sản phẩm</button>
            </form>
        @endcan
    </div>
</div>

{{-- Thông tin chung --}}
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="fw-bold mb-0">1. Thông tin sản phẩm</h6>
            <span class="badge {{ $product->status === 1 ? 'bg-success' : 'bg-secondary' }}">
                {{ $product->status === 1 ? 'Đang mở bán' : 'Đang ẩn' }}
            </span>
        </div>

        <form action="{{ route('admin.products.update', $product) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Tên sản phẩm</label>
                    <input type="text" name="name" value="{{ old('name', $product->name) }}" class="form-control" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Danh mục</label>
                    <select name="category_id" class="form-select" required>
                        @foreach($categories as $c)
                            <option value="{{ $c->id }}" {{ (int) old('category_id', $product->category_id) === $c->id ? 'selected' : '' }}>
                                {{ $c->parent ? $c->parent->name.' → ' : '' }}{{ $c->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Thương hiệu</label>
                    <input type="text" name="brand" value="{{ old('brand', $product->brand) }}" class="form-control" required>
                </div>

                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Bảo hành (tháng)</label>
                    <input type="number" name="warranty_months" value="{{ old('warranty_months', $product->warranty_months) }}" class="form-control" min="0" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Upload ảnh mới</label>
                    <input type="file" name="thumbnail_file" class="form-control" accept=".jpg,.jpeg,.png,.webp,.svg">
                </div>
                <div class="col-md-5">
                    <label class="form-label small fw-semibold">Hoặc đổi bằng Link ảnh (URL)</label>
                    <input type="url" name="thumbnail_url" value="{{ str_starts_with((string) $product->thumbnail, 'http') ? $product->thumbnail : '' }}" class="form-control" placeholder="https://...">
                </div>

                <div class="col-12">
                    <label class="form-label small fw-semibold">Mô tả</label>
                    <textarea name="description" rows="3" class="form-control">{{ old('description', $product->description) }}</textarea>
                </div>

                <div class="col-12">
                    <label class="form-label small fw-semibold">Thông số kỹ thuật</label>
                    <div id="editSpecs" class="d-grid gap-2 mb-2">
                        @foreach(($product->specs ?? []) as $k => $v)
                            <div class="row g-2">
                                <div class="col-4"><input type="text" name="spec_keys[]" value="{{ $k }}" class="form-control form-control-sm"></div>
                                <div class="col-8"><input type="text" name="spec_values[]" value="{{ $v }}" class="form-control form-control-sm"></div>
                            </div>
                        @endforeach
                        <div class="row g-2">
                            <div class="col-4"><input type="text" name="spec_keys[]" class="form-control form-control-sm" placeholder="Thêm thông số mới..."></div>
                            <div class="col-8"><input type="text" name="spec_values[]" class="form-control form-control-sm" placeholder="Giá trị..."></div>
                        </div>
                    </div>
                </div>

                <div class="col-12">
                    <button type="submit" class="btn btn-primary btn-sm px-4">Lưu thông tin chung</button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Phiên bản --}}
<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-4">
        <h6 class="fw-bold mb-3">2. Danh sách phiên bản (Màu sắc / Cấu hình / Giá / Tồn kho)</h6>

        <div class="table-responsive mb-4">
            <table class="table table-sm align-middle">
                <thead class="table-light">
                    <tr>
                        <th>SKU</th>
                        <th>Màu sắc</th>
                        <th>Cấu hình</th>
                        <th>Giá niêm yết</th>
                        <th>Giá khuyến mãi</th>
                        @can('product.cost_view')<th>Giá vốn</th>@endcan
                        <th class="text-center">Tồn / Giữ</th>
                        <th class="text-end">Lưu / Xóa</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($product->variants as $v)
                        <tr>
                            <form action="{{ route('admin.variants.update', $v) }}" method="POST">
                                @csrf
                                @method('PUT')
                                <td><input type="text" name="sku" value="{{ $v->sku }}" class="form-control form-control-sm" required></td>
                                <td><input type="text" name="color" value="{{ $v->color }}" class="form-control form-control-sm"></td>
                                <td><input type="text" name="config" value="{{ $v->config }}" class="form-control form-control-sm"></td>
                                <td>
                                    <input type="number" name="price" value="{{ $v->price }}" class="form-control form-control-sm" min="0" {{ auth()->user()->hasPermission('product.price') ? '' : 'readonly' }}>
                                </td>
                                <td>
                                    <input type="number" name="sale_price" value="{{ $v->sale_price }}" class="form-control form-control-sm" min="0" {{ auth()->user()->hasPermission('product.price') ? '' : 'readonly' }}>
                                </td>
                                @can('product.cost_view')
                                    <td><input type="number" name="cost_price" value="{{ $v->cost_price }}" class="form-control form-control-sm" min="0"></td>
                                @endcan
                                <td class="text-center small">{{ $v->on_hand }} / {{ $v->reserved }}</td>
                                <td class="text-end text-nowrap">
                                    <button type="submit" class="btn btn-sm btn-primary">Lưu</button>
                            </form>
                            @can('product.delete')
                                <form action="{{ route('admin.variants.destroy', $v) }}" method="POST" class="d-inline" onsubmit="return confirm('Xóa phiên bản này?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Xóa</button>
                                </form>
                            @endcan
                                </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-3">Chưa có phiên bản nào.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <form action="{{ route('admin.variants.store', $product) }}" method="POST" class="border rounded-3 p-3 bg-light">
            @csrf
            <div class="fw-semibold small mb-2">Thêm phiên bản mới</div>
            <div class="row g-2 align-items-end">
                <div class="col-md-2">
                    <label class="form-label small mb-1">SKU *</label>
                    <input type="text" name="sku" class="form-control form-control-sm" placeholder="VD: IP16-128-BLK" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Màu sắc</label>
                    <input type="text" name="color" class="form-control form-control-sm" placeholder="Đen">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Cấu hình</label>
                    <input type="text" name="config" class="form-control form-control-sm" placeholder="8GB / 256GB">
                </div>
                @can('product.price')
                    <div class="col-md-2">
                        <label class="form-label small mb-1">Giá niêm yết</label>
                        <input type="number" name="price" class="form-control form-control-sm" min="0" value="0">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small mb-1">Giá bán KM</label>
                        <input type="number" name="sale_price" class="form-control form-control-sm" min="0">
                    </div>
                @endcan
                @can('product.cost_view')
                    <div class="col-md-2">
                        <label class="form-label small mb-1">Giá vốn</label>
                        <input type="number" name="cost_price" class="form-control form-control-sm" min="0">
                    </div>
                @endcan
                <div class="col-auto">
                    <button type="submit" class="btn btn-success btn-sm">+ Thêm phiên bản</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
