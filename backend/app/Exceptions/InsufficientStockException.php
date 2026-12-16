<?php

namespace App\Exceptions;

use RuntimeException;

class InsufficientStockException extends RuntimeException
{
    public function __construct(
        public readonly int $productId,
        public readonly string $productName,
        public readonly int $requestedQuantity,
        public readonly int $availableQuantity = 0,
    ) {
        parent::__construct(
            "Requested {$requestedQuantity} unit(s) of '{$productName}', but only {$availableQuantity} unit(s) are available across all vendors."
        );
    }
}
