<?php

namespace App\Http\Resources;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Order */
class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_number' => $this->order_number,
            'status' => $this->status,
            'subtotal' => $this->subtotal,
            'discount_total' => $this->discount_total,
            'total' => $this->total,
            'applied_discounts' => $this->applied_discounts ?? [],
            'created_at' => $this->created_at?->toIso8601String(),
            'customer' => $this->customer ? new CustomerResource($this->customer) : null,
            'sub_orders' => SubOrderResource::collection($this->whenLoaded('subOrders')),
        ];
    }
}
