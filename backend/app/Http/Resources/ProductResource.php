<?php

namespace App\Http\Resources;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Product */
class ProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $sortedOffers = $this->vendorProducts
            ->sortBy([
                ['price', 'asc'],
                ['vendor_id', 'asc'],
            ])
            ->values();

        $bestAvailable = $sortedOffers->first(fn ($offer) => $offer->stock > 0);

        return [
            'id' => $this->id,
            'sku' => $this->sku,
            'name' => $this->name,
            'description' => $this->description,
            'category' => [
                'id' => $this->category->id,
                'name' => $this->category->name,
                'slug' => $this->category->slug,
            ],
            'best_offer' => $bestAvailable ? [
                'vendor_id' => $bestAvailable->vendor->id,
                'vendor_name' => $bestAvailable->vendor->name,
                'price' => $bestAvailable->price,
                'stock' => $bestAvailable->stock,
            ] : null,
            'max_available_stock' => (int) ($sortedOffers->max('stock') ?? 0),
            'vendor_offers' => $sortedOffers->map(fn ($offer) => [
                'vendor_id' => $offer->vendor->id,
                'vendor_name' => $offer->vendor->name,
                'price' => $offer->price,
                'stock' => $offer->stock,
            ])->all(),
        ];
    }
}
