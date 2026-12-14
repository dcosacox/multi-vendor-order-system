import { useState } from 'react';
import { ChevronDown, ChevronUp, Plus, ShoppingCart, Store, Tag } from 'lucide-react';
import type { Product } from '../types';
import { formatMoney } from '../api/client';

interface ProductCatalogProps {
  products: Product[];
  cartQuantities: Record<number, number>;
  onAddToCart: (productId: number) => void;
}

const CATEGORY_DISCOUNT_HINTS: Record<string, string> = {
  electronics: '10% Category Discount',
  accessories: '5% Category Discount',
};

export function ProductCatalog({ products, cartQuantities, onAddToCart }: ProductCatalogProps) {
  const [expandedProductId, setExpandedProductId] = useState<number | null>(null);
  const [selectedCategory, setSelectedCategory] = useState<string>('all');

  const categories = Array.from(
    new Map(products.map((p) => [p.category.slug, p.category])).values()
  );

  const filteredProducts =
    selectedCategory === 'all'
      ? products
      : products.filter((p) => p.category.slug === selectedCategory);

  return (
    <div className="space-y-4">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h2 className="text-lg font-semibold text-slate-900">Available Products</h2>
          <p className="text-sm text-slate-500">
            Automatically matched with the lowest-priced vendor in stock.
          </p>
        </div>

        <div className="flex flex-wrap gap-2">
          <button
            type="button"
            onClick={() => setSelectedCategory('all')}
            className={`rounded-full px-3 py-1 text-xs font-medium transition ${
              selectedCategory === 'all'
                ? 'bg-slate-900 text-white'
                : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-100'
            }`}
          >
            All ({products.length})
          </button>
          {categories.map((cat) => (
            <button
              key={cat.slug}
              type="button"
              onClick={() => setSelectedCategory(cat.slug)}
              className={`rounded-full px-3 py-1 text-xs font-medium transition ${
                selectedCategory === cat.slug
                  ? 'bg-slate-900 text-white'
                  : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-100'
              }`}
            >
              {cat.name}
            </button>
          ))}
        </div>
      </div>

      <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
        {filteredProducts.map((product) => {
          const inCart = cartQuantities[product.id] ?? 0;
          const isExpanded = expandedProductId === product.id;
          const promoHint = CATEGORY_DISCOUNT_HINTS[product.category.slug];
          const bestOffer = product.best_offer;

          return (
            <div
              key={product.id}
              className="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-4 shadow-xs transition hover:border-slate-300"
            >
              <div>
                <div className="flex items-start justify-between gap-2">
                  <span className="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">
                    {product.category.name}
                  </span>
                  {promoHint && (
                    <span className="inline-flex items-center gap-1 rounded-md bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700">
                      <Tag className="h-3 w-3" />
                      {promoHint}
                    </span>
                  )}
                </div>

                <h3 className="mt-2 font-semibold text-slate-900">{product.name}</h3>
                <p className="mt-1 text-xs text-slate-500">{product.description}</p>
                <p className="mt-1 font-mono text-[11px] text-slate-400">SKU: {product.sku}</p>
              </div>

              <div className="mt-4 border-t border-slate-100 pt-3">
                {bestOffer ? (
                  <div className="flex items-end justify-between gap-2">
                    <div>
                      <div className="text-xs text-slate-500">Best Vendor Price</div>
                      <div className="text-xl font-bold text-slate-900">
                        {formatMoney(bestOffer.price)}
                      </div>
                      <div className="mt-0.5 flex items-center gap-1 text-xs text-indigo-700">
                        <Store className="h-3.5 w-3.5" />
                        <span>{bestOffer.vendor_name}</span>
                        <span className="text-slate-400">· {bestOffer.stock} in stock</span>
                      </div>
                    </div>

                    <button
                      type="button"
                      onClick={() => onAddToCart(product.id)}
                      disabled={inCart >= product.max_available_stock}
                      className="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-3 py-2 text-sm font-medium text-white shadow-xs transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:bg-slate-300"
                    >
                      {inCart > 0 ? (
                        <>
                          <ShoppingCart className="h-4 w-4" />
                          <span>In Cart ({inCart}) +1</span>
                        </>
                      ) : (
                        <>
                          <Plus className="h-4 w-4" />
                          <span>Add to Cart</span>
                        </>
                      )}
                    </button>
                  </div>
                ) : (
                  <div className="text-sm font-medium text-rose-600">Out of stock across all vendors</div>
                )}

                {product.vendor_offers.length > 1 && (
                  <div className="mt-3">
                    <button
                      type="button"
                      onClick={() => setExpandedProductId(isExpanded ? null : product.id)}
                      className="inline-flex items-center gap-1 text-xs font-medium text-slate-500 hover:text-slate-800"
                    >
                      {isExpanded ? (
                        <>
                          <ChevronUp className="h-3.5 w-3.5" /> Hide vendor prices
                        </>
                      ) : (
                        <>
                          <ChevronDown className="h-3.5 w-3.5" /> Compare {product.vendor_offers.length} vendor prices
                        </>
                      )}
                    </button>

                    {isExpanded && (
                      <div className="mt-2 space-y-1 rounded-lg bg-slate-50 p-2 text-xs">
                        {product.vendor_offers.map((offer, idx) => (
                          <div
                            key={offer.vendor_id}
                            className="flex items-center justify-between text-slate-700"
                          >
                            <span className="flex items-center gap-1.5">
                              <span>{offer.vendor_name}</span>
                              {idx === 0 && offer.stock > 0 && (
                                <span className="rounded bg-indigo-100 px-1.5 py-0.5 text-[10px] font-semibold text-indigo-700">
                                  Lowest
                                </span>
                              )}
                            </span>
                            <span className="font-medium">
                              {formatMoney(offer.price)}{' '}
                              <span className="font-normal text-slate-400">({offer.stock} qty)</span>
                            </span>
                          </div>
                        ))}
                      </div>
                    )}
                  </div>
                )}
              </div>
            </div>
          );
        })}
      </div>
    </div>
  );
}
