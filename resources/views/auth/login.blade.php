@extends('layouts.shop')
@section('title', 'Đăng nhập')

@section('content')
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4 p-md-5">
                    <div class="text-center mb-4">
                        <h4 class="fw-bold mb-1">Đăng nhập</h4>
                        <p class="text-muted small mb-0">Đăng nhập để quản lý giỏ hàng và đơn hàng của bạn</p>
                    </div>

                    <form action="{{ route('login.store') }}" method="POST" novalidate>
                        @csrf
                        <div class="mb-3">
                            <label class="form-label fw-medium">Email</label>
                            <input type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" placeholder="email@example.com" required autofocus>
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-medium">Mật khẩu</label>
                            <div class="input-group">
                                <input type="password" id="login_password" name="password" class="form-control @error('password') is-invalid @enderror" placeholder="Nhập mật khẩu" required>
                                <button class="btn btn-outline-secondary" type="button" onclick="const i=document.getElementById('login_password');i.type=i.type==='password'?'text':'password';"><i class="bi bi-eye"></i></button>
                            </div>
                        </div>

                        <div class="form-check mb-4">
                            <input class="form-check-input" type="checkbox" name="remember" value="1" id="remember_me" {{ old('remember') ? 'checked' : '' }}>
                            <label class="form-check-label small" for="remember_me">Ghi nhớ đăng nhập</label>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                            <i class="bi bi-box-arrow-in-right me-1"></i>Đăng nhập
                        </button>
                    </form>

                    <div class="text-center mt-4 small">
                        Chưa có tài khoản? <a href="{{ route('register') }}" class="fw-semibold text-decoration-none">Đăng ký tài khoản mới</a>
                    </div>

                    @if(config('shop.show_demo_accounts', true))
                        <div class="mt-4 pt-3 border-top small text-muted">
                            <div class="fw-semibold mb-1">Tài khoản thử nghiệm (Mật khẩu: <code>12345678</code>):</div>
                            <div>• Khách hàng: <code>khach@techshop.test</code></div>
                            <div>• Nhân viên: <code>staff@techshop.test</code></div>
                            <div>• Quản lý: <code>manager@techshop.test</code></div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
