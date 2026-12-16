<?php

namespace App\DTOs;

readonly class DiscountResult
{
    /**
     * @param  array<string, float>  $itemBreakdown  Map of lineKey ("product_id:vendor_id") => discount amount
     */
    public function __construct(
        public string $rule,
        public string $label,
        public float $totalAmount,
        public array $itemBreakdown = [],
    ) {}
}
