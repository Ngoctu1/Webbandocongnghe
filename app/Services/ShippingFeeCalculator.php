<?php

namespace App\Services;

class ShippingFeeCalculator
{
    public function calculate(int $subtotal): int
    {
        if ($subtotal <= 0) {
            return 0;
        }

        $freeFrom = (int) config('shop.free_shipping_from', 500000);
        $fee = (int) config('shop.shipping_fee', 30000);

        return $subtotal >= $freeFrom ? 0 : $fee;
    }
}
