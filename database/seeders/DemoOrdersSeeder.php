<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentRecordStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\InventoryService;
use App\Services\OrderService;
use App\Services\ShippingFeeCalculator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DemoOrdersSeeder extends Seeder
{
    public function run(): void
    {
        $connection = config('database.default');
        $localHost = in_array(config("database.connections.{$connection}.host"), ['127.0.0.1', 'localhost'], true);
        $testMemory = app()->environment('testing') && $connection === 'sqlite'
            && config('database.connections.sqlite.database') === ':memory:';

        if (! ((app()->environment('local') && $localHost) || $testMemory)) {
            throw new RuntimeException('Seeder đơn mẫu chỉ chạy trên database local.');
        }

        $customers = User::where('role', 'customer')->where('status', 1)
            ->where('email', '!=', 'khach2@techshop.test')->orderBy('id')->get();
        $variants = ProductVariant::whereHas('product', fn ($q) => $q->where('status', 1))
            ->where('price', '>', 0)->orderBy('id')->get();

        if ($customers->isEmpty() || $variants->isEmpty()) {
            throw new RuntimeException('Cần có ít nhất một khách hàng và một biến thể đang bán.');
        }

        $statuses = array_merge(array_fill(0, 10, OrderStatus::Completed), [
            OrderStatus::Pending, OrderStatus::Pending,
            OrderStatus::Pending, OrderStatus::Pending,
            OrderStatus::Confirmed, OrderStatus::Confirmed,
            OrderStatus::Shipping, OrderStatus::Shipping,
            OrderStatus::Cancelled, OrderStatus::Returned,
        ]);

        $inventory = app(InventoryService::class);
        $orders = app(OrderService::class);
        $shipping = app(ShippingFeeCalculator::class);

        DB::transaction(function () use ($statuses, $customers, $variants, $inventory, $orders, $shipping) {
            $secondCustomer = UserSeeder::ensureSecondCustomer();

            foreach ($statuses as $index => $target) {
                $code = sprintf('DEMO-ORDER-%03d', $index + 1);
                if (Order::where('code', $code)->exists()) {
                    continue;
                }

                $user = $customers[$index % $customers->count()];
                $variant = null;
                for ($offset = 0; $offset < $variants->count(); $offset++) {
                    $candidate = $variants[($index + $offset) % $variants->count()]->fresh('product');
                    if ($candidate && $candidate->available >= 1 && $candidate->final_price > 0) {
                        $variant = $candidate;
                        break;
                    }
                }
                if (! $variant) {
                    throw new RuntimeException('Không đủ tồn kho để tạo đơn mẫu.');
                }

                $inventory->reserve($variant->id, 1, $variant->product->name);
                $subtotal = $variant->final_price;
                $fee = $shipping->calculate($subtotal);
                $isMomo = $target === OrderStatus::AwaitingPayment;
                $address = $user->default_address ?? [];
                $created = now()->subDays($target === OrderStatus::Completed ? 12 - $index : 0)
                    ->subMinutes($index + 1);
                $initial = $isMomo ? OrderStatus::AwaitingPayment : OrderStatus::Pending;
                $order = Order::create([
                    'code' => $code,
                    'user_id' => $user->id,
                    'status' => $initial,
                    'payment_method' => $isMomo ? PaymentMethod::Momo : PaymentMethod::Cod,
                    'payment_status' => PaymentStatus::Unpaid,
                    'subtotal' => $subtotal,
                    'shipping_fee' => $fee,
                    'total' => $subtotal + $fee,
                    'shipping_address' => [
                        'receiver_name' => $address['receiver_name'] ?? $user->full_name,
                        'phone' => $address['phone'] ?? $user->phone,
                        'province' => $address['province'] ?? 'Hà Nội',
                        'ward' => $address['ward'] ?? 'Phường Hoàn Kiếm',
                        'street' => $address['street'] ?? '1 Tràng Tiền',
                    ],
                    'status_history' => [[
                        'from' => null, 'to' => $initial->value, 'by' => $user->full_name,
                        'note' => 'Đơn mẫu', 'at' => $created->format('d/m/Y H:i:s'),
                    ]],
                    'expires_at' => $isMomo ? now()->addDay() : null,
                ]);
                $order->created_at = $created;
                $order->save();
                $order->items()->create([
                    'variant_id' => $variant->id,
                    'product_name' => $variant->product->name,
                    'variant_name' => $variant->name,
                    'sku' => $variant->sku,
                    'unit_price' => $subtotal,
                    'quantity' => 1,
                    'line_total' => $subtotal,
                ]);
                $payment = $order->payments()->create([
                    'method' => $isMomo ? PaymentMethod::Momo : PaymentMethod::Cod,
                    'amount' => $subtotal + $fee,
                    'status' => PaymentRecordStatus::Pending,
                    'gateway_order_id' => $isMomo ? $code : null,
                ]);

                $path = match ($target) {
                    OrderStatus::Completed => [OrderStatus::Confirmed, OrderStatus::Shipping, OrderStatus::Completed],
                    OrderStatus::Confirmed => [OrderStatus::Confirmed],
                    OrderStatus::Shipping => [OrderStatus::Confirmed, OrderStatus::Shipping],
                    OrderStatus::Returned => [OrderStatus::Confirmed, OrderStatus::Shipping, OrderStatus::Returned],
                    OrderStatus::Cancelled => [OrderStatus::Cancelled],
                    default => [],
                };

                if ($target === OrderStatus::Completed) {
                    $payment->update(['status' => PaymentRecordStatus::Success, 'paid_at' => $created]);
                    $order->update(['payment_status' => PaymentStatus::Paid]);
                }
                if ($target === OrderStatus::Shipping || $target === OrderStatus::Completed || $target === OrderStatus::Returned) {
                    $order->update(['carrier' => 'Giao hàng mẫu', 'tracking_no' => $code]);
                }
                foreach ($path as $next) {
                    $order = $orders->changeStatus($order, $next, null, 'Cập nhật đơn mẫu');
                }
                $history = $order->status_history;
                foreach ($history as $step => &$entry) {
                    $entry['at'] = $created->copy()->addMinutes($step)->format('d/m/Y H:i:s');
                }
                unset($entry);
                $order->update(['status_history' => $history]);
            }

            // Hai đơn mẫu chờ thanh toán chuyển sang COD, chờ xác nhận.
            foreach (Order::whereIn('code', ['DEMO-ORDER-011', 'DEMO-ORDER-012'])
                ->where('status', OrderStatus::AwaitingPayment->value)
                ->where('payment_status', PaymentStatus::Unpaid->value)
                ->where('payment_method', PaymentMethod::Momo->value)
                ->lockForUpdate()->get() as $order) {
                if ($order->payments()->where('status', PaymentRecordStatus::Success->value)->exists()) {
                    continue;
                }
                $order->update([
                    'status' => OrderStatus::Pending,
                    'payment_method' => PaymentMethod::Cod,
                    'expires_at' => null,
                    'status_history' => [[
                        'from' => null, 'to' => OrderStatus::Pending->value,
                        'by' => $order->user->full_name, 'note' => 'Đơn COD mẫu',
                        'at' => $order->created_at->format('d/m/Y H:i:s'),
                    ]],
                ]);
                $order->payments()->where('status', PaymentRecordStatus::Pending->value)->update([
                    'method' => PaymentMethod::Cod->value,
                    'gateway_order_id' => null,
                    'request_id' => null,
                ]);
            }

            $address = $secondCustomer->default_address;
            // Khi tạo lại toàn bộ, 16 đơn đầu thuộc các khách còn lại.
            foreach (Order::whereIn('code', array_map(
                fn ($n) => sprintf('DEMO-ORDER-%03d', $n), range(1, 16)
            ))->where('user_id', $secondCustomer->id)->get() as $index => $order) {
                $owner = $customers[$index % $customers->count()];
                $order->update([
                    'user_id' => $owner->id,
                    'shipping_address' => $owner->default_address ?: [
                        'receiver_name' => $owner->full_name, 'phone' => $owner->phone,
                        'province' => 'Hà Nội', 'ward' => 'Phường Hoàn Kiếm', 'street' => '1 Tràng Tiền',
                    ],
                ]);
            }
            Order::whereIn('code', ['DEMO-ORDER-017', 'DEMO-ORDER-018', 'DEMO-ORDER-019', 'DEMO-ORDER-020'])
                ->update([
                    'user_id' => $secondCustomer->id,
                    'shipping_address' => json_encode($address, JSON_UNESCAPED_UNICODE),
                ]);
        });
    }
}
