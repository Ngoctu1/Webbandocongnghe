@php
    $cheapest = $product->cheapestVariant();
    $finalPrice = $cheapest ? $cheapest->final_price : 0;
    $listPrice = $cheapest ? $cheapest->price : 0;
    $discount = $cheapest ? $cheapest->discount_percent : 0;
@endphp
<div class="product-card h-100 d-flex flex-column">
    <a href="{{ route('products.show', $product) }}" class="thumb-wrap d-block text-decoration-none">
        <img src="{{ $product->thumbnailUrl() }}" alt="{{ $product->name }}" loading="lazy">
        @if($discount > 0)
            <span class="badge bg-danger position-absolute top-0 start-0 m-2 px-2 py-1">-{{ $discount }}%</span>
        @endif
    </a>
    <div class="p-3 d-flex flex-column flex-grow-1">
        <div class="small text-muted mb-1">{{ $product->brand }} · BH {{ $product->warranty_months }} tháng</div>
        <a href="{{ route('products.show', $product) }}" class="text-dark text-decoration-none fw-semibold mb-2 line-clamp-2" style="display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;min-height:2.7em;">
            {{ $product->name }}
        </a>
        <div class="mt-auto pt-2">
            <div class="d-flex align-items-baseline gap-2 flex-wrap">
                <span class="price-final">{{ vnd($finalPrice) }}</span>
                @if($discount > 0)
                    <span class="price-old">{{ vnd($listPrice) }}</span>
                @endif
            </div>
            <div class="d-flex justify-content-between align-items-center mt-2">
                <span class="small text-secondary">{{ $product->variants->count() }} phiên bản</span>
                <a href="{{ route('products.show', $product) }}" class="btn btn-sm btn-outline-primary rounded-pill px-3">Chọn mua</a>
            </div>
        </div>
    </div>
</div>
