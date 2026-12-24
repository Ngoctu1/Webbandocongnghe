<?php

namespace App\Exceptions;

use RuntimeException;

class PaymentMethodNotAllowedException extends RuntimeException
{
    public function __construct(string $message = 'Phương thức thanh toán không khả dụng cho đơn hàng này.')
    {
        parent::__construct($message);
    }
}
