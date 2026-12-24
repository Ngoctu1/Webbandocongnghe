@extends('admin.layouts.app')
@section('title', 'Đơn hàng '.$order->code)
@section('page_title', 'Chi tiết đơn hàng #'.$order->code)

@section('content')
<div class="mb-3">
    <a href="{{ route('admin.orders.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Danh sách đơn</a>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 pb-3 mb-3 border-bottom">
                    <div>
                        <span class="small text-muted">Ngày đặt: {{ $order->created_at->format('d/m/Y H:i:s') }}</span>
                    </div>
                    <div class="d-flex gap-2">
                        <span class="badge bg-light text-dark border">{{ $order->payment_method->label() }}</span>
                        <span class="badge bg-{{ $order->payment_status->badgeColor() }}">{{ $order->payment_status->label() }}</span>
                        @include('components.order-status-badge', ['status' => $order->status])
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <div class="bg-light rounded-3 p-3 h-100">
                            <div class="small text-muted fw-semibold mb-1">Tài khoản mua</div>
                            <div class="fw-bold">{{ $order->user?->full_name }}</div>
                            <div class="small">{{ $order->user?->email }} · {{ $order->user?->phone }}</div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="bg-light rounded-3 p-3 h-100">
                            <div class="small text-muted fw-semibold mb-1">Địa chỉ giao hàng</div>
                            <div class="fw-bold">{{ $order->shipping_address['receiver_name'] ?? '' }} · {{ $order->shipping_address['phone'] ?? '' }}</div>
                            <div class="small">{{ $order->formattedShippingAddress() }}</div>
                            @if($order->note)<div class="small text-muted mt-1">Ghi chú: {{ $order->note }}</div>@endif
                        </div>
                    </div>
                </div>

                <table class="table align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>SKU</th>
                            <th>Sản phẩm</th>
                            <th class="text-end">Đơn giá</th>
                            <th class="text-center">SL</th>
                            <th class="text-end">Thành tiền</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($order->items as $item)
                            <tr>
                                <td><code>{{ $item->sku }}</code></td>
                                <td>
                                    <div class="fw-semibold">{{ $item->product_name }}</div>
                                    <div class="small text-muted">{{ $item->variant_name }}</div>
                                </td>
                                <td class="text-end">{{ vnd($item->unit_price) }}</td>
                                <td class="text-center">{{ $item->quantity }}</td>
                                <td class="text-end fw-semibold">{{ vnd($item->line_total) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="4" class="text-end text-muted">Tạm tính:</td>
                            <td class="text-end">{{ vnd($order->subtotal) }}</td>
                        </tr>
                        <tr>
                            <td colspan="4" class="text-end text-muted">Phí giao hàng:</td>
                            <td class="text-end">{{ vnd($order->shipping_fee) }}</td>
                        </tr>
                        <tr>
                            <td colspan="4" class="text-end fw-bold">Tổng thanh toán:</td>
                            <td class="text-end fw-bold text-danger fs-5">{{ vnd($order->total) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        {{-- Lịch sử thanh toán --}}
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4">
                <h6 class="fw-bold mb-3">Giao dịch thanh toán</h6>
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Phương thức</th>
                            <th>Số tiền</th>
                            <th>Trạng thái</th>
                            <th>Gateway Order / Mã GD</th>
                            <th>Thời gian</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($order->payments as $pm)
                            <tr>
                                <td>{{ $pm->method->shortLabel() }}</td>
                                <td>{{ vnd($pm->amount) }}</td>
                                <td><span class="badge bg-{{ $pm->status->badgeColor() }}">{{ $pm->status->label() }}</span></td>
                                <td class="small">
                                    @if($pm->gateway_order_id)<div>Order: <code>{{ $pm->gateway_order_id }}</code></div>@endif
                                    @if($pm->transaction_id)<div>Trans: <code>{{ $pm->transaction_id }}</code></div>@endif
                                    @if($pm->message)<div class="text-muted">{{ $pm->message }}</div>@endif
                                </td>
                                <td class="small text-muted">{{ $pm->paid_at?->format('d/m/Y H:i') ?? $pm->created_at->format('d/m/Y H:i') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-muted small text-center py-2">Chưa có bản ghi thanh toán.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        {{-- Chuyển trạng thái --}}
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-body p-4">
                <h6 class="fw-bold mb-3">Xử lý trạng thái đơn</h6>

                @if($order->payment_method === \App\Enums\PaymentMethod::Cod && $order->payment_status !== \App\Enums\PaymentStatus::Paid && $order->status === \App\Enums\OrderStatus::Shipping)
                    <form action="{{ route('admin.orders.codPaid', $order) }}" method="POST" class="mb-3">
                        @csrf
                        <button type="submit" class="btn btn-success w-100 fw-semibold">
                            <i class="bi bi-cash-stack me-1"></i>Xác nhận đã thu tiền COD
                        </button>
                    </form>
                @endif

                @if($order->status === \App\Enums\OrderStatus::Confirmed)
                    <form action="{{ route('admin.orders.shipments', $order) }}" method="POST" class="border rounded-3 p-3 bg-light mb-3">
                        @csrf
                        <div class="fw-semibold small mb-2">Xuất kho & Giao cho đơn vị vận chuyển</div>
                        <div class="mb-2">
                            <input type="text" name="carrier" value="{{ $order->carrier ?? 'Giao Hàng Nhanh (GHN)' }}" class="form-control form-control-sm" placeholder="Đơn vị vận chuyển" required>
                        </div>
                        <div class="mb-2">
                            <input type="text" name="tracking_no" value="{{ $order->tracking_no }}" class="form-control form-control-sm" placeholder="Mã vận đơn (tùy chọn)">
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm w-100">Xuất kho & Chuyển Đang giao</button>
                    </form>
                @endif

                @php $nextStatuses = array_filter($order->status->next(), fn ($status) => $status !== \App\Enums\OrderStatus::Shipping); @endphp
                @if(!empty($nextStatuses))
                    <form action="{{ route('admin.orders.status', $order) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Chuyển sang trạng thái</label>
                            <select name="status" class="form-select form-select-sm" required>
                                @foreach($nextStatuses as $ns)
                                    <option value="{{ $ns->value }}">{{ $ns->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Ghi chú nội bộ</label>
                            <input type="text" name="note" class="form-control form-control-sm" placeholder="Ghi chú xử lý...">
                        </div>
                        <button type="submit" class="btn btn-outline-primary btn-sm w-100">Cập nhật trạng thái</button>
                    </form>
                @else
                    <div class="text-muted small">Đơn hàng đã ở trạng thái cuối ({{ $order->status->label() }}).</div>
                @endif
            </div>
        </div>

        {{-- Lịch sử trạng thái --}}
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4">
                <h6 class="fw-bold mb-3">Nhật ký trạng thái</h6>
                <ul class="list-unstyled small mb-0 d-grid gap-2">
                    @foreach(array_reverse($order->status_history ?? []) as $log)
                        @php $stEnum = \App\Enums\OrderStatus::tryFrom($log['to'] ?? ''); @endphp
                        <li class="border-start border-3 border-primary ps-2">
                            <div class="fw-semibold">{{ $stEnum ? $stEnum->label() : ($log['to'] ?? '') }}</div>
                            <div class="text-muted">{{ $log['at'] ?? '' }} · bởi {{ $log['by'] ?? 'Hệ thống' }}</div>
                            @if(!empty($log['note']))<div class="text-secondary">{{ $log['note'] }}</div>@endif
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
