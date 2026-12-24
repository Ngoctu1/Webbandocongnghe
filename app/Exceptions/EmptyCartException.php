<?php

namespace App\Exceptions;

use RuntimeException;

class EmptyCartException extends RuntimeException
{
    public function __construct(string $message = 'Giỏ hàng của bạn đang trống.')
    {
        parent::__construct($message);
    }
}
