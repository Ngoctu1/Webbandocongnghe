@extends('layouts.shop')
@section('title', $product->name)

@section('content')
@php
    $variantsJson = $product->variants->map(fn($v) => [
        'id'          => $v->id,
        'name'        => $v->name,
        'sku'         => $v->sku,
        'price'       => $v->price,
        'final_price' => $v->final_price,
        'discount'    => $v->discount_percent,
        'available'   => $v->available,
    ])->values();
    $firstVariant = $product->variants->sortByDesc(fn($v) => $v->available > 0)->first() ?? $product->variants->first();
@endphp

<div class="container">
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb small mb-0">
            <li class="breadcrumb-item"><a href="{{ route('home') }}">Trang chủ</a></li>
            @if($product->category)
                <li class="breadcrumb-item"><a href="{{ route('categories.show', $product->category) }}">{{ $product->category->name }}</a></li>
            @endif
            <li class="breadcrumb-item active">{{ $product->name }}</li>
        </ol>
    </nav>

    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-4">
            <div class="row g-4">
                {{-- Ảnh sản phẩm --}}
                <div class="col-lg-5">
                    <div class="rounded-4 overflow-hidden bg-dark mb-2" style="aspect-ratio: 4/3;">
                        <img id="mainProductImg" src="{{ $product->thumbnailUrl() }}" alt="{{ $product->name }}" class="w-100 h-100" style="object-fit: cover;">
                    </div>
                </div>

                {{-- Thông tin & Chọn biến thể --}}
                <div class="col-lg-7">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="badge bg-primary-subtle text-primary">{{ $product->brand }}</span>
                        <span class="badge bg-light text-dark border"><i class="bi bi-shield-check me-1"></i>Bảo hành {{ $product->warranty_months }} tháng</span>
                        <span class="small text-muted">SKU: <strong id="skuDisplay">{{ $firstVariant?->sku ?? 'N/A' }}</strong></span>
                    </div>

                    <h3 class="fw-bold mb-3">{{ $product->name }}</h3>

                    <div class="bg-light rounded-4 p-3 mb-4 d-flex align-items-baseline gap-3 flex-wrap">
                        <span id="finalPriceDisplay" class="fs-3 fw-bold text-danger">{{ vnd($firstVariant?->final_price ?? 0) }}</span>
                        <span id="oldPriceDisplay" class="text-muted text-decoration-line-through {{ ($firstVariant && $firstVariant->discount_percent > 0) ? '' : 'd-none' }}">
                            {{ vnd($firstVariant?->price ?? 0) }}
                        </span>
                        <span id="discountBadge" class="badge bg-danger {{ ($firstVariant && $firstVariant->discount_percent > 0) ? '' : 'd-none' }}">
                            -{{ $firstVariant?->discount_percent ?? 0 }}%
                        </span>
                    </div>

                    @if($product->variants->isEmpty())
                        <div class="alert alert-warning">Sản phẩm đang cập nhật phiên bản và giá bán.</div>
                    @else
                        <form action="{{ route('cart.store') }}" method="POST" id="addToCartForm">
                            @csrf
                            <input type="hidden" name="variant_id" id="variantIdInput" value="{{ $firstVariant->id }}">

                            <div class="mb-3">
                                <label class="form-label fw-semibold small text-uppercase text-muted">Chọn phiên bản (Màu sắc / Cấu hình)</label>
                                <div class="d-flex flex-wrap gap-2">
                                    @foreach($product->variants as $v)
                                        <div class="variant-pill {{ $v->id === $firstVariant->id ? 'active' : '' }} {{ $v->available <= 0 ? 'out-of-stock' : '' }}"
                                             data-variant-id="{{ $v->id }}"
                                             onclick="selectVariant({{ $v->id }})">
                                            <div class="small">{{ $v->name }}</div>
                                            <div class="small text-danger fw-semibold">{{ vnd($v->final_price) }}</div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <div class="row align-items-center g-3 mb-4">
                                <div class="col-auto">
                                    <label class="form-label fw-semibold mb-0">Số lượng:</label>
                                </div>
                                <div class="col-auto">
                                    <div class="input-group" style="width: 135px;">
                                        <button type="button" class="btn btn-outline-secondary" onclick="stepQty(-1)">−</button>
                                        <input type="number" name="quantity" id="qtyInput" value="1" min="1" max="{{ max(1, min(10, $firstVariant->available)) }}" class="form-control text-center">
                                        <button type="button" class="btn btn-outline-secondary" onclick="stepQty(1)">+</button>
                                    </div>
                                </div>
                                <div class="col-auto">
                                    <span id="stockStatusBadge" class="small fw-semibold"></span>
                                </div>
                            </div>

                            @if(auth()->check() && auth()->user()->isStaff())
                                <div class="alert alert-info small mb-0">
                                    Bạn đang đăng nhập bằng tài khoản nội bộ ({{ auth()->user()->roleLabel() }}). Vui lòng dùng tài khoản Khách hàng để đặt mua.
                                </div>
                            @else
                                <div class="d-flex flex-wrap gap-2">
                                    <button type="submit" id="btnAddCart" class="btn btn-outline-primary btn-lg px-4">
                                        <i class="bi bi-cart-plus me-1"></i>Thêm vào giỏ
                                    </button>
                                    <button type="submit" name="buy_now" value="1" id="btnBuyNow" class="btn btn-primary btn-lg px-4">
                                        <i class="bi bi-lightning-fill me-1"></i>Mua ngay
                                    </button>
                                </div>
                            @endif
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Mô tả & Thông số kỹ thuật --}}
    <div class="row g-4 mb-5">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">Mô tả sản phẩm</h5>
                    <div class="text-secondary" style="line-height: 1.75; white-space: pre-line;">{{ $product->description ?: 'Đang cập nhật mô tả chi tiết.' }}</div>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">Thông số kỹ thuật</h5>
                    @if(!empty($product->specs))
                        <table class="table table-sm table-striped mb-0">
                            <tbody>
                                @foreach($product->specs as $key => $val)
                                    <tr>
                                        <th class="text-muted fw-medium py-2" style="width: 38%;">{{ $key }}</th>
                                        <td class="py-2">{{ $val }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <p class="text-muted small mb-0">Đang cập nhật thông số kỹ thuật.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Sản phẩm liên quan --}}
    @if($related->isNotEmpty())
        <section>
            <h4 class="fw-bold mb-3">Sản phẩm cùng danh mục</h4>
            <div class="row g-3">
                @foreach($related as $rel)
                    <div class="col-6 col-md-3">
                        @include('components.product-card', ['product' => $rel])
                    </div>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection

