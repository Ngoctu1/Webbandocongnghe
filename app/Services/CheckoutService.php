<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\EmptyCartException;
use App\Exceptions\PaymentMethodNotAllowedException;
use App\Exceptions\ProductUnavailableException;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CheckoutService
{
    public function __construct(
        private InventoryService $inventory,
        private ShippingFeeCalculator $shipping,
    ) {}

    public function placeOrder(User $user, array $data): Order
    {
        return DB::transaction(function () use ($user, $data) {
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $items = $lockedUser->cartItems()->with('variant.product')->get();

            if ($items->isEmpty()) {
                throw new EmptyCartException();
            }

            $lines = $items->map(function (CartItem $ci) {
                $v = $ci->variant;
                if (! $v || ! $v->product || (int) $v->product->status !== 1 || $v->final_price <= 0) {
                    throw new ProductUnavailableException('Có sản phẩm trong giỏ đã ngừng bán. Vui lòng kiểm tra lại giỏ hàng.');
                }

                return [
                    'variant_id'   => $v->id,
                    'product_name' => $v->product->name,
                    'variant_name' => $v->name,
                    'sku'          => $v->sku,
                    'unit_price'   => $v->final_price,
                    'quantity'     => (int) $ci->quantity,
                    'line_total'   => $v->final_price * (int) $ci->quantity,
                ];
            });

            $subtotal = (int) $lines->sum('line_total');
            $shippingFee = $this->shipping->calculate($subtotal);
            $total = $subtotal + $shippingFee;
            $method = PaymentMethod::from($data['payment_method']);

            if ($method === PaymentMethod::Momo && ! MomoService::amountAllowed($total)) {
                throw new PaymentMethodNotAllowedException('Tổng tiền đơn hàng vượt hạn mức thanh toán qua Ví MoMo. Vui lòng chọn COD.');
            }

            foreach ($lines->sortBy('variant_id') as $line) {
                $this->inventory->reserve($line['variant_id'], $line['quantity'], $line['product_name']);
            }

            $isMomo = $method === PaymentMethod::Momo;
            $ttl = (int) config('shop.momo_payment_ttl', 15);
            $initialStatus = $isMomo ? OrderStatus::AwaitingPayment : OrderStatus::Pending;
            $addressSnapshot = Arr::only($data, ['receiver_name', 'phone', 'province', 'ward', 'street']);

            $order = Order::create([
                'code'             => 'TMP-'.Str::upper(Str::random(16)),
                'user_id'          => $lockedUser->id,
                'status'           => $initialStatus,
                'payment_method'   => $method,
                'payment_status'   => PaymentStatus::Unpaid,
                'subtotal'         => $subtotal,
                'shipping_fee'     => $shippingFee,
                'total'            => $total,
                'shipping_address' => $addressSnapshot,
                'status_history'   => [[
                    'from' => null,
                    'to'   => $initialStatus->value,
                    'by'   => $lockedUser->full_name,
                    'note' => 'Khách đặt đơn hàng',
                    'at'   => now()->format('d/m/Y H:i:s'),
                ]],
                'note'             => $data['note'] ?? null,
                'expires_at'       => $isMomo ? now()->addMinutes($ttl) : null,
            ]);

            $code = 'DH'.now()->format('ymd').str_pad((string) $order->id, 6, '0', STR_PAD_LEFT);
            $order->update(['code' => $code]);

            $order->items()->createMany($lines->all());

            if (! $isMomo) {
                $order->payments()->create([
                    'method' => PaymentMethod::Cod,
                    'amount' => $total,
                    'status' => 'pending',
                ]);
            }

            if (! empty($data['save_address']) || empty($lockedUser->default_address)) {
                $lockedUser->update(['default_address' => $addressSnapshot]);
            }

            $lockedUser->cartItems()->delete();

            return $order->fresh(['items', 'payments']);
        });
    }
}
