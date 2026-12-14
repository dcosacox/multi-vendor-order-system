<?php

namespace App\Services;

use App\DTOs\CartItemInput;
use App\DTOs\PricingSummary;
use App\Jobs\NotifyVendorJob;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\SubOrder;
use App\Pricing\BestPriceResolver;
use App\Pricing\DiscountEngine;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderProcessingService
{
    public function __construct(
        private readonly BestPriceResolver $bestPriceResolver,
        private readonly DiscountEngine $discountEngine,
    ) {}

    /**
     * Calculate lowest-price vendors, discounts, and vendor grouping without persisting.
     *
     * @param  CartItemInput[]  $cartItems
     */
    public function preview(array $cartItems, ?Customer $customer = null): PricingSummary
    {
        $resolvedItems = $this->bestPriceResolver->resolve($cartItems, lockForUpdate: false);

        return $this->discountEngine->evaluate($resolvedItems, $customer);
    }

    /**
     * Create one main order, vendor-grouped sub-orders, decrement stock,
     * and dispatch NotifyVendorJob for each sub-order after commit.
     *
     * @param  CartItemInput[]  $cartItems
     */
    public function placeOrder(array $cartItems, ?Customer $customer = null): Order
    {
        return DB::transaction(function () use ($cartItems, $customer): Order {
            $resolvedItems = $this->bestPriceResolver->resolve($cartItems, lockForUpdate: true);
            $summary = $this->discountEngine->evaluate($resolvedItems, $customer);

            $orderNumber = 'ORD-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));

            $order = Order::create([
                'order_number' => $orderNumber,
                'customer_id' => $customer?->id,
                'subtotal' => $summary->subtotal,
                'discount_total' => $summary->discountTotal,
                'total' => $summary->total,
                'applied_discounts' => $summary->appliedDiscounts,
                'status' => 'confirmed',
            ]);

            $createdSubOrders = [];

            foreach ($summary->vendorGroups as $index => $group) {
                $vendor = $group['vendor'];
                $subOrderNumber = sprintf('%s-V%02d', $orderNumber, $index + 1);

                $subOrder = SubOrder::create([
                    'order_id' => $order->id,
                    'vendor_id' => $vendor->id,
                    'sub_order_number' => $subOrderNumber,
                    'subtotal' => $group['subtotal'],
                    'discount_total' => $group['discount_total'],
                    'total' => $group['total'],
                    'status' => 'pending_notification',
                ]);

                foreach ($group['items'] as $item) {
                    OrderItem::create([
                        'order_id' => $order->id,
                        'sub_order_id' => $subOrder->id,
                        'product_id' => $item->product->id,
                        'vendor_id' => $vendor->id,
                        'quantity' => $item->quantity,
                        'unit_price' => $item->unitPrice,
                        'line_subtotal' => $item->lineSubtotal,
                        'discount_amount' => $item->discountAmount,
                        'line_total' => $item->lineTotal,
                        'applied_discounts' => $item->appliedDiscounts,
                    ]);

                    $item->offer->decrement('stock', $item->quantity);
                }

                $createdSubOrders[] = $subOrder;
            }

            DB::afterCommit(function () use ($createdSubOrders): void {
                foreach ($createdSubOrders as $subOrder) {
                    NotifyVendorJob::dispatch($subOrder);
                }
            });

            return $order->load([
                'customer',
                'subOrders.vendor',
                'subOrders.items.product.category',
            ]);
        });
    }
}
