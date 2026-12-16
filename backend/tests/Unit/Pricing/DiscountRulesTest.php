<?php

namespace Tests\Unit\Pricing;

use App\DTOs\DiscountResult;
use App\DTOs\PricingContext;
use App\DTOs\ResolvedCartItem;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Vendor;
use App\Models\VendorProduct;
use App\Pricing\Contracts\DiscountRuleInterface;
use App\Pricing\DiscountEngine;
use App\Pricing\Rules\CategoryDiscountRule;
use App\Pricing\Rules\LoyaltyCustomerDiscountRule;
use App\Pricing\Rules\QuantityDiscountRule;
use App\Providers\PricingServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DiscountRulesTest extends TestCase
{
    use RefreshDatabase;

    private function makeResolvedItem(string $categorySlug, float $price, int $quantity): ResolvedCartItem
    {
        $category = Category::factory()->create(['slug' => $categorySlug, 'name' => ucfirst($categorySlug)]);
        $product = Product::factory()->create(['category_id' => $category->id]);
        $product->setRelation('category', $category);
        $vendor = Vendor::factory()->create();
        $offer = VendorProduct::factory()->create([
            'vendor_id' => $vendor->id,
            'product_id' => $product->id,
            'price' => $price,
            'stock' => 50,
        ]);

        return new ResolvedCartItem(
            product: $product,
            vendor: $vendor,
            offer: $offer,
            quantity: $quantity,
            unitPrice: $price,
            lineSubtotal: round($price * $quantity, 2),
        );
    }

    public function test_category_discount_rule_applies_to_matching_category(): void
    {
        $electronicsItem = $this->makeResolvedItem('electronics', 100.00, 2);
        $officeItem = $this->makeResolvedItem('home-office', 50.00, 1);

        $rule = new CategoryDiscountRule(['electronics' => 0.10]);
        $context = new PricingContext([$electronicsItem, $officeItem]);

        $this->assertTrue($rule->applies($context));

        $result = $rule->calculate($context);
        $this->assertSame(20.00, $result->totalAmount);
        $this->assertSame([$electronicsItem->lineKey() => 20.00], $result->itemBreakdown);
    }

    public function test_quantity_discount_rule_applies_tiered_thresholds(): void
    {
        $rule = new QuantityDiscountRule([
            ['min_quantity' => 5, 'rate' => 0.10],
            ['min_quantity' => 3, 'rate' => 0.05],
        ]);

        $smallItem = $this->makeResolvedItem('general', 20.00, 2);
        $this->assertFalse($rule->applies(new PricingContext([$smallItem])));

        $midItem = $this->makeResolvedItem('general-mid', 20.00, 3);
        $midResult = $rule->calculate(new PricingContext([$midItem]));
        $this->assertSame(3.00, $midResult->totalAmount); // 60 * 5%

        $bulkItem = $this->makeResolvedItem('general-bulk', 20.00, 5);
        $bulkResult = $rule->calculate(new PricingContext([$bulkItem]));
        $this->assertSame(10.00, $bulkResult->totalAmount); // 100 * 10%
    }

    public function test_quantity_discount_rule_uses_combined_quantity_when_product_is_split_across_vendors(): void
    {
        $category = Category::factory()->create(['slug' => 'general-split', 'name' => 'General']);
        $product = Product::factory()->create(['category_id' => $category->id]);
        $product->setRelation('category', $category);

        $vendorA = Vendor::factory()->create();
        $vendorB = Vendor::factory()->create();
        $offerA = VendorProduct::factory()->create(['vendor_id' => $vendorA->id, 'product_id' => $product->id, 'price' => 10.00, 'stock' => 3]);
        $offerB = VendorProduct::factory()->create(['vendor_id' => $vendorB->id, 'product_id' => $product->id, 'price' => 20.00, 'stock' => 5]);

        // 3 from Vendor A ($30) + 2 from Vendor B ($40) = 5 total units -> qualifies for 10% tier on both lines
        $lineA = new ResolvedCartItem($product, $vendorA, $offerA, 3, 10.00, 30.00);
        $lineB = new ResolvedCartItem($product, $vendorB, $offerB, 2, 20.00, 40.00);

        $rule = new QuantityDiscountRule([
            ['min_quantity' => 5, 'rate' => 0.10],
            ['min_quantity' => 3, 'rate' => 0.05],
        ]);

        $result = $rule->calculate(new PricingContext([$lineA, $lineB]));

        $this->assertSame(7.00, $result->totalAmount); // 3.00 + 4.00
        $this->assertSame([
            $lineA->lineKey() => 3.00,
            $lineB->lineKey() => 4.00,
        ], $result->itemBreakdown);
    }

    public function test_loyalty_customer_discount_rule_applies_only_to_loyalty_members(): void
    {
        $item = $this->makeResolvedItem('office', 100.00, 1);
        $standardCustomer = Customer::factory()->create(['is_loyalty_member' => false]);
        $loyaltyCustomer = Customer::factory()->loyalty()->create();

        $rule = new LoyaltyCustomerDiscountRule(0.05);

        $this->assertFalse($rule->applies(new PricingContext([$item], $standardCustomer)));
        $this->assertTrue($rule->applies(new PricingContext([$item], $loyaltyCustomer)));

        $result = $rule->calculate(new PricingContext([$item], $loyaltyCustomer));
        $this->assertSame(5.00, $result->totalAmount);
    }

    public function test_discount_engine_resolves_rules_dynamically_from_service_container(): void
    {
        $customRuleClass = new class implements DiscountRuleInterface
        {
            public function name(): string
            {
                return 'flat_promo_discount';
            }

            public function applies(PricingContext $context): bool
            {
                return count($context->items) > 0;
            }

            public function calculate(PricingContext $context): DiscountResult
            {
                $first = $context->items[0];

                return new DiscountResult(
                    rule: $this->name(),
                    label: 'Custom $10 Promo',
                    totalAmount: 10.00,
                    itemBreakdown: [$first->lineKey() => 10.00],
                );
            }
        };

        $this->app->instance('custom_promo_rule', $customRuleClass);
        $this->app->tag(['custom_promo_rule'], PricingServiceProvider::DISCOUNT_RULES_TAG);

        $engine = app(DiscountEngine::class);
        $item = $this->makeResolvedItem('books', 100.00, 1);

        $summary = $engine->evaluate([$item], null);

        $this->assertSame(10.00, $summary->discountTotal);
        $this->assertSame(90.00, $summary->total);
        $this->assertSame('flat_promo_discount', $summary->appliedDiscounts[0]['rule']);
    }
}
