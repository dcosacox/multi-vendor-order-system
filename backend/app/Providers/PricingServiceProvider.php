<?php

namespace App\Providers;

use App\Pricing\DiscountEngine;
use Illuminate\Support\ServiceProvider;

class PricingServiceProvider extends ServiceProvider
{
    public const DISCOUNT_RULES_TAG = 'pricing.discount_rules';

    public function register(): void
    {
        $ruleClasses = config('pricing.rules', []);

        if (! empty($ruleClasses)) {
            $this->app->tag($ruleClasses, self::DISCOUNT_RULES_TAG);
        }

        $this->app->bind(DiscountEngine::class, function ($app) {
            return new DiscountEngine($app->tagged(self::DISCOUNT_RULES_TAG));
        });
    }
}
