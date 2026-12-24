@extends('admin.layouts.app')
@section('title', 'Giao dịch thanh toán')
@section('page_title', 'Đối soát giao dịch thanh toán')

@section('content')
<div class="card border-0 shadow-sm rounded-4 mb-3">
    <div class="card-body">
        <form action="{{ route('admin.payments.index') }}" method="GET" class="row g-2">
            <div class="col-md-4">
                <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Mã đơn, Gateway Order ID, Trans ID...">
            </div>
            <div class="col-md-3">
                <select name="method" class="form-select form-select-sm">
                    <option value="">-- Phương thức --</option>
                    <option value="cod" {{ request('method') === 'cod' ? 'selected' : '' }}>COD</option>
                    <option value="momo" {{ request('method') === 'momo' ? 'selected' : '' }}>MoMo</option>
                </select>
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select form-select-sm">
                    <option value="">-- Trạng thái --</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Đang chờ</option>
                    <option value="success" {{ request('status') === 'success' ? 'selected' : '' }}>Thành công</option>
                    <option value="failed" {{ request('status') === 'failed' ? 'selected' : '' }}>Thất bại</option>
                </select>
            </div>
            <div class="col-md-2">
                <button class="btn btn-primary btn-sm w-100">Lọc</button>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Thời gian</th>
                        <th>Đơn hàng</th>
                        <th>Kênh</th>
                        <th class="text-end">Số tiền</th>
                        <th>Trạng thái</th>
                        <th>Mã GD / Kết quả</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payments as $pm)
                        <tr>
                            <td class="ps-3 small text-muted">{{ $pm->created_at->format('d/m/Y H:i') }}</td>
                            <td>
                                @if($pm->order)
                                    <a href="{{ route('admin.orders.show', $pm->order) }}" class="fw-bold text-decoration-none">{{ $pm->order->code }}</a>
                                @endif
                            </td>
                            <td><span class="badge bg-light text-dark border">{{ $pm->method->shortLabel() }}</span></td>
                            <td class="text-end fw-semibold">{{ vnd($pm->amount) }}</td>
                            <td><span class="badge bg-{{ $pm->status->badgeColor() }}">{{ $pm->status->label() }}</span></td>
                            <td class="small">
                                @if($pm->transaction_id)<div>TransID: <code>{{ $pm->transaction_id }}</code></div>@endif
                                @if($pm->result_code !== null)<div>Code: <code>{{ $pm->result_code }}</code> {{ $pm->message }}</div>@endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Chưa có giao dịch thanh toán nào.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
<div class="mt-3">{{ $payments->links() }}</div>
@endsection
