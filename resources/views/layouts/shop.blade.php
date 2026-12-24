<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('shop.name', 'TechZone')) — Hệ thống bán đồ công nghệ chính hãng</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --tz-primary: #1d4ed8;
            --tz-primary-dark: #1e3a8a;
            --tz-dark: #0f172a;
            --tz-momo: #a50064;
        }
        body {
            background-color: #f8fafc;
            color: #0f172a;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .tz-topbar {
            background: var(--tz-dark);
            color: #cbd5e1;
            font-size: 0.84rem;
        }
        .tz-navbar {
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
        }
        .tz-catbar {
            background: #1e293b;
        }
        .tz-catbar .dropdown-menu {
            z-index: 1050;
        }
        .tz-catbar .nav-link {
            color: #f1f5f9;
            font-weight: 500;
            font-size: 0.92rem;
            padding: 0.6rem 1rem;
        }
        .tz-catbar .nav-link:hover {
            color: #60a5fa;
            background: rgba(255,255,255,0.05);
        }
        .product-card {
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            transition: transform .18s ease, box-shadow .18s ease;
            background: #fff;
            overflow: hidden;
        }
        .product-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px -8px rgba(15, 23, 42, 0.14);
        }
        .product-card .thumb-wrap {
            aspect-ratio: 4 / 3;
            background: #0f172a;
            overflow: hidden;
            position: relative;
        }
        .product-card .thumb-wrap img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .price-final {
            color: #dc2626;
            font-weight: 700;
            font-size: 1.1rem;
        }
        .price-old {
            color: #94a3b8;
            text-decoration: line-through;
            font-size: 0.86rem;
        }
        .btn-momo {
            background-color: var(--tz-momo);
            border-color: var(--tz-momo);
            color: #fff;
        }
        .btn-momo:hover {
            background-color: #880052;
            border-color: #880052;
            color: #fff;
        }
        .variant-pill {
            cursor: pointer;
            border: 2px solid #cbd5e1;
            border-radius: 10px;
            padding: 0.55rem 0.9rem;
            background: #fff;
            transition: all .15s;
        }
        .variant-pill.active {
            border-color: var(--tz-primary);
            background: #eff6ff;
            color: var(--tz-primary-dark);
            font-weight: 600;
        }
        .variant-pill.out-of-stock {
            opacity: 0.55;
        }
        main { flex: 1; }
        footer {
            background: #0f172a;
            color: #94a3b8;
        }
    </style>
    @stack('styles')
