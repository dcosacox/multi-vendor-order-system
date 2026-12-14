<?php

namespace App\DTOs;

use App\Models\Customer;
use App\Models\Vendor;

readonly class PricingSummary
{
    /**
     * @param  ResolvedCartItem[]  $items
     * @param  array<int, array{
     *     vendor: Vendor,
     *     items: ResolvedCartItem[],
     *     subtotal: float,
     *     discount_total: float,
     *     total: float
     * }>  $vendorGroups
     * @param  array<int, array{rule: string, label: string, amount: float}>  $appliedDiscounts
     */
    public function __construct(
        public array $items,
        public array $vendorGroups,
        public array $appliedDiscounts,
        public float $subtotal,
        public float $discountTotal,
        public float $total,
        public ?Customer $customer = null,
    ) {}
}
