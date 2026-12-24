@extends('layouts.shop')
@section('title', 'Thanh toán đơn hàng')

@section('content')
<div class="container">
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb small mb-0">
            <li class="breadcrumb-item"><a href="{{ route('cart.index') }}">Giỏ hàng</a></li>
            <li class="breadcrumb-item active">Thanh toán</li>
        </ol>
    </nav>

    <h4 class="fw-bold mb-4"><i class="bi bi-credit-card-2-front me-2 text-primary"></i>Thanh toán đơn hàng</h4>

    <form action="{{ route('checkout.store') }}" method="POST" id="checkoutForm">
        @csrf
        <div class="row g-4">
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-3">1. Thông tin nhận hàng</h5>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-medium">Họ tên người nhận <span class="text-danger">*</span></label>
                                <input type="text" name="receiver_name"
                                       value="{{ old('receiver_name', $defaultAddress['receiver_name'] ?? auth()->user()->full_name) }}"
                                       class="form-control @error('receiver_name') is-invalid @enderror" required>
                                @error('receiver_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-medium">Số điện thoại <span class="text-danger">*</span></label>
                                <input type="tel" name="phone"
                                       value="{{ old('phone', $defaultAddress['phone'] ?? auth()->user()->phone) }}"
                                       class="form-control @error('phone') is-invalid @enderror" required>
                                @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-medium">Tỉnh / Thành phố <span class="text-danger">*</span></label>
                                <input type="text" name="province"
                                       value="{{ old('province', $defaultAddress['province'] ?? '') }}"
                                       class="form-control @error('province') is-invalid @enderror" placeholder="VD: TP. Hồ Chí Minh" required>
                                @error('province')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-medium">Phường / Xã <span class="text-danger">*</span></label>
                                <input type="text" name="ward"
                                       value="{{ old('ward', $defaultAddress['ward'] ?? '') }}"
                                       class="form-control @error('ward') is-invalid @enderror" placeholder="VD: Phường Bến Nghé" required>
                                @error('ward')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-medium">Số nhà, tên đường <span class="text-danger">*</span></label>
                                <input type="text" name="street"
                                       value="{{ old('street', $defaultAddress['street'] ?? '') }}"
                                       class="form-control @error('street') is-invalid @enderror" placeholder="VD: 123 Lê Lợi" required>
                                @error('street')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-medium">Ghi chú đơn hàng</label>
                                <textarea name="note" rows="2" class="form-control @error('note') is-invalid @enderror" placeholder="Ghi chú thời gian giao hàng, hướng dẫn chỉ đường...">{{ old('note') }}</textarea>
                            </div>
                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="save_address" value="1" id="saveAddrCheck" checked>
                                    <label class="form-check-label small" for="saveAddrCheck">Lưu làm địa chỉ nhận hàng mặc định cho lần mua sau</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-3">2. Phương thức thanh toán</h5>

                        <div class="d-grid gap-3">
                            <label class="border rounded-4 p-3 d-flex align-items-center gap-3" style="cursor:pointer;">
                                <input class="form-check-input mt-0" type="radio" name="payment_method" value="cod"
                                       {{ old('payment_method', 'cod') === 'cod' ? 'checked' : '' }}>
                                <div>
                                    <div class="fw-semibold"><i class="bi bi-cash-coin text-success me-1"></i>Thanh toán khi nhận hàng (COD)</div>
                                    <div class="small text-muted">Kiểm tra hàng và thanh toán tiền mặt cho nhân viên giao hàng.</div>
                                </div>
                            </label>

                            <label class="border rounded-4 p-3 d-flex align-items-center gap-3 {{ !$momoAllowed ? 'opacity-50 bg-light' : '' }}" style="cursor:{{ $momoAllowed ? 'pointer' : 'not-allowed' }}; border-color: #f3d0e4 !important;">
                                <input class="form-check-input mt-0" type="radio" name="payment_method" value="momo"
                                       {{ old('payment_method') === 'momo' ? 'checked' : '' }}
                                       {{ !$momoAllowed ? 'disabled' : '' }}>
                                <div>
                                    <div class="fw-semibold" style="color: #a50064;"><i class="bi bi-qr-code-scan me-1"></i>Ví điện tử MoMo (Môi trường Test)</div>
                                    <div class="small text-muted">
                                        @if($momoAllowed)
                                            Chuyển tới cổng thanh toán MoMo Test để quét mã QR / ví thử nghiệm. Giữ hàng trong {{ config('shop.momo_payment_ttl') }} phút.
                                        @else
                                            Đơn hàng vượt hạn mức tối đa 50.000.000₫/giao dịch của Ví MoMo. Vui lòng chọn COD.
                                        @endif
                                    </div>
                                </div>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card border-0 shadow-sm rounded-4 sticky-top" style="top: 90px;">
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-3">Đơn hàng ({{ $items->sum('quantity') }} sản phẩm)</h5>

                        <div class="mb-3" style="max-height: 320px; overflow-y: auto;">
                            @foreach($items as $item)
                                <div class="d-flex justify-content-between align-items-start gap-2 py-2 border-bottom">
                                    <div>
                                        <div class="fw-medium small">{{ $item->variant->product->name }}</div>
                                        <div class="text-muted" style="font-size: 0.8rem;">{{ $item->variant->name }} × {{ $item->quantity }}</div>
                                    </div>
                                    <div class="fw-semibold small text-nowrap">{{ vnd($item->variant->final_price * $item->quantity) }}</div>
                                </div>
                            @endforeach
                        </div>

                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Tạm tính</span>
                            <span class="fw-semibold">{{ vnd($subtotal) }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-3">
                            <span class="text-muted">Phí giao hàng</span>
                            <span class="fw-semibold {{ $shippingFee === 0 ? 'text-success' : '' }}">
                                {{ $shippingFee === 0 ? 'Miễn phí' : vnd($shippingFee) }}
                            </span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between align-items-baseline mb-4">
                            <span class="fw-bold fs-5">Tổng thanh toán</span>
                            <span class="fs-3 fw-bold text-danger">{{ vnd($total) }}</span>
                        </div>

                        <button type="submit" id="btnPlaceOrder" class="btn btn-primary btn-lg w-100 fw-semibold py-3">
                            <i class="bi bi-check2-circle me-1"></i>Đặt hàng
                        </button>
                        <div class="text-center mt-2 small text-muted">
                            Giá được tính trực tiếp từ máy chủ và tự động giữ tồn kho.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
document.getElementById('checkoutForm')?.addEventListener('submit', function() {
    const btn = document.getElementById('btnPlaceOrder');
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Đang xử lý đơn hàng...';
    }
});
</script>
@endpush
