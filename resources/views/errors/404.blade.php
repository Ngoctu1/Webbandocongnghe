@extends('layouts.shop')
@section('title', '404 - Không tìm thấy trang')

@section('content')
<div class="container py-5 text-center">
    <div class="display-3 fw-bold text-primary mb-2">404</div>
    <h4 class="fw-bold mb-2">Trang không tồn tại hoặc sản phẩm đã ẩn</h4>
    <p class="text-muted mb-4">Đường dẫn bạn truy cập không tồn tại hoặc đã thay đổi.</p>
    <a href="{{ route('home') }}" class="btn btn-primary">Về trang chủ</a>
</div>
@endsection
