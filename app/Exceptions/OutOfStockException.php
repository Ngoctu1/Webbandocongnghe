<?php

namespace App\Exceptions;

use RuntimeException;

class OutOfStockException extends RuntimeException
{
    public function __construct(
        public readonly ?int $variantId = null,
        string $message = 'Sản phẩm không đủ số lượng tồn kho.'
    ) {
        parent::__construct($message);
    }
}
