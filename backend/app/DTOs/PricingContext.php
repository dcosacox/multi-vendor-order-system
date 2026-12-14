<?php

namespace App\DTOs;

use App\Models\Customer;

readonly class PricingContext
{
    /**
     * @param  ResolvedCartItem[]  $items
     */
    public function __construct(
        public array $items,
        public ?Customer $customer = null,
    ) {}
}
