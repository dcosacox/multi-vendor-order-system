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

    public function test_it_skips_vendors_with_insufficient_stock(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id]);

        $outOfStockCheap = Vendor::factory()->create();
        $inStockVendor = Vendor::factory()->create();

        VendorProduct::factory()->create(['vendor_id' => $outOfStockCheap->id, 'product_id' => $product->id, 'price' => 50.00, 'stock' => 2]);
        VendorProduct::factory()->create(['vendor_id' => $inStockVendor->id, 'product_id' => $product->id, 'price' => 75.00, 'stock' => 10]);

        $resolver = app(BestPriceResolver::class);
        $resolved = $resolver->resolve([new CartItemInput($product->id, 5)]);

        $this->assertSame($inStockVendor->id, $resolved[0]->vendor->id);
        $this->assertSame(75.00, $resolved[0]->unitPrice);
    }

    public function test_it_throws_exception_when_no_vendor_can_fulfill_quantity(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id, 'name' => 'Rare Item']);
        $vendor = Vendor::factory()->create();

        VendorProduct::factory()->create(['vendor_id' => $vendor->id, 'product_id' => $product->id, 'price' => 25.00, 'stock' => 3]);

        $this->expectException(InsufficientStockException::class);

        app(BestPriceResolver::class)->resolve([new CartItemInput($product->id, 4)]);
    }
}
