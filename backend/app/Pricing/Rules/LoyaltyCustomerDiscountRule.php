<?php

namespace App\Pricing\Rules;

use App\DTOs\DiscountResult;
use App\DTOs\PricingContext;
use App\Pricing\Contracts\DiscountRuleInterface;

class LoyaltyCustomerDiscountRule implements DiscountRuleInterface
{
    private float $rate;

    public function __construct(?float $rate = null)
    {
        $this->rate = $rate ?? (float) config('pricing.loyalty_discount_rate', 0.05);
    }

    public function name(): string
    {
        return 'loyalty_customer_discount';
    }

    public function applies(PricingContext $context): bool
    {
        return $this->rate > 0
            && $context->customer !== null
            && $context->customer->is_loyalty_member
            && count($context->items) > 0;
    }

    public function calculate(PricingContext $context): DiscountResult
    {
        $breakdown = [];
        $total = 0.0;

        foreach ($context->items as $item) {
            $amount = round($item->lineSubtotal * $this->rate, 2);

            if ($amount > 0) {
                $breakdown[$item->product->id] = $amount;
                $total = round($total + $amount, 2);
            }
        }

        $label = sprintf('Loyalty Member Discount (%d%% off)', (int) round($this->rate * 100));

        return new DiscountResult(
            rule: $this->name(),
            label: $label,
            totalAmount: $total,
            itemBreakdown: $breakdown,
        );
    }
}
