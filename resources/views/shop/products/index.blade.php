@extends('layouts.shop')
@section('title', $currentCategory ? $currentCategory->name : 'Danh sách sản phẩm')

@section('content')
<div class="container">
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb small mb-0">
            <li class="breadcrumb-item"><a href="{{ route('home') }}">Trang chủ</a></li>
            @if($currentCategory)
                @if($currentCategory->parent)
                    <li class="breadcrumb-item"><a href="{{ route('categories.show', $currentCategory->parent) }}">{{ $currentCategory->parent->name }}</a></li>
                @endif
                <li class="breadcrumb-item active">{{ $currentCategory->name }}</li>
            @else
                <li class="breadcrumb-item active">Sản phẩm</li>
            @endif
        </ol>
    </nav>

    <div class="row g-4">
        {{-- Cột lọc --}}
        <div class="col-lg-3">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body">
                    <h6 class="fw-bold mb-3"><i class="bi bi-funnel me-1"></i>Bộ lọc tìm kiếm</h6>
                    <form action="{{ $currentCategory ? route('categories.show', $currentCategory) : route('products.index') }}" method="GET">
                        @if(request('q'))
                            <input type="hidden" name="q" value="{{ request('q') }}">
                        @endif

                        <div class="mb-3">
                            <div class="fw-semibold small mb-2">Thương hiệu</div>
                            @php $selectedBrands = (array) request('brand', []); @endphp
                            <div class="d-grid gap-1">
                                @foreach($brands as $brandName)
                                    <label class="form-check small">
                                        <input class="form-check-input" type="checkbox" name="brand[]" value="{{ $brandName }}" {{ in_array($brandName, $selectedBrands, true) ? 'checked' : '' }}>
                                        <span class="form-check-label">{{ $brandName }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="fw-semibold small mb-2">Khoảng giá (VND)</div>
                            <div class="input-group input-group-sm mb-2">
                                <span class="input-group-text">Từ</span>
                                <input type="number" name="min_price" value="{{ request('min_price') }}" class="form-control" placeholder="0" min="0" step="100000">
                            </div>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text">Đến</span>
                                <input type="number" name="max_price" value="{{ request('max_price') }}" class="form-control" placeholder="50000000" min="0" step="100000">
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="fw-semibold small mb-2">Sắp xếp</div>
                            <select name="sort" class="form-select form-select-sm">
                                <option value="newest" {{ $sort === 'newest' ? 'selected' : '' }}>Mới nhất</option>
                                <option value="price_asc" {{ $sort === 'price_asc' ? 'selected' : '' }}>Giá tăng dần</option>
                                <option value="price_desc" {{ $sort === 'price_desc' ? 'selected' : '' }}>Giá giảm dần</option>
                            </select>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-sm">Áp dụng bộ lọc</button>
                            <a href="{{ $currentCategory ? route('categories.show', $currentCategory) : route('products.index') }}" class="btn btn-outline-secondary btn-sm">Xóa lọc</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Danh sách --}}
        <div class="col-lg-9">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                <div>
                    <h4 class="fw-bold mb-0">
                        @if(request('q'))
                            Kết quả cho “{{ request('q') }}”
                        @elseif($currentCategory)
                            {{ $currentCategory->name }}
                        @else
                            Tất cả sản phẩm
                        @endif
                    </h4>
                    <div class="small text-muted">Tìm thấy {{ $products->total() }} sản phẩm</div>
                </div>
            </div>

            @if($products->isEmpty())
                <div class="card border-0 shadow-sm rounded-4 p-5 text-center">
                    <i class="bi bi-search fs-1 text-muted mb-2"></i>
                    <h5>Không tìm thấy sản phẩm phù hợp</h5>
                    <p class="text-muted small mb-3">Hãy thử thay đổi từ khóa hoặc xóa bớt điều kiện lọc.</p>
                    <div><a href="{{ route('products.index') }}" class="btn btn-outline-primary btn-sm">Xem tất cả sản phẩm</a></div>
                </div>
            @else
                <div class="row g-3">
                    @foreach($products as $product)
                        <div class="col-6 col-md-4">
                            @include('components.product-card', ['product' => $product])
                        </div>
                    @endforeach
                </div>

                <div class="mt-4">
                    {{ $products->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
