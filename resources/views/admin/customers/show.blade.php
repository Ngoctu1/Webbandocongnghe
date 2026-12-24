@extends('admin.layouts.app')
@section('title', 'Khách hàng '.$user->full_name)
@section('page_title', 'Hồ sơ khách hàng: '.$user->full_name)

@section('content')
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body p-4">
        <div class="row g-3">
            <div class="col-md-6">
                <div class="small text-muted">Email / SĐT</div>
                <div class="fw-semibold">{{ $user->email }} · {{ $user->phone }}</div>
            </div>
            <div class="col-md-6">
                <div class="small text-muted">Địa chỉ mặc định</div>
                <div class="small">
                    @if($user->default_address)
                        {{ $user->default_address['street'] ?? '' }}, {{ $user->default_address['ward'] ?? '' }}, {{ $user->default_address['province'] ?? '' }}
                    @else
                        Chưa lưu địa chỉ mặc định
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-header bg-white border-0 pt-3"><h6 class="fw-bold mb-0">Lịch sử đơn hàng</h6></div>
    <div class="card-body p-0">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-3">Mã đơn</th>
                    <th>Ngày đặt</th>
                    <th class="text-end">Tổng tiền</th>
                    <th>Trạng thái</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $o)
                    <tr>
                        <td class="ps-3 fw-semibold">{{ $o->code }}</td>
                        <td class="small text-muted">{{ $o->created_at->format('d/m/Y H:i') }}</td>
                        <td class="text-end fw-semibold">{{ vnd($o->total) }}</td>
                        <td>@include('components.order-status-badge', ['status' => $o->status])</td>
                        <td class="text-end pe-3"><a href="{{ route('admin.orders.show', $o) }}" class="btn btn-sm btn-outline-primary">Xem</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-3">Chưa có đơn hàng nào.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
