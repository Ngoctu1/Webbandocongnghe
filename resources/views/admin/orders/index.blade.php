@extends('admin.layouts.app')
@section('title', 'Quản lý đơn hàng')
@section('page_title', 'Quản lý đơn hàng')

@section('content')
<div class="card border-0 shadow-sm rounded-4 mb-3">
    <div class="card-body">
        <h6 class="fw-bold mb-3">Lọc theo trạng thái đơn</h6>
        <div class="d-flex flex-wrap gap-2" aria-label="Trạng thái đơn hàng">
            <a href="{{ route('admin.orders.index') }}"
               class="btn btn-sm btn-secondary {{ !request()->filled('status') ? 'border border-dark border-2' : '' }}"
               @if(!request()->filled('status')) aria-current="true" @endif>
                Tất cả <span class="badge bg-white text-dark ms-1">{{ $statusCounts->sum() }}</span>
            </a>
            @foreach(\App\Enums\OrderStatus::cases() as $st)
                <a href="{{ route('admin.orders.index', ['status' => $st->value]) }}"
                   class="btn btn-sm btn-{{ str_replace(' text-dark', '', $st->badgeColor()) }} {{ request('status') === $st->value ? 'border border-dark border-2' : '' }}"
                   @if(request('status') === $st->value) aria-current="true" @endif>
                    {{ $st->label() }}
                    <span class="badge bg-white text-dark ms-1">{{ $statusCounts[$st->value] ?? 0 }}</span>
                </a>
            @endforeach
        </div>
    </div>
</div>
<div class="card border-0 shadow-sm rounded-4 mb-3">
    <div class="card-body">
        <form action="{{ route('admin.orders.index') }}" method="GET" class="row g-2 align-items-end">
            @if(request()->filled('status'))
                <input type="hidden" name="status" value="{{ request('status') }}">
            @endif
            <div class="col-md-4">
                <label class="form-label small fw-semibold mb-1">Tìm kiếm</label>
                <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Mã đơn, tên khách, SĐT, email...">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">Phương thức</label>
                <select name="payment_method" class="form-select form-select-sm">
                    <option value="">-- Tất cả --</option>
                    <option value="cod" {{ request('payment_method') === 'cod' ? 'selected' : '' }}>COD</option>
                    <option value="momo" {{ request('payment_method') === 'momo' ? 'selected' : '' }}>MoMo</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm px-3">Lọc</button>
                <a href="{{ route('admin.orders.index') }}" class="btn btn-outline-secondary btn-sm">Đặt lại</a>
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
                        <th class="ps-3">Mã đơn</th>
                        <th>Ngày đặt</th>
                        <th>Khách hàng</th>
                        <th>Thanh toán</th>
                        <th class="text-end">Tổng tiền</th>
                        <th>Trạng thái</th>
                        <th class="text-end pe-3">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $o)
                        <tr>
                            <td class="ps-3 fw-bold">{{ $o->code }}</td>
                            <td class="small text-muted">{{ $o->created_at->format('d/m/Y H:i') }}</td>
                            <td>
                                <div class="fw-medium">{{ $o->user?->full_name }}</div>
                                <div class="small text-muted">{{ $o->shipping_address['phone'] ?? $o->user?->phone }}</div>
                            </td>
                            <td>
                                @if($o->payment_method === \App\Enums\PaymentMethod::Momo)
                                    <span class="badge bg-light text-dark border">MoMo</span>
                                    @if($o->payment_status === \App\Enums\PaymentStatus::Unpaid && $o->status === \App\Enums\OrderStatus::AwaitingPayment)
                                        <span class="badge bg-warning text-dark">holding</span>
                                    @endif
                                @else
                                    <span class="badge bg-light text-dark border">COD</span>
                                @endif
                            </td>
                            <td class="text-end fw-bold text-danger">{{ vnd($o->total) }}</td>
                            <td>@include('components.order-status-badge', ['status' => $o->status])</td>
                            <td class="text-end pe-3">
                                <a href="{{ route('admin.orders.show', $o) }}" class="btn btn-sm btn-outline-primary">Xử lý</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">Không có đơn hàng nào khớp bộ lọc.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="mt-3">{{ $orders->links() }}</div>
@endsection
