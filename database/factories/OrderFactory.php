<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentRecordStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\ShippingFeeCalculator;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use RuntimeException;

/** @extends Factory<Order> */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    private const YEARS = [2025, 2026];
    private const DAY = 15;

    public function definition(): array
    {
        $roll = fake()->numberBetween(1, 100);
        $status = match (true) {
            $roll <= 9 => OrderStatus::Cancelled,
            $roll <= 14 => OrderStatus::Returned,
            $roll <= 58 =>OrderStatus::Completed,
            default => fake()->randomElement([
                OrderStatus::Completed, OrderStatus::Completed, OrderStatus::Confirmed,
                OrderStatus::Pending,  OrderStatus::Shipping,
            ]),
        };
        $paymentStatus = match ($status) {
            OrderStatus::Completed => PaymentStatus::Paid,
            OrderStatus::Returned => PaymentStatus::Refunded,
            default => PaymentStatus::Unpaid,
        };
        $dates = [];
        foreach (self::YEARS as $year) {
            for ($month = 1; $month <= 12; $month++) {
                $date = now()->setDate($year, $month, self::DAY)->setTime(10, 0);
                if ($date->isPast()) {
                    $dates[] = $date;
                }
            }
        }
        if ($dates === []) {
            throw new RuntimeException('Chưa có tháng hợp lệ trong các năm đã chọn.');
        }
        $date = fake()->randomElement($dates);

        return [
            'code' => 'DEMO-'.Str::upper(Str::random(24)),
            'user_id' => fn () => User::where('role', 'customer')->where('status', 1)
                ->inRandomOrder()->value('id') ?? throw new RuntimeException('Hãy seed khách hàng trước.'),
            'status' => $status,
            'payment_method' => in_array($status, [OrderStatus::Completed, OrderStatus::Returned], true)
                ? fake()->randomElement([PaymentMethod::Cod, PaymentMethod::Momo]) : PaymentMethod::Cod,
            'payment_status' => $paymentStatus,
            'created_at' => $date,
            'updated_at' => $date,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (Order $order) {
            $order->payment_status = match ($order->status) {
                OrderStatus::Completed => PaymentStatus::Paid,
                OrderStatus::Returned => PaymentStatus::Refunded,
                default => PaymentStatus::Unpaid,
            };
            $variant = ProductVariant::where('price', '>', 0)
                ->whereHas('product', fn ($query) => $query->where('status', 1))
                ->with('product')->inRandomOrder()->first()
                ?? throw new RuntimeException('Hãy seed sản phẩm trước.');
            $order->setRelation('sampleVariant', $variant);
            $order->subtotal = (int) $variant->final_price;
            $order->shipping_fee = app(ShippingFeeCalculator::class)->calculate($order->subtotal);
            $order->total = $order->subtotal + $order->shipping_fee;

            $customer = User::findOrFail($order->user_id);
            $order->shipping_address ??= $customer->default_address ?: [
                'receiver_name' => $customer->full_name, 'phone' => $customer->phone,
                'province' => 'Hà Nội', 'ward' => 'Phường Hoàn Kiếm', 'street' => '1 Tràng Tiền',
            ];
            $path = match ($order->status) {
                OrderStatus::Pending => [OrderStatus::Pending],
                OrderStatus::Cancelled => [OrderStatus::Pending, OrderStatus::Cancelled],
                OrderStatus::Confirmed => [OrderStatus::Pending, OrderStatus::Confirmed],
                OrderStatus::Shipping => [OrderStatus::Pending, OrderStatus::Confirmed, OrderStatus::Shipping],
                default => [OrderStatus::Pending, OrderStatus::Confirmed, OrderStatus::Shipping, $order->status],
            };
            $history = [];
            $previous = null;
            foreach ($path as $step => $state) {
                $history[] = [
                    'from' => $previous, 'to' => $state->value, 'by' => 'Hệ thống',
                    'note' => 'Đơn mẫu', 'at' => $order->created_at->copy()->addMinutes($step)->format('d/m/Y H:i:s'),
                ];
                $previous = $state->value;
            }
            $order->status_history ??= $history;
            $order->cancelled_at = $order->status === OrderStatus::Cancelled ? $order->created_at : null;
        })->afterCreating(function (Order $order) {
            $variant = $order->getRelation('sampleVariant');
            $item = $order->items()->create([
                'variant_id' => $variant->id, 'product_name' => $variant->product->name,
                'variant_name' => $variant->name, 'sku' => $variant->sku,
                'unit_price' => $order->subtotal, 'quantity' => 1, 'line_total' => $order->subtotal,
            ]);
            $payment = $order->payments()->create([
                'method' => $order->payment_method, 'amount' => $order->total,
                'status' => match ($order->payment_status) {
                    PaymentStatus::Paid => PaymentRecordStatus::Success,
                    PaymentStatus::Refunded => PaymentRecordStatus::Refunded,
                    default => $order->status === OrderStatus::Cancelled
                        ? PaymentRecordStatus::Failed : PaymentRecordStatus::Pending,
                },
                'paid_at' => in_array($order->payment_status, [PaymentStatus::Paid, PaymentStatus::Refunded], true)
                    ? $order->created_at : null,
            ]);
            foreach ([$item, $payment] as $record) {
                $record->timestamps = false;
                $record->forceFill(['created_at' => $order->created_at, 'updated_at' => $order->created_at])->save();
            }
        });
    }
}
