<?php

namespace App\Http\Resources;

use App\Models\SubOrder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin SubOrder */
class SubOrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sub_order_number' => $this->sub_order_number,
            'status' => $this->status,
            'notified_at' => $this->notified_at?->toIso8601String(),
            'subtotal' => $this->subtotal,
            'discount_total' => $this->discount_total,
            'total' => $this->total,
            'vendor' => [
                'id' => $this->vendor->id,
                'name' => $this->vendor->name,
                'email' => $this->vendor->email,
            ],
            'items' => $this->items->map(fn ($item) => [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'sku' => $item->product->sku,
                'product_name' => $item->product->name,
                'category' => $item->product->category->name,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
                'line_subtotal' => $item->line_subtotal,
                'discount_amount' => $item->discount_amount,
                'line_total' => $item->line_total,
                'applied_discounts' => $item->applied_discounts ?? [],
            ])->all(),
        ];
    }
}
