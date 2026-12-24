@extends('admin.layouts.app')
@section('title', 'Quản lý sản phẩm')
@section('page_title', 'Sản phẩm & Biến thể')

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <form action="{{ route('admin.products.index') }}" method="GET" class="d-flex flex-wrap gap-2">
        <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" style="width:220px;" placeholder="Tên sản phẩm, hãng, SKU...">
        <select name="category_id" class="form-select form-select-sm" style="width:180px;">
            <option value="">-- Danh mục --</option>
            @foreach($categories as $c)
                <option value="{{ $c->id }}" {{ (string) request('category_id') === (string) $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
            @endforeach
        </select>
        <select name="status" class="form-select form-select-sm" style="width:140px;">
            <option value="">-- Trạng thái --</option>
            <option value="1" {{ request('status') === '1' ? 'selected' : '' }}>Đang bán</option>
            <option value="0" {{ request('status') === '0' ? 'selected' : '' }}>Đang ẩn</option>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Lọc</button>
    </form>

    @can('product.create')
        <a href="{{ route('admin.products.create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i>Thêm sản phẩm
        </a>
    @endcan
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Sản phẩm</th>
                        <th>Danh mục / Hãng</th>
                        <th class="text-center">Phiên bản</th>
                        <th class="text-end">Giá thấp nhất</th>
                        <th class="text-center">Tổng có thể bán</th>
                        <th>Trạng thái</th>
                        <th class="text-end pe-3">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($products as $p)
                        <tr>
                            <td class="ps-3">
                                <div class="d-flex align-items-center gap-2">
                                    <img src="{{ $p->thumbnailUrl() }}" alt="" class="rounded-2" style="width:48px;height:36px;object-fit:cover;">
                                    <div class="fw-semibold">{{ $p->name }}</div>
                                </div>
                            </td>
                            <td class="small">{{ $p->category?->name }} · <strong>{{ $p->brand }}</strong></td>
                            <td class="text-center">{{ $p->variants->count() }}</td>
                            <td class="text-end fw-semibold">{{ $p->minFinalPrice() > 0 ? vnd($p->minFinalPrice()) : 'Chưa đặt giá' }}</td>
                            <td class="text-center">{{ $p->variants->sum(fn($v) => $v->available) }}</td>
                            <td>
                                @if($p->status === 1)
                                    <span class="badge bg-success">Đang bán</span>
                                @else
                                    <span class="badge bg-secondary">Đang ẩn</span>
                                @endif
                            </td>
                            <td class="text-end pe-3">
                                <a href="{{ route('admin.products.edit', $p) }}" class="btn btn-sm btn-outline-primary">Sửa / Biến thể</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">Chưa có sản phẩm nào.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="mt-3">{{ $products->links() }}</div>
@endsection
