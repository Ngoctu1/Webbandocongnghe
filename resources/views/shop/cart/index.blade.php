@extends('layouts.shop')
@section('title', 'Giỏ hàng')

@section('content')
<div class="container">
    <h4 class="fw-bold mb-4"><i class="bi bi-cart3 me-2 text-primary"></i>Giỏ hàng của bạn ({{ $items->sum('quantity') }} sản phẩm)</h4>

    @if($items->isEmpty())
        <div class="card border-0 shadow-sm rounded-4 p-5 text-center">
            <i class="bi bi-cart-x display-4 text-muted mb-3"></i>
            <h5 class="fw-semibold">Giỏ hàng đang trống</h5>
            <p class="text-muted small mb-4">Hãy khám phá các thiết bị công nghệ chính hãng đang có ưu đãi tốt.</p>
            <div>
                <a href="{{ route('products.index') }}" class="btn btn-primary px-4">
                    <i class="bi bi-bag me-1"></i>Mua sắm ngay
                </a>
            </div>
        </div>
    @else
        <div class="row g-4">
            <div class="col-lg-8">
                @if($invalidItems->isNotEmpty())
                    <div class="alert alert-warning border-0 shadow-sm">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        Giỏ hàng có sản phẩm vượt tồn kho hoặc đã ngừng bán. Vui lòng xóa hoặc giảm số lượng các dòng được đánh dấu đỏ để tiếp tục thanh toán.
                    </div>
                @endif

                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-body p-0">
                        @foreach($items as $item)
                            @php
                                $reason = $item->invalidReason();
                                $variant = $item->variant;
                                $product = $variant?->product;
                                $unitPrice = $variant?->final_price ?? 0;
                            @endphp
                            <div class="p-3 p-md-4 {{ !$loop->last ? 'border-bottom' : '' }} {{ $reason ? 'bg-danger-subtle' : '' }}">
                                <div class="row align-items-center g-3">
                                    <div class="col-3 col-md-2">
                                        <img src="{{ $product ? $product->thumbnailUrl() : '' }}" alt="" class="rounded-3 w-100" style="aspect-ratio:4/3;object-fit:cover;background:#0f172a;">
                                    </div>
                                    <div class="col-9 col-md-5">
                                        @if($product && $product->status === 1)
                                            <a href="{{ route('products.show', $product) }}" class="fw-semibold text-dark text-decoration-none d-block">{{ $product->name }}</a>
                                        @else
                                            <div class="fw-semibold text-muted">{{ $product?->name ?? 'Sản phẩm không xác định' }}</div>
                                        @endif
                                        <div class="small text-secondary">{{ $variant?->name }} · SKU: {{ $variant?->sku }}</div>
                                        <div class="text-danger fw-semibold mt-1">{{ vnd($unitPrice) }}</div>
                                        @if($reason)
                                            <div class="small text-danger fw-semibold mt-1"><i class="bi bi-exclamation-circle me-1"></i>{{ $reason }}</div>
                                        @endif
                                    </div>
                                    <div class="col-7 col-md-3">
                                        <form action="{{ route('cart.update', $item) }}" method="POST" class="d-flex align-items-center gap-1">
                                            @csrf
                                            @method('PATCH')
                                            <div class="input-group input-group-sm" style="max-width: 125px;">
                                                <button class="btn btn-outline-secondary" type="submit" name="quantity" value="{{ max(1, $item->quantity - 1) }}" {{ $item->quantity <= 1 ? 'disabled' : '' }}>−</button>
                                                <input type="text" class="form-control text-center bg-white" value="{{ $item->quantity }}" readonly>
                                                <button class="btn btn-outline-secondary" type="submit" name="quantity" value="{{ min(10, $item->quantity + 1) }}" {{ $item->quantity >= 10 ? 'disabled' : '' }}>+</button>
                                            </div>
                                        </form>
                                    </div>
                                    <div class="col-5 col-md-2 text-end">
                                        <div class="fw-bold mb-1">{{ vnd($unitPrice * $item->quantity) }}</div>
                                        <form action="{{ route('cart.destroy', $item) }}" method="POST" onsubmit="return confirm('Xóa sản phẩm này khỏi giỏ hàng?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-link text-danger text-decoration-none p-0">
                                                <i class="bi bi-trash me-1"></i>Xóa
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-3">Tóm tắt giỏ hàng</h5>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Tạm tính</span>
                            <span class="fw-semibold">{{ vnd($subtotal) }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-3 small">
                            <span class="text-muted">Phí giao hàng dự kiến</span>
                            <span>
                                @if($subtotal >= config('shop.free_shipping_from'))
                                    <span class="text-success fw-semibold">Miễn phí</span>
                                @else
                                    {{ vnd(config('shop.shipping_fee')) }}
                                @endif
                            </span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between align-items-baseline mb-4">
                            <span class="fw-bold">Tổng dự kiến</span>
                            <span class="fs-4 fw-bold text-danger">
                                {{ vnd($subtotal + ($subtotal >= config('shop.free_shipping_from') ? 0 : config('shop.shipping_fee'))) }}
                            </span>
                        </div>

                        <div class="d-grid gap-2">
                            @if($invalidItems->isEmpty())
                                <a href="{{ route('checkout.index') }}" class="btn btn-primary btn-lg fw-semibold">
                                    Thanh toán <i class="bi bi-arrow-right ms-1"></i>
                                </a>
                            @else
                                <button class="btn btn-secondary btn-lg" disabled>Thanh toán</button>
                                <div class="small text-danger text-center">Vui lòng xử lý các dòng báo lỗi trước khi thanh toán.</div>
                            @endif
                            <a href="{{ route('products.index') }}" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-left me-1"></i>Tiếp tục mua hàng
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