@push('scripts')
<script>
const VARIANTS = @json($variantsJson);

function formatVnd(n) {
    return new Intl.NumberFormat('vi-VN').format(n) + '₫';
}

function selectVariant(id) {
    const v = VARIANTS.find(x => x.id === id);
    if (!v) return;

    document.getElementById('variantIdInput').value = v.id;
    document.getElementById('skuDisplay').textContent = v.sku;
    document.getElementById('finalPriceDisplay').textContent = formatVnd(v.final_price);

    const oldEl = document.getElementById('oldPriceDisplay');
    const discEl = document.getElementById('discountBadge');
    if (v.discount > 0) {
        oldEl.textContent = formatVnd(v.price);
        oldEl.classList.remove('d-none');
        discEl.textContent = '-' + v.discount + '%';
        discEl.classList.remove('d-none');
    } else {
        oldEl.classList.add('d-none');
        discEl.classList.add('d-none');
    }

    document.querySelectorAll('.variant-pill').forEach(el => {
        el.classList.toggle('active', Number(el.dataset.variantId) === v.id);
    });

    const badge = document.getElementById('stockStatusBadge');
    const qtyInput = document.getElementById('qtyInput');
    const btnAdd = document.getElementById('btnAddCart');
    const btnBuy = document.getElementById('btnBuyNow');

    if (v.available <= 0) {
        badge.innerHTML = '<span class="text-danger"><i class="bi bi-x-circle me-1"></i>Tạm hết hàng</span>';
        if (btnAdd) btnAdd.disabled = true;
        if (btnBuy) btnBuy.disabled = true;
        qtyInput.max = 1;
    } else {
        badge.innerHTML = v.available <= 5
            ? `<span class="text-warning"><i class="bi bi-exclamation-circle me-1"></i>Chỉ còn ${v.available} sản phẩm</span>`
            : `<span class="text-success"><i class="bi bi-check-circle me-1"></i>Còn hàng (${v.available})</span>`;
        if (btnAdd) btnAdd.disabled = false;
        if (btnBuy) btnBuy.disabled = false;
        const maxQty = Math.min(10, v.available);
        qtyInput.max = maxQty;
        if (Number(qtyInput.value) > maxQty) qtyInput.value = maxQty;
    }
}

function stepQty(delta) {
    const input = document.getElementById('qtyInput');
    const max = Number(input.max || 10);
    let next = Number(input.value || 1) + delta;
    if (next < 1) next = 1;
    if (next > max) next = max;
    input.value = next;
}

if (VARIANTS.length > 0) {
    selectVariant(Number(document.getElementById('variantIdInput')?.value || VARIANTS[0].id));
}
</script>
@endpush
