<?php

namespace App\Http\Resources;

use App\DTOs\PricingSummary;
use App\DTOs\ResolvedCartItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property PricingSummary $resource */
class PricingSummaryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var PricingSummary $summary */
        $summary = $this->resource;

        return [
            'customer' => $summary->customer ? new CustomerResource($summary->customer) : null,
            'subtotal' => $summary->subtotal,
            'discount_total' => $summary->discountTotal,
            'total' => $summary->total,
            'applied_discounts' => $summary->appliedDiscounts,
            'items' => array_map(fn (ResolvedCartItem $item) => $this->formatItem($item), $summary->items),
            'vendor_groups' => array_map(fn (array $group) => [
                'vendor' => [
                    'id' => $group['vendor']->id,
                    'name' => $group['vendor']->name,
                    'email' => $group['vendor']->email,
                ],
                'subtotal' => $group['subtotal'],
                'discount_total' => $group['discount_total'],
                'total' => $group['total'],
                'items' => array_map(fn (ResolvedCartItem $item) => $this->formatItem($item), $group['items']),
            ], $summary->vendorGroups),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatItem(ResolvedCartItem $item): array
    {
        return [
            'product_id' => $item->product->id,
            'sku' => $item->product->sku,
            'product_name' => $item->product->name,
            'category' => [
                'name' => $item->product->category->name,
                'slug' => $item->product->category->slug,
            ],
            'vendor' => [
                'id' => $item->vendor->id,
                'name' => $item->vendor->name,
            ],
            'quantity' => $item->quantity,
            'unit_price' => $item->unitPrice,
            'line_subtotal' => $item->lineSubtotal,
            'discount_amount' => $item->discountAmount,
            'line_total' => $item->lineTotal,
            'applied_discounts' => $item->appliedDiscounts,
        ];
    }
}
