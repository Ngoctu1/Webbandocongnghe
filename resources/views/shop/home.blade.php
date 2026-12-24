@extends('layouts.shop')
@section('title', 'Trang chủ — Đại Tiệc Giáng Sinh Công Nghệ')

@push('styles')
<style>
    .xmas-carousel {
        border-radius: 20px;
        overflow: hidden;
        box-shadow: 0 18px 40px -12px rgba(153, 27, 27, 0.32);
        position: relative;
    }
    .xmas-slide {
        min-height: 410px;
        background-size: cover;
        background-position: center;
        position: relative;
        display: flex;
        align-items: center;
    }
    .xmas-overlay-1 {
        background: linear-gradient(105deg, rgba(127, 29, 29, 0.94) 0%, rgba(153, 27, 27, 0.85) 52%, rgba(15, 23, 42, 0.68) 100%);
    }
    .xmas-overlay-2 {
        background: linear-gradient(105deg, rgba(6, 78, 59, 0.95) 0%, rgba(20, 83, 45, 0.86) 52%, rgba(15, 23, 42, 0.70) 100%);
    }
    .xmas-overlay-3 {
        background: linear-gradient(105deg, rgba(88, 28, 135, 0.93) 0%, rgba(157, 23, 77, 0.86) 52%, rgba(15, 23, 42, 0.70) 100%);
    }
    .xmas-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: linear-gradient(90deg, #fef08a, #facc15);
        color: #7f1d1d;
        font-weight: 800;
        font-size: 0.82rem;
        letter-spacing: 0.5px;
        padding: 0.42rem 1rem;
        border-radius: 999px;
        box-shadow: 0 4px 14px rgba(250, 204, 21, 0.35);
    }
    .xmas-glass-card {
        background: rgba(255, 255, 255, 0.12);
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255, 255, 255, 0.24);
        border-radius: 18px;
        padding: 1.25rem;
    }
    .xmas-snow {
        position: absolute;
        inset: 0;
        pointer-events: none;
        overflow: hidden;
        z-index: 2;
    }
    .xmas-snow span {
        position: absolute;
        top: -20px;
        color: rgba(255, 255, 255, 0.75);
        user-select: none;
        animation: snowfall linear infinite;
    }
    @keyframes snowfall {
        0% { transform: translateY(-20px) translateX(0) rotate(0deg); opacity: 0.9; }
        100% { transform: translateY(450px) translateX(25px) rotate(360deg); opacity: 0.15; }
    }
    .xmas-carousel .carousel-indicators [data-bs-target] {
        width: 28px;
        height: 5px;
        border-radius: 999px;
    }
    .xmas-feature-strip {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
    }
</style>
@endpush

