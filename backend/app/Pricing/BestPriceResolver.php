<?php

namespace App\Pricing;

use App\DTOs\CartItemInput;
use App\DTOs\ResolvedCartItem;
use App\Exceptions\InsufficientStockException;
use App\Models\Product;
use App\Models\VendorProduct;

class BestPriceResolver
{
    /**
     * Greedily allocate each product's requested quantity across available vendors
     * starting from the lowest price first, spilling any remaining units to the
     * next cheapest vendor(s).
     *
     * Duplicate product_ids in the cart are merged before allocation so combined
     * quantities are fulfilled and validated accurately.
     *
     * @param  CartItemInput[]  $cartItems
     * @return ResolvedCartItem[]
     */
    public function resolve(array $cartItems, bool $lockForUpdate = false): array
    {
        $mergedQuantities = [];

        foreach ($cartItems as $item) {
            $mergedQuantities[$item->productId] = ($mergedQuantities[$item->productId] ?? 0) + $item->quantity;
        }

        $products = Product::with('category')
            ->whereIn('id', array_keys($mergedQuantities))
            ->get()
            ->keyBy('id');

        $resolved = [];

        foreach ($mergedQuantities as $productId => $requestedQuantity) {
            /** @var Product $product */
            $product = $products->get($productId);

            $offerQuery = VendorProduct::with('vendor')
                ->where('product_id', $productId)
                ->where('stock', '>', 0)
                ->orderBy('price', 'asc')
                ->orderBy('vendor_id', 'asc');

            if ($lockForUpdate) {
                $offerQuery->lockForUpdate();
            }

            $offers = $offerQuery->get();
            $totalAvailable = (int) $offers->sum('stock');

            if ($totalAvailable < $requestedQuantity) {
                throw new InsufficientStockException(
                    productId: $productId,
                    productName: $product?->name ?? "Product #{$productId}",
                    requestedQuantity: $requestedQuantity,
                    availableQuantity: $totalAvailable,
                );
            }

            $remaining = $requestedQuantity;

            foreach ($offers as $offer) {
                if ($remaining <= 0) {
                    break;
                }

                $allocatedQty = min($remaining, $offer->stock);
                $unitPrice = round((float) $offer->price, 2);
                $lineSubtotal = round($unitPrice * $allocatedQty, 2);

                $resolved[] = new ResolvedCartItem(
                    product: $product,
                    vendor: $offer->vendor,
                    offer: $offer,
                    quantity: $allocatedQty,
                    unitPrice: $unitPrice,
                    lineSubtotal: $lineSubtotal,
                );

                $remaining -= $allocatedQty;
            }
        }

        return $resolved;
    }
}
