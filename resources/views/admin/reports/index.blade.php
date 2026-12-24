@extends('admin.layouts.app')
@section('title', 'Báo cáo doanh thu')
@section('page_title', 'Báo cáo doanh thu & Lợi nhuận ước tính')

@section('content')
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body">
        <form action="{{ route('admin.reports.index') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Từ ngày</label>
                <input type="date" name="from" value="{{ $from }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Đến ngày</label>
                <input type="date" name="to" value="{{ $to }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-2">
                <button class="btn btn-primary btn-sm w-100">Xem báo cáo</button>
            </div>
        </form>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4">
                <div class="text-muted small">Tổng doanh thu</div>
                <div class="fs-3 fw-bold text-primary">{{ vnd($totalRevenue) }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4">
                <div class="text-muted small">Số đơn đã thanh toán / hoàn tất</div>
                <div class="fs-3 fw-bold">{{ $totalOrders }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4">
                <div class="text-muted small">Lợi nhuận gộp ước tính (Top 10)</div>
                <div class="fs-3 fw-bold text-success">{{ vnd($estimatedProfit) }}</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-white border-0 pt-3"><h6 class="fw-bold mb-0">Theo phương thức thanh toán</h6></div>
            <div class="card-body">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Kênh</th><th class="text-center">Số đơn</th><th class="text-end">Doanh thu</th></tr></thead>
                    <tbody>
                        @forelse($byMethod as $row)
                            <tr>
                                <td class="fw-semibold">{{ $row->payment_method->shortLabel() }}</td>
                                <td class="text-center">{{ $row->order_count }}</td>
                                <td class="text-end">{{ vnd($row->revenue) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-muted text-center py-3">Chưa có dữ liệu.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-white border-0 pt-3"><h6 class="fw-bold mb-0">Top 10 sản phẩm bán chạy</h6></div>
            <div class="card-body p-0">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">SKU</th>
                            <th>Sản phẩm</th>
                            <th class="text-center">SL bán</th>
                            <th class="text-end">Doanh thu</th>
                            <th class="text-end pe-3">Lãi gộp ước tính</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($topProducts as $tp)
                            <tr>
                                <td class="ps-3"><code>{{ $tp->sku }}</code></td>
                                <td>
                                    <div class="fw-medium">{{ $tp->product_name }}</div>
                                    <div class="small text-muted">{{ $tp->variant_name }}</div>
                                </td>
                                <td class="text-center">{{ $tp->qty_sold }}</td>
                                <td class="text-end fw-semibold">{{ vnd($tp->revenue) }}</td>
                                <td class="text-end pe-3 text-success fw-semibold">{{ vnd($tp->est_profit) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-muted text-center py-4">Chưa có sản phẩm bán ra trong kỳ.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
