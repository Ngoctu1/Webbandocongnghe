<?php

namespace App\Jobs;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentRecordStatus;
use App\Models\Order;
use App\Services\MomoService;
use App\Services\OrderService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class CancelExpiredOrders implements ShouldQueue
{
    use Queueable;

    public function handle(MomoService $momo, OrderService $orders): void
    {
        $expiredOrders = Order::with('payments')
            ->where('status', OrderStatus::AwaitingPayment)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->get();

        foreach ($expiredOrders as $order) {
            $latestMomo = $order->payments
                ->where('method', PaymentMethod::Momo)
                ->where('status', PaymentRecordStatus::Pending)
                ->first();

            if (! MomoService::isSimulated() && $latestMomo && $latestMomo->gateway_order_id) {
                try {
                    $res = $momo->query($latestMomo);
                    if (isset($res['resultCode']) && (int) $res['resultCode'] === 0) {
                        $momo->applyResult($res);
                        continue;
                    }
                } catch (Throwable) {
                    // Bỏ qua lỗi mạng khi hỏi MoMo, tiến hành hủy đơn quá hạn
                }
            }

            try {
                $orders->changeStatus($order, OrderStatus::Cancelled, null, 'Tự động hủy do quá hạn thanh toán 15 phút');
            } catch (Throwable) {
                // Đơn có thể vừa được xử lý đồng thời
            }
        }
    }
}
