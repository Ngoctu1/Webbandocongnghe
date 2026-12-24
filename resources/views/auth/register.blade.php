@extends('layouts.shop')
@section('title', 'Đăng ký tài khoản')

@section('content')
<div class="container py-3">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4 p-md-5">
                    <div class="text-center mb-4">
                        <h4 class="fw-bold mb-1">Đăng ký tài khoản</h4>
                        <p class="text-muted small mb-0">Tạo tài khoản mua sắm nhanh chóng chỉ với 1 bước</p>
                    </div>

                    <form action="{{ route('register.store') }}" method="POST" novalidate>
                        @csrf
                        <div class="mb-3">
                            <label class="form-label fw-medium">Họ và tên <span class="text-danger">*</span></label>
                            <input type="text" name="full_name" value="{{ old('full_name') }}" class="form-control @error('full_name') is-invalid @enderror" placeholder="Nguyễn Văn A" required autofocus>
                            @error('full_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-medium">Email <span class="text-danger">*</span></label>
                            <input type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" placeholder="email@example.com" required>
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-medium">Số điện thoại <span class="text-danger">*</span></label>
                            <input type="tel" name="phone" value="{{ old('phone') }}" class="form-control @error('phone') is-invalid @enderror" placeholder="0912345678" pattern="^0(3|5|7|8|9)[0-9]{8}$" required>
                            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-medium">Mật khẩu <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="password" id="reg_password" name="password" class="form-control @error('password') is-invalid @enderror" placeholder="Tối thiểu 8 ký tự" minlength="8" required>
                                <button class="btn btn-outline-secondary" type="button" onclick="togglePwd('reg_password', this)"><i class="bi bi-eye"></i></button>
                                @error('password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-medium">Nhập lại mật khẩu <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="password" id="reg_password_confirm" name="password_confirmation" class="form-control" placeholder="Nhập lại mật khẩu phía trên" minlength="8" required>
                                <button class="btn btn-outline-secondary" type="button" onclick="togglePwd('reg_password_confirm', this)"><i class="bi bi-eye"></i></button>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                            <i class="bi bi-person-plus me-1"></i>Đăng ký
                        </button>
                    </form>

                    <div class="text-center mt-4 small">
                        Đã có tài khoản? <a href="{{ route('login') }}" class="fw-semibold text-decoration-none">Đăng nhập ngay</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function togglePwd(id, btn) {
    const input = document.getElementById(id);
    const icon = btn.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'bi bi-eye-slash';
    } else {
        input.type = 'password';
        icon.className = 'bi bi-eye';
    }
}
</script>
@endpush
