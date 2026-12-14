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
     * Resolve the lowest-priced available vendor offer for each cart item.
     *
     * Duplicate product_ids in the cart are merged before stock checks so
     * combined quantities are validated accurately against a single vendor.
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

        foreach ($mergedQuantities as $productId => $quantity) {
            /** @var Product $product */
            $product = $products->get($productId);

            $offerQuery = VendorProduct::with('vendor')
                ->where('product_id', $productId)
                ->where('stock', '>=', $quantity)
                ->orderBy('price', 'asc')
                ->orderBy('vendor_id', 'asc');

            if ($lockForUpdate) {
                $offerQuery->lockForUpdate();
            }

            /** @var VendorProduct|null $bestOffer */
            $bestOffer = $offerQuery->first();

            if ($bestOffer === null) {
                throw new InsufficientStockException(
                    productId: $productId,
                    productName: $product?->name ?? "Product #{$productId}",
                    requestedQuantity: $quantity,
                );
            }

            $unitPrice = round((float) $bestOffer->price, 2);
            $lineSubtotal = round($unitPrice * $quantity, 2);

            $resolved[] = new ResolvedCartItem(
                product: $product,
                vendor: $bestOffer->vendor,
                offer: $bestOffer,
                quantity: $quantity,
                unitPrice: $unitPrice,
                lineSubtotal: $lineSubtotal,
            );
        }

        return $resolved;
    }
}
