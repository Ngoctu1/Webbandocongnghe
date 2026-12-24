@extends('layouts.account')
@section('title', 'Hồ sơ & Địa chỉ')

@section('account_content')
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body p-4">
        <h5 class="fw-bold mb-3">Thông tin cá nhân</h5>
        <form action="{{ route('account.profile.update') }}" method="POST">
            @csrf
            @method('PUT')
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-medium">Họ và tên</label>
                    <input type="text" name="full_name" value="{{ old('full_name', $user->full_name) }}" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-medium">Số điện thoại</label>
                    <input type="tel" name="phone" value="{{ old('phone', $user->phone) }}" class="form-control" required>
                </div>
                <div class="col-md-12">
                    <label class="form-label fw-medium">Email đăng nhập</label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" class="form-control" required>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary">Lưu thông tin</button>
                </div>
            </div>
        </form>
    </div>
</div>

@if($user->hasRole('customer'))
@php $addr = $user->default_address ?? []; @endphp
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body p-4">
        <h5 class="fw-bold mb-3">Địa chỉ nhận hàng mặc định</h5>
        <form action="{{ route('account.address.update') }}" method="POST">
            @csrf
            @method('PUT')
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-medium">Họ tên người nhận</label>
                    <input type="text" name="receiver_name" value="{{ old('receiver_name', $addr['receiver_name'] ?? $user->full_name) }}" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-medium">Số điện thoại nhận hàng</label>
                    <input type="tel" name="phone" value="{{ old('phone', $addr['phone'] ?? $user->phone) }}" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-medium">Tỉnh / Thành phố</label>
                    <input type="text" name="province" value="{{ old('province', $addr['province'] ?? '') }}" class="form-control" placeholder="TP. Hồ Chí Minh" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-medium">Phường / Xã</label>
                    <input type="text" name="ward" value="{{ old('ward', $addr['ward'] ?? '') }}" class="form-control" placeholder="Phường Bến Nghé" required>
                </div>
                <div class="col-12">
                    <label class="form-label fw-medium">Số nhà, tên đường</label>
                    <input type="text" name="street" value="{{ old('street', $addr['street'] ?? '') }}" class="form-control" placeholder="45 Lê Thánh Tôn" required>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-outline-primary">Lưu địa chỉ mặc định</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endif

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-4">
        <h5 class="fw-bold mb-3">Đổi mật khẩu</h5>
        <form action="{{ route('account.password.update') }}" method="POST">
            @csrf
            @method('PUT')
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label fw-medium">Mật khẩu hiện tại</label>
                    <input type="password" name="current_password" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-medium">Mật khẩu mới</label>
                    <input type="password" name="password" class="form-control" minlength="8" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-medium">Nhập lại mật khẩu mới</label>
                    <input type="password" name="password_confirmation" class="form-control" minlength="8" required>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-outline-secondary">Cập nhật mật khẩu</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
