<?php

namespace App\DTOs;

use App\Models\Product;
use App\Models\Vendor;
use App\Models\VendorProduct;

class ResolvedCartItem
{
    /**
     * @param  array<int, array{rule: string, label: string, amount: float}>  $appliedDiscounts
     */
    public function __construct(
        public readonly Product $product,
        public readonly Vendor $vendor,
        public readonly VendorProduct $offer,
        public readonly int $quantity,
        public readonly float $unitPrice,
        public readonly float $lineSubtotal,
        public float $discountAmount = 0.0,
        public float $lineTotal = 0.0,
        public array $appliedDiscounts = [],
    ) {
        $this->lineTotal = round($this->lineSubtotal - $this->discountAmount, 2);
    }

    /**
     * Unique key for this product-vendor allocation line (supports splitting one product across vendors).
     */
    public function lineKey(): string
    {
        return "{$this->product->id}:{$this->vendor->id}";
    }

    public function applyDiscount(string $rule, string $label, float $amount): float
    {
        $remaining = round(max(0.0, $this->lineSubtotal - $this->discountAmount), 2);
        $effectiveAmount = round(min($amount, $remaining), 2);

        if ($effectiveAmount <= 0.0) {
            return 0.0;
        }

        $this->discountAmount = round($this->discountAmount + $effectiveAmount, 2);
        $this->lineTotal = round($this->lineSubtotal - $this->discountAmount, 2);
        $this->appliedDiscounts[] = [
            'rule' => $rule,
            'label' => $label,
            'amount' => $effectiveAmount,
        ];

        return $effectiveAmount;
    }
}
