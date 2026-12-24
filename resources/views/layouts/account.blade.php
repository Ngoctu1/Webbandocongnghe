@extends('layouts.shop')

@section('content')
<div class="container">
    <div class="row g-4">
        <div class="col-lg-3">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center gap-3 pb-3 mb-3 border-bottom">
                        <div class="bg-primary-subtle text-primary rounded-circle d-flex align-items-center justify-content-center fw-bold fs-5" style="width:46px;height:46px;">
                            {{ mb_strtoupper(mb_substr(auth()->user()->full_name, 0, 1)) }}
                        </div>
                        <div class="overflow-hidden">
                            <div class="fw-bold text-truncate">{{ auth()->user()->full_name }}</div>
                            <div class="small text-muted text-truncate">{{ auth()->user()->phone }}</div>
                        </div>
                    </div>
                    <div class="nav flex-column nav-pills gap-1">
                        <a href="{{ route('account.profile') }}" class="nav-link {{ request()->routeIs('account.profile') ? 'active' : 'text-dark' }}">
                            <i class="bi bi-person me-2"></i>Hồ sơ & Địa chỉ
                        </a>
                        @if(auth()->user()->hasRole('customer'))
                            <a href="{{ route('orders.index') }}" class="nav-link {{ request()->routeIs('orders.*') ? 'active' : 'text-dark' }}">
                                <i class="bi bi-bag-check me-2"></i>Đơn hàng của tôi
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-9">
            @yield('account_content')
        </div>
    </div>
</div>
@endsection
