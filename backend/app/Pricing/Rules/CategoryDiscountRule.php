<?php

namespace App\Pricing\Rules;

use App\DTOs\DiscountResult;
use App\DTOs\PricingContext;
use App\Pricing\Contracts\DiscountRuleInterface;

class CategoryDiscountRule implements DiscountRuleInterface
{
    /** @var array<string, float> */
    private array $categoryRates;

    /**
     * @param  array<string, float>|null  $categoryRates
     */
    public function __construct(?array $categoryRates = null)
    {
        $this->categoryRates = $categoryRates ?? config('pricing.category_discounts', []);
    }

    public function name(): string
    {
        return 'category_discount';
    }

    public function applies(PricingContext $context): bool
    {
        foreach ($context->items as $item) {
            $slug = $item->product->category?->slug;

            if ($slug !== null && isset($this->categoryRates[$slug]) && $this->categoryRates[$slug] > 0) {
                return true;
            }
        }

        return false;
    }

    public function calculate(PricingContext $context): DiscountResult
    {
        $breakdown = [];
        $matchedCategories = [];
        $total = 0.0;

        foreach ($context->items as $item) {
            $category = $item->product->category;
            $slug = $category?->slug;

            if ($slug === null || ! isset($this->categoryRates[$slug])) {
                continue;
            }

            $rate = (float) $this->categoryRates[$slug];
            $amount = round($item->lineSubtotal * $rate, 2);

            if ($amount > 0) {
                $breakdown[$item->product->id] = $amount;
                $total = round($total + $amount, 2);
                $matchedCategories[$slug] = sprintf('%s (%d%%)', $category->name, (int) round($rate * 100));
            }
        }

        $label = 'Category Discount: '.implode(', ', array_values($matchedCategories));

        return new DiscountResult(
            rule: $this->name(),
            label: $label,
            totalAmount: $total,
            itemBreakdown: $breakdown,
        );
    }
}
