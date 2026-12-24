@extends('layouts.shop')
@section('title', 'Cổng thanh toán MoMo Test (Local Sandbox)')

@section('content')
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card border-0 shadow rounded-4 overflow-hidden">
                <div class="p-4 text-white text-center" style="background: linear-gradient(135deg, #a50064 0%, #d82d8b 100%);">
                    <div class="badge bg-white text-dark mb-2">MOMO PAYMENT GATEWAY V2 · TEST SANDBOX</div>
                    <h4 class="fw-bold mb-1">Thanh toán qua Ví MoMo (Test)</h4>
                    <div class="small opacity-90">Giả lập phản hồi có chữ ký HMAC-SHA256 chuẩn cho môi trường XAMPP Localhost</div>
                </div>
                <div class="card-body p-4">
                    <div class="bg-light rounded-4 p-3 mb-4">
                        <div class="d-flex justify-content-between mb-2 small">
                            <span class="text-muted">Mã đơn hàng:</span>
                            <span class="fw-bold">{{ $order->code }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2 small">
                            <span class="text-muted">Gateway Order ID:</span>
                            <code>{{ $payment->gateway_order_id }}</code>
                        </div>
                        <div class="d-flex justify-content-between mb-2 small">
                            <span class="text-muted">Partner Code:</span>
                            <code>{{ config('services.momo.partner_code') }}</code>
                        </div>
                        <hr class="my-2">
                        <div class="d-flex justify-content-between align-items-baseline">
                            <span class="fw-semibold">Số tiền thanh toán:</span>
                            <span class="fs-4 fw-bold" style="color:#a50064;">{{ vnd($payment->amount) }}</span>
                        </div>
                    </div>

                    <div class="text-center mb-4">
                        <div class="d-inline-flex align-items-center justify-content-center border rounded-4 p-3 bg-white shadow-sm mb-2">
                            <i class="bi bi-qr-code" style="font-size: 7rem; color: #a50064;"></i>
                        </div>
                        <div class="small text-muted">
                            Chọn một kết quả thử nghiệm bên dưới để gửi callback có chữ ký HMAC-SHA256 về <code>/payment/momo/return</code>:
                        </div>
                    </div>

                    <div class="d-grid gap-2">
                        <a href="{{ $successUrl }}" class="btn btn-momo btn-lg fw-semibold">
                            <i class="bi bi-check-circle me-1"></i>Xác nhận Thanh toán Thành công (resultCode = 0)
                        </a>
                        <a href="{{ $cancelUrl }}" class="btn btn-outline-danger">
                            <i class="bi bi-x-circle me-1"></i>Hủy / Từ chối giao dịch (resultCode = 1006)
                        </a>
                        <a href="{{ route('orders.show', $order) }}" class="btn btn-link text-secondary btn-sm">
                            Quay lại chi tiết đơn hàng
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
