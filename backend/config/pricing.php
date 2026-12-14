<?php

use App\Pricing\Rules\CategoryDiscountRule;
use App\Pricing\Rules\LoyaltyCustomerDiscountRule;
use App\Pricing\Rules\QuantityDiscountRule;

return [
    /*
    |--------------------------------------------------------------------------
    | Registered Discount Rules
    |--------------------------------------------------------------------------
    |
    | Each class listed here must implement App\Pricing\Contracts\DiscountRuleInterface.
    | PricingServiceProvider dynamically binds and tags these rules in the
    | Laravel service container and injects them into DiscountEngine.
    |
    */
    'rules' => [
        CategoryDiscountRule::class,
        QuantityDiscountRule::class,
        LoyaltyCustomerDiscountRule::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Category Discount Rates (slug => decimal rate)
    |--------------------------------------------------------------------------
    */
    'category_discounts' => [
        'electronics' => 0.10,   // 10% off Electronics
        'accessories' => 0.05,   // 5% off Accessories
    ],

    /*
    |--------------------------------------------------------------------------
    | Quantity Discount Tiers (ordered from highest threshold to lowest)
    |--------------------------------------------------------------------------
    */
    'quantity_tiers' => [
        ['min_quantity' => 5, 'rate' => 0.10], // 10% off 5+ units of a product
        ['min_quantity' => 3, 'rate' => 0.05], // 5% off 3-4 units of a product
    ],

    /*
    |--------------------------------------------------------------------------
    | Loyalty Customer Discount Rate
    |--------------------------------------------------------------------------
    */
    'loyalty_discount_rate' => 0.05, // 5% off for loyalty members
];
