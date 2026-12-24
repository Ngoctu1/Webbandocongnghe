<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

class MomoException extends RuntimeException
{
    public function __construct(string $message = 'Không kết nối được cổng thanh toán MoMo.', int $code = 0, ?Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }
}
