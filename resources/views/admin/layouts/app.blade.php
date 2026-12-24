<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Quản trị') — {{ config('shop.name', 'TechZone') }} Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            background: #f1f5f9;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            min-height: 100vh;
        }
        .admin-sidebar {
            width: 250px;
            min-height: 100vh;
            background: #0f172a;
            color: #cbd5e1;
            flex-shrink: 0;
        }
        .admin-sidebar .nav-link {
            color: #cbd5e1;
            border-radius: 10px;
            padding: 0.55rem 0.9rem;
            font-size: 0.92rem;
            margin-bottom: 2px;
        }
        .admin-sidebar .nav-link:hover {
            background: rgba(255,255,255,0.08);
            color: #fff;
        }
        .admin-sidebar .nav-link.active {
            background: #1d4ed8;
            color: #fff;
            font-weight: 600;
        }
        .admin-topbar {
            background: #fff;
            border-bottom: 1px solid #e2e8f0;
        }
        @media (max-width: 991.98px) {
            .admin-sidebar { width: 100%; min-height: auto; }
        }
    </style>
</head>
<body>
<div class="d-lg-flex">
    <aside class="admin-sidebar p-3 d-flex flex-column">
        <a href="{{ route('admin.dashboard') }}" class="text-white text-decoration-none d-flex align-items-center gap-2 px-2 py-2 mb-3 border-bottom border-secondary">
            <span class="bg-primary rounded-3 px-2 py-1 fw-bold"><i class="bi bi-cpu"></i></span>
            <div>
                <div class="fw-bold">{{ config('shop.name', 'TechZone') }}</div>
                <div class="text-secondary" style="font-size: 0.75rem;">Hệ thống Quản trị</div>
            </div>
        </a>

        <nav class="nav flex-column flex-grow-1">
            <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">
                <i class="bi bi-speedometer2 me-2"></i>Tổng quan
            </a>

            @can('order.view')
                <a class="nav-link {{ request()->routeIs('admin.orders.*') ? 'active' : '' }}" href="{{ route('admin.orders.index') }}">
                    <i class="bi bi-receipt me-2"></i>Đơn hàng
                </a>
            @endcan

            @can('product.update')
                <a class="nav-link {{ request()->routeIs('admin.products.*') ? 'active' : '' }}" href="{{ route('admin.products.index') }}">
                    <i class="bi bi-laptop me-2"></i>Sản phẩm & Biến thể
                </a>
            @endcan

            @can('category.manage')
                <a class="nav-link {{ request()->routeIs('admin.categories.*') ? 'active' : '' }}" href="{{ route('admin.categories.index') }}">
                    <i class="bi bi-diagram-3 me-2"></i>Danh mục
                </a>
            @endcan

            @can('inventory.receive')
                <a class="nav-link {{ request()->routeIs('admin.inventory.*') ? 'active' : '' }}" href="{{ route('admin.inventory.index') }}">
                    <i class="bi bi-box-seam me-2"></i>Kho hàng
                </a>
            @endcan

            @can('payment.view')
                <a class="nav-link {{ request()->routeIs('admin.payments.*') ? 'active' : '' }}" href="{{ route('admin.payments.index') }}">
                    <i class="bi bi-credit-card me-2"></i>Giao dịch thanh toán
                </a>
            @endcan

            @can('customer.view')
                <a class="nav-link {{ request()->routeIs('admin.customers.*') ? 'active' : '' }}" href="{{ route('admin.customers.index') }}">
                    <i class="bi bi-people me-2"></i>Khách hàng
                </a>
            @endcan

            @can('report.view')
                <a class="nav-link {{ request()->routeIs('admin.reports.*') ? 'active' : '' }}" href="{{ route('admin.reports.index') }}">
                    <i class="bi bi-bar-chart-line me-2"></i>Báo cáo doanh thu
                </a>
            @endcan

            @can('staff.manage')
                <a class="nav-link {{ request()->routeIs('admin.staff.*') ? 'active' : '' }}" href="{{ route('admin.staff.index') }}">
                    <i class="bi bi-person-badge me-2"></i>Nhân sự & Quyền
                </a>
            @endcan
        </nav>

        <div class="pt-3 mt-3 border-top border-secondary small">
            <a href="{{ route('home') }}" class="btn btn-outline-light btn-sm w-100">
                <i class="bi bi-shop me-1"></i>Xem trang bán hàng
            </a>
        </div>
    </aside>

    <div class="flex-grow-1 d-flex flex-column min-vh-100">
        <header class="admin-topbar px-4 py-3 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0">@yield('page_title', 'Bảng điều khiển')</h5>
            <div class="d-flex align-items-center gap-3">
                <div class="text-end small">
                    <div class="fw-semibold">{{ auth()->user()->full_name }}</div>
                    <span class="badge bg-primary-subtle text-primary">{{ auth()->user()->roleLabel() }}</span>
                </div>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-box-arrow-right me-1"></i>Đăng xuất</button>
                </form>
            </div>
        </header>

        <main class="p-4 flex-grow-1">
            @include('components.alert')
            @yield('content')
        </main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
