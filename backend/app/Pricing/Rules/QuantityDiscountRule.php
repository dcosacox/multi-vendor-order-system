<?php

namespace App\Pricing\Rules;

use App\DTOs\DiscountResult;
use App\DTOs\PricingContext;
use App\Pricing\Contracts\DiscountRuleInterface;

class QuantityDiscountRule implements DiscountRuleInterface
{
    /** @var array<int, array{min_quantity: int, rate: float}> */
    private array $tiers;

    /**
     * @param  array<int, array{min_quantity: int, rate: float}>|null  $tiers
     */
    public function __construct(?array $tiers = null)
    {
        $tiers ??= config('pricing.quantity_tiers', []);

        usort($tiers, fn (array $a, array $b) => $b['min_quantity'] <=> $a['min_quantity']);

        $this->tiers = $tiers;
    }

    public function name(): string
    {
        return 'quantity_discount';
    }

    public function applies(PricingContext $context): bool
    {
        foreach ($this->productQuantities($context) as $totalQuantity) {
            if ($this->resolveRate($totalQuantity) > 0) {
                return true;
            }
        }

        return false;
    }

    public function calculate(PricingContext $context): DiscountResult
    {
        $productQuantities = $this->productQuantities($context);
        $breakdown = [];
        $total = 0.0;
        $maxRate = 0.0;

        foreach ($context->items as $item) {
            $combinedQty = $productQuantities[$item->product->id] ?? $item->quantity;
            $rate = $this->resolveRate($combinedQty);

            if ($rate <= 0) {
                continue;
            }

            $amount = round($item->lineSubtotal * $rate, 2);

            if ($amount > 0) {
                $breakdown[$item->lineKey()] = $amount;
                $total = round($total + $amount, 2);
                $maxRate = max($maxRate, $rate);
            }
        }

        $label = sprintf('Bulk Quantity Discount (up to %d%% off)', (int) round($maxRate * 100));

        return new DiscountResult(
            rule: $this->name(),
            label: $label,
            totalAmount: $total,
            itemBreakdown: $breakdown,
        );
    }

    /**
     * Sum total quantity per product across vendor splits so customers receive
     * the bulk tier for the total units of a product they ordered.
     *
     * @return array<int, int>
     */
    private function productQuantities(PricingContext $context): array
    {
        $totals = [];

        foreach ($context->items as $item) {
            $productId = $item->product->id;
            $totals[$productId] = ($totals[$productId] ?? 0) + $item->quantity;
        }

        return $totals;
    }

    private function resolveRate(int $quantity): float
    {
        foreach ($this->tiers as $tier) {
            if ($quantity >= $tier['min_quantity']) {
                return (float) $tier['rate'];
            }
        }

        return 0.0;
    }
}
