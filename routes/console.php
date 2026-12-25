<?php

use App\Jobs\CancelExpiredOrders;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentRecordStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Services\MomoService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\DB;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('orders:reconcile-simulated-refunds', function () {
    $connection = config('database.default');
    $localHost = in_array(config("database.connections.{$connection}.host"), ['127.0.0.1', 'localhost'], true);
    if (! app()->environment('local') || ! $localHost || ! MomoService::isSimulated()) {
        $this->error('Chỉ chạy trên môi trường local với MoMo giả lập.');
        return 1;
    }

    $count = DB::transaction(function () {
        $orders = Order::where('payment_method', PaymentMethod::Momo->value)
            ->where('payment_status', PaymentStatus::Paid->value)
            ->whereIn('status', [OrderStatus::Cancelled->value, OrderStatus::Returned->value])
            ->lockForUpdate()->get();
        $count = 0;
        foreach ($orders as $order) {
            $updated = $order->payments()->where('method', PaymentMethod::Momo->value)
                ->where('status', PaymentRecordStatus::Success->value)
                ->update(['status' => PaymentRecordStatus::Refunded->value, 'message' => 'Hoàn tiền MoMo giả lập']);
            if ($updated > 0) {
                $order->update(['payment_status' => PaymentStatus::Refunded]);
                $count++;
            }
        }
        return $count;
    });

    $this->info("Đã cập nhật {$count} đơn MoMo giả lập.");
    return 0;
})->purpose('Đối soát đơn MoMo giả lập đã hủy hoặc hoàn trả');

Schedule::job(new CancelExpiredOrders)->everyMinute()->withoutOverlapping();
