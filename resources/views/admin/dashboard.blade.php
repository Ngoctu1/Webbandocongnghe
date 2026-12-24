@extends('admin.layouts.app')
@section('title', 'Tổng quan')
@section('page_title', 'Tổng quan vận hành')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body">
                <div class="text-muted small">Chờ thanh toán MoMo</div>
                <div class="fs-3 fw-bold text-warning">{{ $counts['awaiting_payment'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body">
                <div class="text-muted small">Chờ xác nhận</div>
                <div class="fs-3 fw-bold text-primary">{{ $counts['pending'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body">
                <div class="text-muted small">Đang xử lý / đóng gói</div>
                <div class="fs-3 fw-bold text-info">{{ $counts['packing'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body">
                <div class="text-muted small">Đang giao hàng</div>
                <div class="fs-3 fw-bold text-success">{{ $counts['shipping'] }}</div>
            </div>
        </div>
    </div>
</div>

@can('report.view')
<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card border-0 shadow-sm rounded-4 bg-primary text-white">
            <div class="card-body p-4">
                <div class="small opacity-75">Doanh thu hôm nay (đã thanh toán / hoàn tất)</div>
                <div class="fs-2 fw-bold">{{ vnd($revenueToday) }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card border-0 shadow-sm rounded-4 bg-dark text-white">
            <div class="card-body p-4">
                <div class="small opacity-75">Doanh thu tháng {{ now()->format('m/Y') }}</div>
                <div class="fs-2 fw-bold">{{ vnd($revenueMonth) }}</div>
            </div>
        </div>
    </div>
</div>
@endcan

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-white border-0 pt-3 pb-0 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0">10 đơn hàng mới nhất</h6>
                <a href="{{ route('admin.orders.index') }}" class="small text-decoration-none">Xem tất cả</a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Mã đơn</th>
                                <th>Khách hàng</th>
                                <th class="text-end">Tổng tiền</th>
                                <th>Trạng thái</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($latestOrders as $o)
                                <tr>
                                    <td class="fw-semibold">{{ $o->code }}</td>
                                    <td>{{ $o->user?->full_name }}</td>
                                    <td class="text-end fw-semibold">{{ vnd($o->total) }}</td>
                                    <td>@include('components.order-status-badge', ['status' => $o->status])</td>
                                    <td class="text-end"><a href="{{ route('admin.orders.show', $o) }}" class="btn btn-sm btn-outline-primary">Chi tiết</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-3">Chưa có đơn hàng nào.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-white border-0 pt-3 pb-0 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0">Phiên bản sắp hết hàng (≤ 5)</h6>
                <a href="{{ route('admin.inventory.index', ['filter' => 'low']) }}" class="small text-decoration-none">Nhập kho</a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>SKU</th>
                                <th>Sản phẩm</th>
                                <th class="text-center">Có thể bán</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($lowStockVariants as $v)
                                <tr>
                                    <td><code>{{ $v->sku }}</code></td>
                                    <td class="small">{{ $v->product?->name }} ({{ $v->name }})</td>
                                    <td class="text-center">
                                        <span class="badge {{ $v->available <= 0 ? 'bg-danger' : 'bg-warning text-dark' }}">{{ $v->available }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted py-3">Tất cả phiên bản đều đủ tồn kho.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
