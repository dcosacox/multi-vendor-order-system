<?php

namespace App\Exceptions;

use RuntimeException;

class InsufficientStockException extends RuntimeException
{
    public function __construct(
        public readonly int $productId,
        public readonly string $productName,
        public readonly int $requestedQuantity,
    ) {
        parent::__construct(
            "No vendor currently has {$requestedQuantity} unit(s) of '{$productName}' in stock."
        );
    }
}
