@extends('admin.layouts.app')
@section('title', 'Quản lý kho hàng')
@section('page_title', 'Tồn kho & Nhập hàng')

@section('content')
<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-4">
                <h6 class="fw-bold mb-3"><i class="bi bi-box-arrow-in-down text-success me-1"></i>Nhập kho hàng mới</h6>
                <form action="{{ route('admin.inventory.receive') }}" method="POST" class="row g-2">
                    @csrf
                    <div class="col-12">
                        <select name="variant_id" class="form-select form-select-sm" required>
                            <option value="">-- Chọn phiên bản sản phẩm --</option>
                            @foreach($allVariants as $av)
                                <option value="{{ $av->id }}">{{ $av->sku }} — {{ $av->product?->name }} ({{ $av->name }}) [Tồn: {{ $av->on_hand }}]</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <input type="number" name="quantity" min="1" class="form-control form-control-sm" placeholder="Số lượng nhập *" required>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-success btn-sm">Xác nhận nhập kho</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @can('inventory.adjust')
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-4">
                <h6 class="fw-bold mb-3"><i class="bi bi-sliders text-primary me-1"></i>Điều chỉnh kiểm kê tồn kho (Quản lý)</h6>
                <form action="{{ route('admin.inventory.adjust') }}" method="POST" class="row g-2">
                    @csrf
                    <div class="col-12">
                        <select name="variant_id" class="form-select form-select-sm" required>
                            <option value="">-- Chọn phiên bản cần điều chỉnh --</option>
                            @foreach($allVariants as $av)
                                <option value="{{ $av->id }}">{{ $av->sku }} — {{ $av->product?->name }} [Tồn: {{ $av->on_hand }} | Giữ: {{ $av->reserved }}]</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <input type="number" name="delta" class="form-control form-control-sm" placeholder="+5 hoặc -2" required>
                    </div>
                    <div class="col-md-8">
                        <input type="text" name="reason" class="form-control form-control-sm" placeholder="Lý do điều chỉnh (kiểm kê, hoàn kho...)" required>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary btn-sm">Lưu điều chỉnh</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endcan
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-header bg-white border-0 pt-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <form action="{{ route('admin.inventory.index') }}" method="GET" class="d-flex gap-2">
            <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Tìm SKU hoặc tên...">
            <select name="filter" class="form-select form-select-sm">
                <option value="">Tất cả</option>
                <option value="low" {{ request('filter') === 'low' ? 'selected' : '' }}>Sắp hết (≤ 5)</option>
                <option value="out" {{ request('filter') === 'out' ? 'selected' : '' }}>Hết hàng (0)</option>
            </select>
            <button class="btn btn-outline-primary btn-sm">Lọc</button>
        </form>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">SKU</th>
                        <th>Sản phẩm</th>
                        <th>Phiên bản</th>
                        <th class="text-center">Tồn thực (on_hand)</th>
                        <th class="text-center">Đang giữ (reserved)</th>
                        <th class="text-center pe-3">Có thể bán</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($variants as $v)
                        <tr>
                            <td class="ps-3"><code>{{ $v->sku }}</code></td>
                            <td class="fw-medium">{{ $v->product?->name }}</td>
                            <td class="small text-secondary">{{ $v->name }}</td>
                            <td class="text-center">{{ $v->on_hand }}</td>
                            <td class="text-center">{{ $v->reserved }}</td>
                            <td class="text-center pe-3">
                                <span class="badge {{ $v->available <= 0 ? 'bg-danger' : ($v->available <= 5 ? 'bg-warning text-dark' : 'bg-success') }}">
                                    {{ $v->available }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="mt-3">{{ $variants->links() }}</div>

@can('inventory.adjust')
<div class="card border-0 shadow-sm rounded-4 mt-4">
    <div class="card-body">
        <h6 class="fw-bold">Lịch sử điều chỉnh kho gần nhất</h6>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>Thời gian</th><th>SKU</th><th>Trước</th><th>Thay đổi</th><th>Sau</th><th>Lý do</th><th>Người thực hiện</th></tr></thead>
                <tbody>
                    @forelse($adjustments as $entry)
                        <tr>
                            <td>{{ $entry->created_at->format('d/m/Y H:i') }}</td>
                            <td><code>{{ $entry->sku }}</code></td>
                            <td>{{ $entry->quantity_before }}</td>
                            <td>{{ $entry->delta > 0 ? '+' : '' }}{{ $entry->delta }}</td>
                            <td>{{ $entry->quantity_after }}</td>
                            <td>{{ $entry->reason }}</td>
                            <td>{{ $entry->user?->full_name ?? 'Hệ thống' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-muted">Chưa có lịch sử điều chỉnh.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endcan
@endsection
