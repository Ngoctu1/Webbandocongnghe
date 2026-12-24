@extends('layouts.account')
@section('title', 'Đơn hàng của tôi')

@section('account_content')
@php
    $tabs = [
        ''                 => 'Tất cả',
        'awaiting_payment' => 'Chờ thanh toán',
        'pending'          => 'Chờ xác nhận',
        'processing'       => 'Đang xử lý',
        'shipping'         => 'Đang giao',
        'completed'        => 'Hoàn tất',
        'cancelled'        => 'Đã hủy',
    ];
@endphp

<div class="card border-0 shadow-sm rounded-4 mb-3">
    <div class="card-body py-2 px-3">
        <ul class="nav nav-pills flex-nowrap overflow-auto gap-1">
            @foreach($tabs as $key => $label)
                <li class="nav-item">
                    <a class="nav-link btn-sm text-nowrap {{ (string) $status === $key ? 'active' : 'text-dark' }}"
                       href="{{ route('orders.index', $key !== '' ? ['status' => $key] : []) }}">
                        {{ $label }}
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
</div>

@if($orders->isEmpty())
    <div class="card border-0 shadow-sm rounded-4 p-5 text-center">
        <i class="bi bi-bag-x fs-1 text-muted mb-2"></i>
        <h6>Chưa có đơn hàng nào</h6>
        <div class="mt-2"><a href="{{ route('products.index') }}" class="btn btn-primary btn-sm">Khám phá sản phẩm</a></div>
    </div>
@else
    <div class="d-grid gap-3">
        @foreach($orders as $order)
            @php $firstItem = $order->items->first(); @endphp
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 pb-3 mb-3 border-bottom">
                        <div>
                            <span class="fw-bold">#{{ $order->code }}</span>
                            <span class="text-muted small ms-2">{{ $order->created_at->format('d/m/Y H:i') }}</span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-light text-dark border">{{ $order->payment_method->shortLabel() }}</span>
                            <span class="badge bg-{{ $order->payment_status->badgeColor() }}">{{ $order->payment_status->label() }}</span>
                            @include('components.order-status-badge', ['status' => $order->status])
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                        <div>
                            <div class="fw-semibold">{{ $firstItem?->product_name }}</div>
                            <div class="small text-muted">
                                {{ $firstItem?->variant_name }} × {{ $firstItem?->quantity }}
                                @if($order->items->count() > 1)
                                    · và {{ $order->items->count() - 1 }} sản phẩm khác
                                @endif
                            </div>
                        </div>
                        <div class="text-end">
                            <div class="small text-muted">Tổng thanh toán</div>
                            <div class="fs-5 fw-bold text-danger mb-2">{{ vnd($order->total) }}</div>
                            <a href="{{ route('orders.show', $order) }}" class="btn btn-sm btn-outline-primary">Xem chi tiết</a>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="mt-4">
        {{ $orders->links() }}
    </div>
@endif
@endsection
