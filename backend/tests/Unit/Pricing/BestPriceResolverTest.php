<?php

namespace Tests\Unit\Pricing;

use App\DTOs\CartItemInput;
use App\Exceptions\InsufficientStockException;
use App\Models\Category;
use App\Models\Product;
use App\Models\Vendor;
use App\Models\VendorProduct;
use App\Pricing\BestPriceResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BestPriceResolverTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_selects_the_lowest_priced_available_vendor(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id]);

        $expensiveVendor = Vendor::factory()->create(['name' => 'Expensive Vendor']);
        $cheapVendor = Vendor::factory()->create(['name' => 'Cheap Vendor']);
        $midVendor = Vendor::factory()->create(['name' => 'Mid Vendor']);

        VendorProduct::factory()->create(['vendor_id' => $expensiveVendor->id, 'product_id' => $product->id, 'price' => 150.00, 'stock' => 10]);
        VendorProduct::factory()->create(['vendor_id' => $cheapVendor->id, 'product_id' => $product->id, 'price' => 99.50, 'stock' => 10]);
        VendorProduct::factory()->create(['vendor_id' => $midVendor->id, 'product_id' => $product->id, 'price' => 120.00, 'stock' => 10]);

        $resolver = app(BestPriceResolver::class);
        $resolved = $resolver->resolve([new CartItemInput($product->id, 2)]);

        $this->assertCount(1, $resolved);
        $this->assertSame($cheapVendor->id, $resolved[0]->vendor->id);
        $this->assertSame(99.50, $resolved[0]->unitPrice);
        $this->assertSame(199.00, $resolved[0]->lineSubtotal);
    }

    public function test_it_splits_quantity_greedily_starting_from_cheapest_vendor(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id]);

        $cheapestVendor = Vendor::factory()->create(['name' => 'Cheapest Vendor']);
        $nextCheapestVendor = Vendor::factory()->create(['name' => 'Next Cheapest Vendor']);
        $expensiveVendor = Vendor::factory()->create(['name' => 'Expensive Vendor']);

        VendorProduct::factory()->create(['vendor_id' => $cheapestVendor->id, 'product_id' => $product->id, 'price' => 50.00, 'stock' => 2]);
        VendorProduct::factory()->create(['vendor_id' => $nextCheapestVendor->id, 'product_id' => $product->id, 'price' => 75.00, 'stock' => 10]);
        VendorProduct::factory()->create(['vendor_id' => $expensiveVendor->id, 'product_id' => $product->id, 'price' => 90.00, 'stock' => 10]);

        $resolver = app(BestPriceResolver::class);
        $resolved = $resolver->resolve([new CartItemInput($product->id, 5)]);

        $this->assertCount(2, $resolved);

        // First allocation: exhausts cheapest vendor (2 @ $50)
        $this->assertSame($cheapestVendor->id, $resolved[0]->vendor->id);
        $this->assertSame(2, $resolved[0]->quantity);
        $this->assertSame(50.00, $resolved[0]->unitPrice);
        $this->assertSame(100.00, $resolved[0]->lineSubtotal);

        // Second allocation: completes remainder from next cheapest vendor (3 @ $75)
        $this->assertSame($nextCheapestVendor->id, $resolved[1]->vendor->id);
        $this->assertSame(3, $resolved[1]->quantity);
        $this->assertSame(75.00, $resolved[1]->unitPrice);
        $this->assertSame(225.00, $resolved[1]->lineSubtotal);
    }

    public function test_it_throws_exception_when_combined_vendor_stock_is_insufficient(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id, 'name' => 'Rare Item']);
        $vendorA = Vendor::factory()->create();
        $vendorB = Vendor::factory()->create();

        VendorProduct::factory()->create(['vendor_id' => $vendorA->id, 'product_id' => $product->id, 'price' => 25.00, 'stock' => 2]);
        VendorProduct::factory()->create(['vendor_id' => $vendorB->id, 'product_id' => $product->id, 'price' => 30.00, 'stock' => 1]);

        $this->expectException(InsufficientStockException::class);

        app(BestPriceResolver::class)->resolve([new CartItemInput($product->id, 4)]);
    }
}