@section('content')
<div class="container">
    {{-- Banner Slide 3 chạy chủ đề Giáng Sinh --}}
    <div id="christmasHeroCarousel" class="carousel slide xmas-carousel mb-4" data-bs-ride="carousel" data-bs-interval="4000">
        {{-- Hiệu ứng tuyết rơi Giáng Sinh --}}
        <div class="xmas-snow" aria-hidden="true">
            <span style="left:6%; animation-duration:6s; animation-delay:0s; font-size:14px;">❄</span>
            <span style="left:16%; animation-duration:8s; animation-delay:1.5s; font-size:18px;">❅</span>
            <span style="left:28%; animation-duration:7s; animation-delay:0.7s; font-size:12px;">❄</span>
            <span style="left:42%; animation-duration:9s; animation-delay:2.1s; font-size:16px;">❆</span>
            <span style="left:57%; animation-duration:6.5s; animation-delay:0.4s; font-size:15px;">❄</span>
            <span style="left:71%; animation-duration:8.5s; animation-delay:1.8s; font-size:19px;">❅</span>
            <span style="left:84%; animation-duration:7.2s; animation-delay:1.1s; font-size:13px;">❄</span>
            <span style="left:93%; animation-duration:6.8s; animation-delay:2.6s; font-size:17px;">❆</span>
        </div>

        <div class="carousel-indicators" style="z-index: 4;">
            <button type="button" data-bs-target="#christmasHeroCarousel" data-bs-slide-to="0" class="active" aria-current="true" aria-label="Slide 1"></button>
            <button type="button" data-bs-target="#christmasHeroCarousel" data-bs-slide-to="1" aria-label="Slide 2"></button>
            <button type="button" data-bs-target="#christmasHeroCarousel" data-bs-slide-to="2" aria-label="Slide 3"></button>
        </div>

        <div class="carousel-inner">
            {{-- SLIDE 1: Đại Tiệc Giáng Sinh Điện Thoại Flagship --}}
            <div class="carousel-item active">
                <div class="xmas-slide" style="background-image: url('{{ asset('images/banners/xmas-slide-1.jpg') }}');">
                    <div class="xmas-overlay-1 w-100 h-100 py-5 px-4 px-md-5 d-flex align-items-center" style="min-height: 410px;">
                        <div class="row align-items-center g-4 w-100 mx-auto" style="max-width: 1120px; position: relative; z-index: 3;">
                            <div class="col-lg-7 text-white">
                                <div class="xmas-badge mb-3">
                                    <span>🎄</span> MERRY CHRISTMAS 2026 · SIÊU SALE ĐẾN 18%
                                </div>
                                <h1 class="display-6 fw-bold mb-3">Đại Tiệc Công Nghệ Mùa Giáng Sinh An Lành</h1>
                                <p class="fs-6 text-light opacity-90 mb-4">
                                    Lên đời <strong>iPhone 16 Pro Max</strong>, <strong>Samsung Galaxy S24 Ultra</strong> &amp; <strong>Xiaomi 14T Pro</strong> chính hãng VN/A với mức giảm đến 6.000.000₫. Thanh toán nhanh qua Ví MoMo hoặc COD tận nhà!
                                </p>
                                <div class="d-flex flex-wrap gap-2">
                                    <a href="{{ url('/danh-muc/dien-thoai') }}" class="btn btn-warning fw-bold px-4 py-2 text-dark">
                                        <i class="bi bi-gift-fill me-1 text-danger"></i>Săn Điện Thoại Noel
                                    </a>
                                    <a href="{{ route('products.index') }}" class="btn btn-outline-light px-4 py-2">
                                        Xem tất cả ưu đãi <i class="bi bi-arrow-right ms-1"></i>
                                    </a>
                                </div>
                            </div>
                            <div class="col-lg-5 d-none d-lg-block">
                                <div class="xmas-glass-card text-white">
                                    <div class="d-flex align-items-center gap-3 mb-3">
                                        <img src="{{ asset('images/products/iphone-16-pro-max-chinh-hang-vna.jpg') }}" alt="iPhone 16 Pro Max" class="rounded-3 shadow" style="width:92px;height:72px;object-fit:cover;">
                                        <div>
                                            <span class="badge bg-danger mb-1">Deal Noel Hot</span>
                                            <div class="fw-bold">iPhone 16 Pro Max 256GB</div>
                                            <div class="text-warning fw-bold">Chỉ 32.990.000₫</div>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center gap-3">
                                        <img src="{{ asset('images/products/samsung-galaxy-s24-ultra-5g.jpg') }}" alt="Galaxy S24 Ultra" class="rounded-3 shadow" style="width:92px;height:72px;object-fit:cover;">
                                        <div>
                                            <span class="badge bg-warning text-dark mb-1">Giảm 6 Triệu</span>
                                            <div class="fw-bold">Galaxy S24 Ultra 5G</div>
                                            <div class="text-warning fw-bold">Chỉ 27.990.000₫</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- SLIDE 2: Giáng Sinh Xanh - MacBook & Laptop Gaming --}}
            <div class="carousel-item">
                <div class="xmas-slide" style="background-image: url('{{ asset('images/banners/xmas-slide-2.jpg') }}');">
                    <div class="xmas-overlay-2 w-100 h-100 py-5 px-4 px-md-5 d-flex align-items-center" style="min-height: 410px;">
                        <div class="row align-items-center g-4 w-100 mx-auto" style="max-width: 1120px; position: relative; z-index: 3;">
                            <div class="col-lg-7 text-white">
                                <div class="xmas-badge mb-3">
                                    <span>🎅</span> MERRY TECHMAS · FREESHIP ĐƠN TỪ 500K
                                </div>
                                <h2 class="display-6 fw-bold mb-3">Nâng Cấp Laptop — Đón Năm Mới Bứt Phá</h2>
                                <p class="fs-6 text-light opacity-90 mb-4">
                                    Sẵn kho <strong>MacBook Air M3 16GB</strong>, <strong>ASUS ROG Strix G16 RTX 4060</strong> và <strong>Dell Inspiron Core 7</strong>. Bảo hành chính hãng 12–24 tháng, giữ hàng tự động ngay khi đặt!
                                </p>
                                <div class="d-flex flex-wrap gap-2">
                                    <a href="{{ url('/danh-muc/laptop') }}" class="btn btn-warning fw-bold px-4 py-2 text-dark">
                                        <i class="bi bi-laptop me-1"></i>Khám Phá Laptop Ngay
                                    </a>
                                    <a href="{{ url('/danh-muc/may-tinh-bang') }}" class="btn btn-outline-light px-4 py-2">
                                        Xem iPad M2
                                    </a>
                                </div>
                            </div>
                            <div class="col-lg-5 d-none d-lg-block">
                                <div class="xmas-glass-card text-white">
                                    <div class="d-flex align-items-center gap-3 mb-3">
                                        <img src="{{ asset('images/products/macbook-air-m3-136-inch-2024.jpg') }}" alt="MacBook Air M3" class="rounded-3 shadow" style="width:92px;height:72px;object-fit:cover;">
                                        <div>
                                            <span class="badge bg-info text-dark mb-1">Bán chạy mùa lễ</span>
                                            <div class="fw-bold">MacBook Air M3 16GB/256GB</div>
                                            <div class="text-warning fw-bold">Chỉ 25.990.000₫</div>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center gap-3">
                                        <img src="{{ asset('images/products/asus-rog-strix-g16-gaming.jpg') }}" alt="ASUS ROG Strix G16" class="rounded-3 shadow" style="width:92px;height:72px;object-fit:cover;">
                                        <div>
                                            <span class="badge bg-danger mb-1">Chiến thần RTX 4060</span>
                                            <div class="fw-bold">ASUS ROG Strix G16 Gaming</div>
                                            <div class="text-warning fw-bold">Chỉ 32.490.000₫</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- SLIDE 3: Quà Tặng Giáng Sinh Phụ Kiện & Âm Thanh --}}
            <div class="carousel-item">
                <div class="xmas-slide" style="background-image: url('{{ asset('images/banners/xmas-slide-3.jpg') }}');">
                    <div class="xmas-overlay-3 w-100 h-100 py-5 px-4 px-md-5 d-flex align-items-center" style="min-height: 410px;">
                        <div class="row align-items-center g-4 w-100 mx-auto" style="max-width: 1120px; position: relative; z-index: 3;">
                            <div class="col-lg-7 text-white">
                                <div class="xmas-badge mb-3">
                                    <span>🎁</span> HỘP QUÀ GIÁNG SINH · GIÁ CHỈ TỪ 650.000₫
                                </div>
                                <h2 class="display-6 fw-bold mb-3">Trao Quà Công Nghệ — Trọn Vẹn Đêm Noel</h2>
                                <p class="fs-6 text-light opacity-90 mb-4">
                                    Gợi ý quà tặng tinh tế: <strong>AirPods Pro 2 USB-C</strong>, <strong>Sony WH-1000XM5</strong>, <strong>Apple Watch Series 10</strong>, chuột <strong>Logitech MX Master 3S</strong> và sạc nhanh <strong>Anker GaN 65W</strong>.
                                </p>
                                <div class="d-flex flex-wrap gap-2">
                                    <a href="{{ url('/danh-muc/phu-kien') }}" class="btn btn-warning fw-bold px-4 py-2 text-dark">
                                        <i class="bi bi-headphones me-1"></i>Chọn Quà Phụ Kiện
                                    </a>
                                    <a href="{{ url('/danh-muc/dong-ho-thong-minh') }}" class="btn btn-outline-light px-4 py-2">
                                        Apple Watch Series 10
                                    </a>
                                </div>
                            </div>
                            <div class="col-lg-5 d-none d-lg-block">
                                <div class="xmas-glass-card text-white">
                                    <div class="d-flex align-items-center gap-3 mb-3">
                                        <img src="{{ asset('images/products/tai-nghe-apple-airpods-pro-2-usb-c.jpg') }}" alt="AirPods Pro 2" class="rounded-3 shadow" style="width:92px;height:72px;object-fit:cover;">
                                        <div>
                                            <span class="badge bg-success mb-1">Quà Noel Yêu Thích</span>
                                            <div class="fw-bold">AirPods Pro 2 MagSafe USB-C</div>
                                            <div class="text-warning fw-bold">Chỉ 5.490.000₫</div>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center gap-3">
                                        <img src="{{ asset('images/products/tai-nghe-chup-tai-sony-wh-1000xm5.jpg') }}" alt="Sony WH-1000XM5" class="rounded-3 shadow" style="width:92px;height:72px;object-fit:cover;">
                                        <div>
                                            <span class="badge bg-warning text-dark mb-1">Đỉnh cao ANC</span>
                                            <div class="fw-bold">Sony WH-1000XM5</div>
                                            <div class="text-warning fw-bold">Chỉ 6.790.000₫</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <button class="carousel-control-prev" type="button" data-bs-target="#christmasHeroCarousel" data-bs-slide="prev" style="width: 48px; z-index: 4;">
            <span class="carousel-control-prev-icon"></span>
            <span class="visually-hidden">Trước</span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#christmasHeroCarousel" data-bs-slide="next" style="width: 48px; z-index: 4;">
            <span class="carousel-control-next-icon"></span>
            <span class="visually-hidden">Tiếp</span>
        </button>
    </div>

    {{-- Thanh cam kết dịch vụ mùa lễ hội --}}
    <div class="xmas-feature-strip p-3 mb-5 shadow-sm">
        <div class="row g-3 text-center text-md-start">
            <div class="col-6 col-lg-3 d-flex align-items-center gap-3 justify-content-center justify-content-md-start">
                <span class="bg-danger-subtle text-danger rounded-3 p-2 fs-4"><i class="bi bi-gift"></i></span>
                <div>
                    <div class="fw-bold small">Ưu đãi Giáng Sinh</div>
                    <div class="text-muted" style="font-size: 0.8rem;">Giảm trực tiếp đến 18%</div>
                </div>
            </div>
            <div class="col-6 col-lg-3 d-flex align-items-center gap-3 justify-content-center justify-content-md-start">
                <span class="bg-primary-subtle text-primary rounded-3 p-2 fs-4"><i class="bi bi-truck"></i></span>
                <div>
                    <div class="fw-bold small">Freeship từ 500.000₫</div>
                    <div class="text-muted" style="font-size: 0.8rem;">Giao hàng nhanh toàn quốc</div>
                </div>
            </div>
            <div class="col-6 col-lg-3 d-flex align-items-center gap-3 justify-content-center justify-content-md-start">
                <span class="bg-warning-subtle text-warning-emphasis rounded-3 p-2 fs-4"><i class="bi bi-qr-code-scan"></i></span>
                <div>
                    <div class="fw-bold small">Ví MoMo &amp; COD</div>
                    <div class="text-muted" style="font-size: 0.8rem;">Thanh toán an toàn, tiện lợi</div>
                </div>
            </div>
            <div class="col-6 col-lg-3 d-flex align-items-center gap-3 justify-content-center justify-content-md-start">
                <span class="bg-success-subtle text-success rounded-3 p-2 fs-4"><i class="bi bi-shield-check"></i></span>
                <div>
                    <div class="fw-bold small">Chính hãng 100%</div>
                    <div class="text-muted" style="font-size: 0.8rem;">Bảo hành 12 – 24 tháng</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Danh mục nổi bật --}}
    <div class="mb-5">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="fw-bold mb-0">Danh mục nổi bật</h4>
            <a href="{{ route('products.index') }}" class="text-decoration-none small fw-semibold">Xem tất cả <i class="bi bi-chevron-right"></i></a>
        </div>
        <div class="row g-3">
            @foreach($categories as $cat)
                <div class="col-6 col-md-4 col-lg">
                    <a href="{{ route('categories.show', $cat) }}" class="card border-0 shadow-sm rounded-4 text-decoration-none text-dark h-100">
                        <div class="card-body text-center py-3">
                            <div class="fw-semibold">{{ $cat->name }}</div>
                            <div class="small text-muted">{{ $cat->children->count() > 0 ? $cat->children->count().' nhóm' : 'Khám phá' }}</div>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Đang giảm giá mùa Giáng Sinh --}}
    @if($saleProducts->isNotEmpty())
        <section class="mb-5">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="fw-bold mb-0"><i class="bi bi-stars text-danger me-1"></i>Deal Hot Mùa Giáng Sinh</h4>
                <a href="{{ route('products.index') }}" class="text-decoration-none small fw-semibold">Xem thêm <i class="bi bi-chevron-right"></i></a>
            </div>
            <div class="row g-3">
                @foreach($saleProducts as $product)
                    <div class="col-6 col-md-4 col-lg-3">
                        @include('components.product-card', ['product' => $product])
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Sản phẩm mới --}}
    <section class="mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="fw-bold mb-0">Sản phẩm mới nhất</h4>
            <a href="{{ route('products.index') }}" class="text-decoration-none small fw-semibold">Xem tất cả <i class="bi bi-chevron-right"></i></a>
        </div>
        <div class="row g-3">
            @foreach($newProducts as $product)
                <div class="col-6 col-md-4 col-lg-3">
                    @include('components.product-card', ['product' => $product])
                </div>
            @endforeach
        </div>
    </section>
</div>
@endsection
