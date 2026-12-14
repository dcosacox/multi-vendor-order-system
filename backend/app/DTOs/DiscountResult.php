<?php

namespace App\DTOs;

readonly class DiscountResult
{
    /**
     * @param  array<int, float>  $itemBreakdown  Map of product_id => discount amount
     */
    public function __construct(
        public string $rule,
        public string $label,
        public float $totalAmount,
        public array $itemBreakdown = [],
    ) {}
}