</head>
<body>
    <div class="tz-topbar py-1">
        <div class="container d-flex justify-content-between align-items-center">
            <div>
                <i class="bi bi-shield-check text-info me-1"></i> Chính hãng 100% · Miễn phí giao hàng đơn từ {{ vnd(config('shop.free_shipping_from')) }}
            </div>
            <div class="d-none d-md-flex gap-3">
                <span><i class="bi bi-telephone me-1"></i>Hotline: {{ config('shop.hotline') }}</span>
            </div>
        </div>
    </div>

    <header class="tz-navbar sticky-top shadow-sm">
        <div class="container py-3">
            <div class="row align-items-center g-3">
                <div class="col-6 col-lg-3">
                    <a href="{{ route('home') }}" class="text-decoration-none d-flex align-items-center gap-2">
                        <span class="bg-primary text-white rounded-3 px-2 py-1 fw-bold"><i class="bi bi-cpu"></i></span>
                        <span class="fs-4 fw-bold text-dark">{{ config('shop.name', 'TechZone') }}</span>
                    </a>
                </div>

                <div class="col-12 col-lg-5 order-3 order-lg-2">
                    <form action="{{ route('products.index') }}" method="GET" class="input-group">
                        <input type="text" name="q" value="{{ request('q') }}" class="form-control border-primary-subtle" placeholder="Tìm điện thoại, laptop, tai nghe, mã SKU...">
                        <button class="btn btn-primary px-3" type="submit"><i class="bi bi-search"></i></button>
                    </form>
                </div>

                <div class="col-6 col-lg-4 order-2 order-lg-3 d-flex justify-content-end align-items-center gap-2">
                    @auth
                        @if(auth()->user()->hasRole('customer'))
                            <a href="{{ route('cart.index') }}" class="btn btn-outline-primary position-relative">
                                <i class="bi bi-cart3"></i> <span class="d-none d-sm-inline ms-1">Giỏ hàng</span>
                                @if(($cartCount ?? 0) > 0)
                                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                        {{ $cartCount }}
                                    </span>
                                @endif
                            </a>
                        @endif

                        @if(auth()->user()->isStaff())
                            <a href="{{ route('admin.dashboard') }}" class="btn btn-dark">
                                <i class="bi bi-speedometer2 me-1"></i>Quản trị
                            </a>
                        @endif

                        <div class="dropdown">
                            <button class="btn btn-light border dropdown-toggle d-flex align-items-center gap-1" type="button" data-bs-toggle="dropdown">
                                <i class="bi bi-person-circle text-primary"></i>
                                <span class="d-none d-md-inline text-truncate" style="max-width: 130px;">{{ auth()->user()->full_name }}</span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                <li class="dropdown-header small text-muted">{{ auth()->user()->email }}</li>
                                <li><a class="dropdown-item" href="{{ route('account.profile') }}"><i class="bi bi-person me-2"></i>Hồ sơ cá nhân</a></li>
                                @if(auth()->user()->hasRole('customer'))
                                    <li><a class="dropdown-item" href="{{ route('orders.index') }}"><i class="bi bi-bag-check me-2"></i>Đơn hàng của tôi</a></li>
                                @endif
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form action="{{ route('logout') }}" method="POST">
                                        @csrf
                                        <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Đăng xuất</button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    @else
                        <a href="{{ route('cart.index') }}" class="btn btn-outline-secondary">
                            <i class="bi bi-cart3"></i>
                        </a>
                        <a href="{{ route('login') }}" class="btn btn-outline-primary">Đăng nhập</a>
                        <a href="{{ route('register') }}" class="btn btn-primary">Đăng ký</a>
                    @endauth
                </div>
            </div>
        </div>

        <nav class="tz-catbar">
            <div class="container">
                <ul class="nav flex-wrap">
                    <li class="nav-item">
                        <a class="nav-link text-nowrap" href="{{ route('products.index') }}"><i class="bi bi-grid me-1"></i>Tất cả sản phẩm</a>
                    </li>
                    @foreach(($menuCategories ?? []) as $cat)
                        @if($cat->children->isNotEmpty())
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle text-nowrap" href="{{ route('categories.show', $cat) }}" data-bs-toggle="dropdown">
                                    {{ $cat->name }}
                                </a>
                                <ul class="dropdown-menu shadow-sm">
                                    <li><a class="dropdown-item fw-semibold" href="{{ route('categories.show', $cat) }}">Tất cả {{ $cat->name }}</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                    @foreach($cat->children as $child)
                                        <li><a class="dropdown-item" href="{{ route('categories.show', $child) }}">{{ $child->name }}</a></li>
                                    @endforeach
                                </ul>
                            </li>
                        @else
                            <li class="nav-item">
                                <a class="nav-link text-nowrap" href="{{ route('categories.show', $cat) }}">{{ $cat->name }}</a>
                            </li>
                        @endif
                    @endforeach
                </ul>
            </div>
        </nav>
    </header>

    <main class="py-4">
        <div class="container">
            @include('components.alert')
        </div>
        @yield('content')
    </main>

    <footer class="pt-5 pb-4 mt-5">
        <div class="container">
            <div class="row g-4">
                <div class="col-md-5">
                    <h5 class="text-white fw-bold mb-3"><i class="bi bi-cpu text-primary me-2"></i>{{ config('shop.name', 'TechZone') }}</h5>
                    <p class="small mb-2">Hệ thống bán lẻ điện thoại, laptop, máy tính bảng và phụ kiện công nghệ chính hãng tại Việt Nam.</p>
                    <p class="small mb-1"><i class="bi bi-geo-alt me-2 text-primary"></i>Địa chỉ: {{ config('shop.address') }}</p>
                    <p class="small mb-1"><i class="bi bi-telephone me-2 text-primary"></i>Số điện thoại: <strong class="text-white">{{ config('shop.hotline') }}</strong></p>
                    <p class="small mb-0"><i class="bi bi-envelope me-2 text-primary"></i>Email: {{ config('shop.email') }}</p>
                </div>
                <div class="col-6 col-md-3">
                    <h6 class="text-white fw-semibold mb-3">Hỗ trợ khách hàng</h6>
                    <ul class="list-unstyled small d-grid gap-2">
                        <li><a href="{{ route('products.index') }}" class="text-decoration-none text-secondary">Danh mục sản phẩm</a></li>
                        <li><span class="text-secondary">Thanh toán COD & Ví MoMo</span></li>
                    </ul>
                </div>
                <div class="col-6 col-md-4">
                    <h6 class="text-white fw-semibold mb-3">Cam kết dịch vụ</h6>
                    <div class="small d-grid gap-2">
                        <div><i class="bi bi-check2-circle text-success me-2"></i>Bảo hành chính hãng từ 12 – 24 tháng</div>
                        <div><i class="bi bi-check2-circle text-success me-2"></i>Giữ kho tự động ngay khi đặt hàng</div>
                        <div><i class="bi bi-check2-circle text-success me-2"></i>Hỗ trợ thanh toán MoMo Test & COD</div>
                    </div>
                </div>
            </div>
            <hr class="border-secondary my-4">
            <div class="text-center small">© {{ date('Y') }} {{ config('shop.name', 'TechZone') }}. Xây dựng trên nền tảng Laravel MVC & MySQL.</div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>
