<?php

namespace App\Jobs;

use App\Models\SubOrder;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class NotifyVendorJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public readonly SubOrder $subOrder,
    ) {}

    public function handle(): void
    {
        $subOrder = $this->subOrder->loadMissing([
            'vendor',
            'order.customer',
            'items.product',
        ]);

        $itemsSummary = $subOrder->items->map(fn ($item) => [
            'product_id' => $item->product_id,
            'sku' => $item->product->sku,
            'name' => $item->product->name,
            'quantity' => $item->quantity,
            'unit_price' => $item->unit_price,
            'discount_amount' => $item->discount_amount,
            'line_total' => $item->line_total,
        ])->all();

        Log::info('Vendor sub-order notification sent', [
            'order_number' => $subOrder->order->order_number,
            'sub_order_number' => $subOrder->sub_order_number,
            'vendor_id' => $subOrder->vendor->id,
            'vendor_name' => $subOrder->vendor->name,
            'vendor_email' => $subOrder->vendor->email,
            'customer_name' => $subOrder->order->customer?->name ?? 'Guest',
            'item_count' => $subOrder->items->sum('quantity'),
            'subtotal' => $subOrder->subtotal,
            'discount_total' => $subOrder->discount_total,
            'total' => $subOrder->total,
            'items' => $itemsSummary,
        ]);

        $subOrder->forceFill([
            'status' => 'notified',
            'notified_at' => now(),
        ])->save();
    }
}
