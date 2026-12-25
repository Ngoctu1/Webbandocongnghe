<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentRecordStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\InvalidOrderTransitionException;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function __construct(
        private InventoryService $inventory,
    ) {}

    public function changeStatus(Order $order, OrderStatus $to, ?User $by = null, ?string $note = null): Order
    {
        return DB::transaction(function () use ($order, $to, $by, $note) {
            $locked = Order::with('items')->lockForUpdate()->findOrFail($order->id);
            $from = $locked->status;

            if (! $from->canTransitionTo($to)) {
                throw new InvalidOrderTransitionException("Không thể chuyển trạng thái từ «{$from->label()}» sang «{$to->label()}».");
            }

            if ($to === OrderStatus::Completed && $locked->payment_status !== PaymentStatus::Paid) {
                throw new InvalidOrderTransitionException('Đơn chưa thanh toán nên chưa thể chuyển sang Hoàn tất.');
            }

            if ($to === OrderStatus::Cancelled && $locked->payment_status === PaymentStatus::Paid) {
                if ($locked->payment_method !== PaymentMethod::Momo || ! MomoService::isSimulated()) {
                    throw new InvalidOrderTransitionException('Đơn đã thu tiền. Cần hoàn tiền trước khi hủy đơn.');
                }
                $this->refundSimulatedMomo($locked);
            }

            match ($to) {
                OrderStatus::Cancelled => $this->onCancelled($locked, $from),
                OrderStatus::Shipping  => $this->onShipping($locked),
                OrderStatus::Returned  => $this->onReturned($locked),
                default                => null,
            };

            $updates = [
                'status'         => $to,
                'status_history' => $locked->appendStatusHistory($from->value, $to->value, $by?->full_name, $note),
            ];
            if ($to === OrderStatus::Cancelled) {
                $updates['cancelled_at'] = now();
            }

            $locked->update($updates);

            return $locked;
        });
    }

    public function cancel(Order $order, ?User $by, string $reason): Order
    {
        return $this->changeStatus($order, OrderStatus::Cancelled, $by, $reason);
    }

    private function onCancelled(Order $order, OrderStatus $from): void
    {
        if (in_array($from, [OrderStatus::AwaitingPayment, OrderStatus::Pending, OrderStatus::Confirmed], true)) {
            foreach ($order->items as $item) {
                $this->inventory->release($item->variant_id, $item->quantity);
            }
        }

        $order->payments()->where('status', 'pending')->update([
            'status'  => 'failed',
            'message' => 'Đơn hàng đã hủy',
        ]);
    }

    private function onShipping(Order $order): void
    {
        foreach ($order->items as $item) {
            $this->inventory->ship($item);
        }
    }

    private function onReturned(Order $order): void
    {
        foreach ($order->items as $item) {
            $this->inventory->restockReturned($item);
        }

        if ($order->payment_status === PaymentStatus::Paid
            && $order->payment_method === PaymentMethod::Momo && MomoService::isSimulated()) {
            $this->refundSimulatedMomo($order);
        }
    }

    private function refundSimulatedMomo(Order $order): void
    {
        $order->payments()->where('method', PaymentMethod::Momo->value)
            ->where('status', PaymentRecordStatus::Success->value)
            ->update(['status' => PaymentRecordStatus::Refunded->value, 'message' => 'Hoàn tiền MoMo giả lập']);
        $order->update(['payment_status' => PaymentStatus::Refunded]);
    }
}
