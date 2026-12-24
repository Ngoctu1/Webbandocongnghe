@extends('layouts.account')
@section('title', 'Đơn hàng '.$order->code)

@section('account_content')
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 pb-3 mb-3 border-bottom">
            <div>
                <div class="small text-muted">Mã đơn hàng</div>
                <h4 class="fw-bold mb-1">#{{ $order->code }}</h4>
                <div class="small text-muted">Đặt lúc {{ $order->created_at->format('d/m/Y H:i') }}</div>
            </div>
            <div class="text-md-end">
                <div class="mb-2">
                    @include('components.order-status-badge', ['status' => $order->status])
                    <span class="badge bg-{{ $order->payment_status->badgeColor() }}">{{ $order->payment_status->label() }}</span>
                </div>
                <div class="small text-muted">Phương thức: <strong>{{ $order->payment_method->label() }}</strong></div>
            </div>
        </div>

        @if($order->canPayWithMomo())
            <div class="alert border-0 rounded-4 p-3 mb-4" style="background-color: #fdf2f8; border-left: 4px solid #a50064 !important;">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                    <div>
                        <div class="fw-bold" style="color:#a50064;"><i class="bi bi-hourglass-split me-1"></i>Đơn hàng đang chờ thanh toán Ví MoMo</div>
                        <div class="small text-muted">
                            @if($order->expires_at)
                                Hạn thanh toán trước <strong>{{ $order->expires_at->format('H:i:s d/m/Y') }}</strong>
                                (<span id="momoCountdown" data-expires="{{ $order->expires_at->timestamp * 1000 }}"></span>). Quá hạn đơn sẽ tự hủy và hoàn trả kho.
                            @endif
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <form action="{{ route('orders.pay', $order) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-momo fw-semibold">
                                <i class="bi bi-qr-code-scan me-1"></i>Thanh toán qua MoMo
                            </button>
                        </form>
                        @if(str_contains((string) config('services.momo.endpoint'), 'test-payment.momo.vn') || app()->environment(['local', 'testing']))
                            <a href="{{ route('momo.sandbox', $order) }}" class="btn btn-outline-dark">
                                <i class="bi bi-terminal me-1"></i>Cổng giả lập MoMo Test
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        @endif

        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <div class="bg-light rounded-4 p-3 h-100">
                    <div class="small text-uppercase text-muted fw-semibold mb-1">Người nhận hàng</div>
                    <div class="fw-bold">{{ $order->shipping_address['receiver_name'] ?? '' }} · {{ $order->shipping_address['phone'] ?? '' }}</div>
                    <div class="small text-secondary mt-1">{{ $order->formattedShippingAddress() }}</div>
                    @if($order->note)
                        <div class="small text-muted mt-2"><em>Ghi chú: {{ $order->note }}</em></div>
                    @endif
                </div>
            </div>
            <div class="col-md-6">
                <div class="bg-light rounded-4 p-3 h-100">
                    <div class="small text-uppercase text-muted fw-semibold mb-1">Thông tin vận chuyển & Thanh toán</div>
                    @if($order->carrier)
                        <div class="small">Đơn vị giao: <strong>{{ $order->carrier }}</strong></div>
                        <div class="small">Mã vận đơn: <code>{{ $order->tracking_no ?: 'Đang cập nhật' }}</code></div>
                    @else
                        <div class="small text-muted">Đơn vị vận chuyển sẽ được cập nhật khi xuất kho.</div>
                    @endif

                    @php $paidRecord = $order->payments->firstWhere('status', \App\Enums\PaymentRecordStatus::Success); @endphp
                    @if($paidRecord && $paidRecord->transaction_id)
                        <div class="small mt-2 text-success">Mã GD MoMo: <strong>{{ $paidRecord->transaction_id }}</strong> ({{ $paidRecord->paid_at?->format('d/m/Y H:i') }})</div>
                    @endif
                </div>
            </div>
        </div>

        <div class="table-responsive mb-3">
            <table class="table align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Sản phẩm</th>
                        <th class="text-end">Đơn giá</th>
                        <th class="text-center">SL</th>
                        <th class="text-end">Thành tiền</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($order->items as $item)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $item->product_name }}</div>
                                <div class="small text-muted">{{ $item->variant_name }} · SKU: {{ $item->sku }}</div>
                            </td>
                            <td class="text-end">{{ vnd($item->unit_price) }}</td>
                            <td class="text-center">{{ $item->quantity }}</td>
                            <td class="text-end fw-semibold">{{ vnd($item->line_total) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3" class="text-end text-muted">Tạm tính:</td>
                        <td class="text-end fw-semibold">{{ vnd($order->subtotal) }}</td>
                    </tr>
                    <tr>
                        <td colspan="3" class="text-end text-muted">Phí giao hàng:</td>
                        <td class="text-end fw-semibold">{{ $order->shipping_fee === 0 ? 'Miễn phí' : vnd($order->shipping_fee) }}</td>
                    </tr>
                    <tr>
                        <td colspan="3" class="text-end fw-bold fs-5">Tổng cộng:</td>
                        <td class="text-end fw-bold fs-5 text-danger">{{ vnd($order->total) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 pt-3 border-top">
            <div>
                <h6 class="fw-bold mb-2">Lịch sử xử lý đơn</h6>
                <ul class="list-unstyled small mb-0 d-grid gap-1">
                    @foreach(array_reverse($order->status_history ?? []) as $log)
                        @php $toEnum = \App\Enums\OrderStatus::tryFrom($log['to'] ?? ''); @endphp
                        <li>
                            <span class="text-muted">{{ $log['at'] ?? '' }}:</span>
                            <strong>{{ $toEnum ? $toEnum->label() : ($log['to'] ?? '') }}</strong>
                            @if(!empty($log['note'])) — <span class="text-secondary">{{ $log['note'] }}</span> @endif
                        </li>
                    @endforeach
                </ul>
            </div>

            @can('cancel', $order)
                <form action="{{ route('orders.cancel', $order) }}" method="POST" onsubmit="return confirm('Bạn chắc chắn muốn hủy đơn hàng này?')">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger">
                        <i class="bi bi-x-circle me-1"></i>Hủy đơn hàng
                    </button>
                </form>
            @endcan
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const cd = document.getElementById('momoCountdown');
if (cd) {
    const expires = Number(cd.dataset.expires);
    const tick = () => {
        const diff = Math.max(0, Math.floor((expires - Date.now()) / 1000));
        const m = String(Math.floor(diff / 60)).padStart(2, '0');
        const s = String(diff % 60).padStart(2, '0');
        cd.textContent = diff > 0 ? `còn ${m}:${s}` : 'đã hết hạn';
    };
    tick();
    setInterval(tick, 1000);
}
</script>
@endpush
