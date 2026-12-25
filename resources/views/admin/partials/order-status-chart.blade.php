@php
    $segments = [
        'completed' => ['label' => 'Hoàn tất', 'color' => '#16a34a'],
        'cancelled' => ['label' => 'Đã hủy', 'color' => '#dc2626'],
        'returned' => ['label' => 'Hoàn trả', 'color' => '#eab308'],
    ];
    $statusTotal = array_sum($orderStatusTotals);
    $stops = [];
    $cursor = 0;
    foreach ($segments as $key => $segment) {
        $percent = $statusTotal > 0 ? $orderStatusTotals[$key] / $statusTotal * 100 : 0;
        $end = $cursor + $percent;
        $stops[] = $segment['color'].' '.sprintf('%.4F', $cursor).'% '.sprintf('%.4F', $end).'%';
        $segments[$key]['percent'] = $percent;
        $cursor = $end;
    }
@endphp
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body p-4">
        <h5 class="fw-bold mb-1">Tỷ lệ kết quả đơn hàng · {{ $revenueYear }}</h5>
        <p class="small text-muted mb-3">Tính trên đơn hoàn tất, đã hủy và hoàn trả trong năm đã chọn.</p>
        <div class="d-flex flex-wrap align-items-center gap-4">
            <div role="img" aria-label="Biểu đồ tỷ lệ kết quả {{ $statusTotal }} đơn hàng"
                 style="width:180px; height:180px; flex-shrink:0; border-radius:50%; background:{{ $statusTotal ? 'conic-gradient('.implode(', ', $stops).')' : '#e2e8f0' }};"></div>
            <div class="flex-grow-1" style="min-width:200px;">
                @foreach($segments as $key => $segment)
                    <div class="d-flex align-items-center gap-2 py-2 border-bottom">
                        <span style="width:12px;height:12px;border-radius:3px;background:{{ $segment['color'] }};"></span>
                        <span class="flex-grow-1">{{ $segment['label'] }}</span>
                        <strong>{{ $orderStatusTotals[$key] }}</strong>
                        <span class="text-muted" style="min-width:64px;text-align:right;">{{ number_format($segment['percent'], 1, ',', '.') }}%</span>
                    </div>
                @endforeach
                <div class="small text-muted mt-2">Tổng cộng {{ $statusTotal }} đơn</div>
            </div>
        </div>
    </div>
</div>
