@extends('layouts.shop')
@section('title', '403 - Không có quyền truy cập')

@section('content')
<div class="container py-5 text-center">
    <div class="display-3 fw-bold text-danger mb-2">403</div>
    <h4 class="fw-bold mb-2">Bạn không có quyền truy cập trang này</h4>
    <p class="text-muted mb-4">{{ $exception->getMessage() ?: 'Tài khoản của bạn không được cấp quyền thực hiện thao tác này.' }}</p>
    <a href="{{ route('home') }}" class="btn btn-primary">Về trang chủ</a>
</div>
@endsection
