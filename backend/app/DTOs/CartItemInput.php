<?php

namespace App\DTOs;

readonly class CartItemInput
{
    public function __construct(
        public int $productId,
        public int $quantity,
    ) {}
}
