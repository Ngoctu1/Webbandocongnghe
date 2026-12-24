<?php

namespace App\Exceptions;

use RuntimeException;

class ProductUnavailableException extends RuntimeException
{
    public function __construct(string $message = 'Sản phẩm hiện không còn kinh doanh.')
    {
        parent::__construct($message);
    }
}
