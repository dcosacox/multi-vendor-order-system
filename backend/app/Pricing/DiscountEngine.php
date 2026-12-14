<?php

namespace App\Pricing;

use App\DTOs\PricingContext;
use App\DTOs\PricingSummary;
use App\DTOs\ResolvedCartItem;
use App\Models\Customer;
use App\Pricing\Contracts\DiscountRuleInterface;

class DiscountEngine
{
    /** @var DiscountRuleInterface[] */
    private array $rules = [];

    /**
     * @param  iterable<DiscountRuleInterface>  $rules
     */
    public function __construct(iterable $rules = [])
    {
        foreach ($rules as $rule) {
            $this->rules[] = $rule;
        }
    }

    /**
     * @return DiscountRuleInterface[]
     */
    public function rules(): array
    {
        return $this->rules;
    }

    /**
     * Apply all dynamically registered discount rules and group items by vendor.
     *
     * @param  ResolvedCartItem[]  $resolvedItems
     */
    public function evaluate(array $resolvedItems, ?Customer $customer = null): PricingSummary
    {
        $itemsByProductId = [];
        foreach ($resolvedItems as $item) {
            $itemsByProductId[$item->product->id] = $item;
        }

        $context = new PricingContext(
            items: $resolvedItems,
            customer: $customer,
        );

        $appliedDiscounts = [];

        foreach ($this->rules as $rule) {
            if (! $rule->applies($context)) {
                continue;
            }

            $result = $rule->calculate($context);
            $effectiveRuleTotal = 0.0;

            foreach ($result->itemBreakdown as $productId => $amount) {
                if (! isset($itemsByProductId[$productId])) {
                    continue;
                }

                $applied = $itemsByProductId[$productId]->applyDiscount(
                    rule: $result->rule,
                    label: $result->label,
                    amount: $amount,
                );

                $effectiveRuleTotal = round($effectiveRuleTotal + $applied, 2);
            }

            if ($effectiveRuleTotal > 0) {
                $appliedDiscounts[] = [
                    'rule' => $result->rule,
                    'label' => $result->label,
                    'amount' => $effectiveRuleTotal,
                ];
            }
        }

        $vendorGroups = [];
        $orderSubtotal = 0.0;
        $orderDiscountTotal = 0.0;

        foreach ($resolvedItems as $item) {
            $vendorId = $item->vendor->id;

            if (! isset($vendorGroups[$vendorId])) {
                $vendorGroups[$vendorId] = [
                    'vendor' => $item->vendor,
                    'items' => [],
                    'subtotal' => 0.0,
                    'discount_total' => 0.0,
                    'total' => 0.0,
                ];
            }

            $vendorGroups[$vendorId]['items'][] = $item;
            $vendorGroups[$vendorId]['subtotal'] = round($vendorGroups[$vendorId]['subtotal'] + $item->lineSubtotal, 2);
            $vendorGroups[$vendorId]['discount_total'] = round($vendorGroups[$vendorId]['discount_total'] + $item->discountAmount, 2);
            $vendorGroups[$vendorId]['total'] = round($vendorGroups[$vendorId]['total'] + $item->lineTotal, 2);

            $orderSubtotal = round($orderSubtotal + $item->lineSubtotal, 2);
            $orderDiscountTotal = round($orderDiscountTotal + $item->discountAmount, 2);
        }

        return new PricingSummary(
            items: $resolvedItems,
            vendorGroups: array_values($vendorGroups),
            appliedDiscounts: $appliedDiscounts,
            subtotal: $orderSubtotal,
            discountTotal: $orderDiscountTotal,
            total: round($orderSubtotal - $orderDiscountTotal, 2),
            customer: $customer,
        );
    }
}
