<?php

namespace App\Pricing\Contracts;

use App\DTOs\DiscountResult;
use App\DTOs\PricingContext;

interface DiscountRuleInterface
{
    /**
     * Unique machine-readable identifier for the discount rule.
     */
    public function name(): string;

    /**
     * Determine whether this rule applies to the current pricing context.
     */
    public function applies(PricingContext $context): bool;

    /**
     * Calculate the discount breakdown for the given pricing context.
     */
    public function calculate(PricingContext $context): DiscountResult;
}
