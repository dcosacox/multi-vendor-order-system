<?php

namespace Tests\Feature;

use App\Jobs\NotifyVendorJob;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\SubOrder;
use App\Models\Vendor;
use App\Models\VendorProduct;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class OrderProcessingTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_selects_lowest_prices_groups_by_vendor_applies_discounts_and_dispatches_jobs(): void
    {
        Queue::fake();

        $customer = Customer::factory()->loyalty()->create(['name' => 'VIP Buyer']);

        $electronics = Category::factory()->create(['name' => 'Electronics', 'slug' => 'electronics']);
        $office = Category::factory()->create(['name' => 'Home & Office', 'slug' => 'home-office']);

        $vendorA = Vendor::factory()->create(['name' => 'Vendor Alpha']);
        $vendorB = Vendor::factory()->create(['name' => 'Vendor Beta']);

        $headphones = Product::factory()->create(['category_id' => $electronics->id, 'name' => 'Headphones']);
        $mouse = Product::factory()->create(['category_id' => $electronics->id, 'name' => 'Mouse']);
        $lamp = Product::factory()->create(['category_id' => $office->id, 'name' => 'Desk Lamp']);

        // Vendor A wins Headphones ($100 vs $130) and Mouse ($40 vs $50)
        $offerAHeadphones = VendorProduct::factory()->create(['vendor_id' => $vendorA->id, 'product_id' => $headphones->id, 'price' => 100.00, 'stock' => 10]);
        VendorProduct::factory()->create(['vendor_id' => $vendorB->id, 'product_id' => $headphones->id, 'price' => 130.00, 'stock' => 10]);

        $offerAMouse = VendorProduct::factory()->create(['vendor_id' => $vendorA->id, 'product_id' => $mouse->id, 'price' => 40.00, 'stock' => 10]);
        VendorProduct::factory()->create(['vendor_id' => $vendorB->id, 'product_id' => $mouse->id, 'price' => 50.00, 'stock' => 10]);

        // Vendor B wins Desk Lamp ($20 vs $30)
        VendorProduct::factory()->create(['vendor_id' => $vendorA->id, 'product_id' => $lamp->id, 'price' => 30.00, 'stock' => 10]);
        $offerBLamp = VendorProduct::factory()->create(['vendor_id' => $vendorB->id, 'product_id' => $lamp->id, 'price' => 20.00, 'stock' => 10]);

        // Cart: 1x Headphones ($100), 1x Mouse ($40), 3x Desk Lamp ($60 -> triggers 5% quantity discount)
        // Subtotal = 200.00
        // Category (10% electronics on 140) = 14.00
        // Quantity (5% on 3x lamp = 60) = 3.00
        // Loyalty (5% on 200) = 10.00
        // Total discount = 27.00 -> Final total = 173.00
        $response = $this->postJson('/api/orders', [
            'customer_id' => $customer->id,
            'items' => [
                ['product_id' => $headphones->id, 'quantity' => 1],
                ['product_id' => $mouse->id, 'quantity' => 1],
                ['product_id' => $lamp->id, 'quantity' => 3],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.subtotal', 200)
            ->assertJsonPath('data.discount_total', 27)
            ->assertJsonPath('data.total', 173)
            ->assertJsonCount(2, 'data.sub_orders');

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('sub_orders', 2);
        $this->assertDatabaseCount('order_items', 3);

        // Verify vendor grouping & reconciled sub-order totals
        $order = Order::with('subOrders')->firstOrFail();
        $subOrderA = $order->subOrders->firstWhere('vendor_id', $vendorA->id);
        $subOrderB = $order->subOrders->firstWhere('vendor_id', $vendorB->id);

        $this->assertNotNull($subOrderA);
        $this->assertNotNull($subOrderB);

        // Vendor A: subtotal 140, category 14 + loyalty 7 = 21 discount -> 119 total
        $this->assertSame(140.00, $subOrderA->subtotal);
        $this->assertSame(21.00, $subOrderA->discount_total);
        $this->assertSame(119.00, $subOrderA->total);

        // Vendor B: subtotal 60, quantity 3 + loyalty 3 = 6 discount -> 54 total
        $this->assertSame(60.00, $subOrderB->subtotal);
        $this->assertSame(6.00, $subOrderB->discount_total);
        $this->assertSame(54.00, $subOrderB->total);

        // Stock decremented only on winning offers
        $this->assertSame(9, $offerAHeadphones->fresh()->stock);
        $this->assertSame(9, $offerAMouse->fresh()->stock);
        $this->assertSame(7, $offerBLamp->fresh()->stock);

        // Exactly one NotifyVendorJob dispatched per vendor sub-order
        Queue::assertPushed(NotifyVendorJob::class, 2);
        Queue::assertPushed(NotifyVendorJob::class, fn (NotifyVendorJob $job) => $job->subOrder->id === $subOrderA->id);
        Queue::assertPushed(NotifyVendorJob::class, fn (NotifyVendorJob $job) => $job->subOrder->id === $subOrderB->id);
    }

    public function test_notify_vendor_job_logs_notification_and_updates_sub_order_status(): void
    {
        Log::spy();

        $category = Category::factory()->create(['slug' => 'general']);
        $vendor = Vendor::factory()->create(['name' => 'LogTest Vendor', 'email' => 'vendor@logtest.example']);
        $product = Product::factory()->create(['category_id' => $category->id, 'name' => 'Widget']);
        VendorProduct::factory()->create(['vendor_id' => $vendor->id, 'product_id' => $product->id, 'price' => 25.00, 'stock' => 10]);

        $this->postJson('/api/orders', [
            'items' => [
                ['product_id' => $product->id, 'quantity' => 2],
            ],
        ])->assertCreated();

        $subOrder = SubOrder::firstOrFail();

        // Since phpunit uses QUEUE_CONNECTION=sync, the job executed synchronously
        $this->assertSame('notified', $subOrder->status);
        $this->assertNotNull($subOrder->notified_at);

        Log::shouldHaveReceived('info')
            ->once()
            ->withArgs(function (string $message, array $context) use ($vendor, $subOrder) {
                return $message === 'Vendor sub-order notification sent'
                    && $context['vendor_name'] === $vendor->name
                    && $context['sub_order_number'] === $subOrder->sub_order_number
                    && $context['total'] === 50.0;
            });
    }

    public function test_cart_preview_returns_live_pricing_without_persisting_order(): void
    {
        $category = Category::factory()->create(['slug' => 'electronics', 'name' => 'Electronics']);
        $vendor = Vendor::factory()->create(['name' => 'Preview Vendor']);
        $product = Product::factory()->create(['category_id' => $category->id]);
        VendorProduct::factory()->create(['vendor_id' => $vendor->id, 'product_id' => $product->id, 'price' => 100.00, 'stock' => 10]);

        $response = $this->postJson('/api/cart/preview', [
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('data.subtotal', 100)
            ->assertJsonPath('data.discount_total', 10)
            ->assertJsonPath('data.total', 90)
            ->assertJsonPath('data.vendor_groups.0.vendor.name', 'Preview Vendor');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_order_validation_rejects_empty_cart_and_insufficient_stock(): void
    {
        $this->postJson('/api/orders', ['items' => []])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['items']);

        $category = Category::factory()->create();
        $vendor = Vendor::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id]);
        VendorProduct::factory()->create(['vendor_id' => $vendor->id, 'product_id' => $product->id, 'price' => 50.00, 'stock' => 2]);

        $this->postJson('/api/orders', [
            'items' => [
                ['product_id' => $product->id, 'quantity' => 5],
            ],
        ])->assertUnprocessable();
    }

    public function test_single_product_exceeding_cheapest_vendor_stock_splits_across_vendors_and_creates_sub_orders(): void
    {
        Queue::fake();

        $category = Category::factory()->create(['slug' => 'home-office', 'name' => 'Home & Office']);
        $product = Product::factory()->create(['category_id' => $category->id, 'name' => 'Standing Desk']);

        $cheapVendor = Vendor::factory()->create(['name' => 'Cheap Store']);
        $nextVendor = Vendor::factory()->create(['name' => 'Backup Store']);

        $cheapOffer = VendorProduct::factory()->create(['vendor_id' => $cheapVendor->id, 'product_id' => $product->id, 'price' => 100.00, 'stock' => 3]);
        $nextOffer = VendorProduct::factory()->create(['vendor_id' => $nextVendor->id, 'product_id' => $product->id, 'price' => 120.00, 'stock' => 10]);

        // Order 5 units: 3 from Cheap Store ($300) + 2 from Backup Store ($240) = $540 subtotal
        // Combined qty = 5 -> 10% Quantity Discount on both allocations ($30 + $24 = $54) -> $486 total
        $response = $this->postJson('/api/orders', [
            'items' => [
                ['product_id' => $product->id, 'quantity' => 5],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.subtotal', 540)
            ->assertJsonPath('data.discount_total', 54)
            ->assertJsonPath('data.total', 486)
            ->assertJsonCount(2, 'data.sub_orders');

        // Stock exhausted on cheap vendor, remainder deducted from next vendor
        $this->assertSame(0, $cheapOffer->fresh()->stock);
        $this->assertSame(8, $nextOffer->fresh()->stock);

        $order = Order::with('subOrders')->firstOrFail();
        $cheapSub = $order->subOrders->firstWhere('vendor_id', $cheapVendor->id);
        $nextSub = $order->subOrders->firstWhere('vendor_id', $nextVendor->id);

        $this->assertSame(300.00, $cheapSub->subtotal);
        $this->assertSame(30.00, $cheapSub->discount_total);
        $this->assertSame(270.00, $cheapSub->total);

        $this->assertSame(240.00, $nextSub->subtotal);
        $this->assertSame(24.00, $nextSub->discount_total);
        $this->assertSame(216.00, $nextSub->total);

        Queue::assertPushed(NotifyVendorJob::class, 2);
    }
}
