import { AlertCircle, ArrowRight, Crown, Loader2, Minus, Plus, ShoppingBag, Store, Trash2 } from 'lucide-react';
import type { CartEntry, Customer, PricingSummary, Product } from '../types';
import { formatMoney } from '../api/client';

interface CartSidebarProps {
  cart: CartEntry[];
  productsById: Record<number, Product>;
  customers: Customer[];
  selectedCustomerId: number | null;
  onSelectCustomer: (customerId: number | null) => void;
  onUpdateQuantity: (productId: number, delta: number) => void;
  onRemoveItem: (productId: number) => void;
  preview: PricingSummary | null;
  previewLoading: boolean;
  previewError: string | null;
  onProceedToReview: () => void;
}

export function CartSidebar({
  cart,
  productsById,
  customers,
  selectedCustomerId,
  onSelectCustomer,
  onUpdateQuantity,
  onRemoveItem,
  preview,
  previewLoading,
  previewError,
  onProceedToReview,
}: CartSidebarProps) {
  const pricedItemByProductId = new Map(
    (preview?.items ?? []).map((item) => [item.product_id, item])
  );

  return (
    <aside className="sticky top-6 rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
      <div className="flex items-center justify-between border-b border-slate-100 pb-3">
        <div className="flex items-center gap-2">
          <ShoppingBag className="h-5 w-5 text-indigo-600" />
          <h2 className="text-base font-semibold text-slate-900">Your Cart</h2>
        </div>
        <span className="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700">
          {cart.reduce((acc, item) => acc + item.quantity, 0)} items
        </span>
      </div>

      {/* Customer / Loyalty Selector */}
      <div className="mt-4">
        <label htmlFor="customer-select" className="block text-xs font-medium text-slate-600">
          Checkout Customer (tests Loyalty Discount Rule)
        </label>
        <select
          id="customer-select"
          value={selectedCustomerId ?? ''}
          onChange={(e) => onSelectCustomer(e.target.value ? Number(e.target.value) : null)}
          className="mt-1 block w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-800 focus:border-indigo-500 focus:bg-white focus:outline-none"
        >
          <option value="">Guest Checkout (No Loyalty)</option>
          {customers.map((customer) => (
            <option key={customer.id} value={customer.id}>
              {customer.name} {customer.is_loyalty_member ? '★ 5% Loyalty' : ''}
            </option>
          ))}
        </select>
        {selectedCustomerId &&
          customers.find((c) => c.id === selectedCustomerId)?.is_loyalty_member && (
            <div className="mt-1.5 flex items-center gap-1.5 text-xs font-medium text-amber-700">
              <Crown className="h-3.5 w-3.5" />
              Loyalty Member active — 5% discount applied automatically
            </div>
          )}
      </div>

      {/* Cart Items */}
      {cart.length === 0 ? (
        <div className="my-8 text-center">
          <p className="text-sm font-medium text-slate-500">Your cart is empty</p>
          <p className="mt-1 text-xs text-slate-400">
            Add products from the catalog to see lowest-price vendor matching &amp; live discounts.
          </p>
        </div>
      ) : (
        <div className="mt-4 space-y-3">
          {cart.map((entry) => {
            const product = productsById[entry.product_id];
            const priced = pricedItemByProductId.get(entry.product_id);

            if (!product) return null;

            return (
              <div
                key={entry.product_id}
                className="rounded-lg border border-slate-100 bg-slate-50/70 p-3"
              >
                <div className="flex items-start justify-between gap-2">
                  <div className="min-w-0">
                    <div className="truncate text-sm font-medium text-slate-900">
                      {product.name}
                    </div>
                    {priced ? (
                      <div className="mt-0.5 flex items-center gap-1 text-xs text-indigo-700">
                        <Store className="h-3 w-3 shrink-0" />
                        <span className="truncate">{priced.vendor.name}</span>
                        <span className="text-slate-400">· {formatMoney(priced.unit_price)} ea</span>
                      </div>
                    ) : (
                      <div className="mt-0.5 text-xs text-slate-400">Calculating best vendor...</div>
                    )}
                  </div>

                  <button
                    type="button"
                    onClick={() => onRemoveItem(entry.product_id)}
                    className="rounded p-1 text-slate-400 hover:bg-slate-200 hover:text-rose-600"
                    title="Remove item"
                  >
                    <Trash2 className="h-3.5 w-3.5" />
                  </button>
                </div>

                <div className="mt-2 flex items-center justify-between">
                  <div className="inline-flex items-center rounded-md border border-slate-200 bg-white">
                    <button
                      type="button"
                      onClick={() => onUpdateQuantity(entry.product_id, -1)}
                      className="px-2 py-1 text-slate-600 hover:bg-slate-100"
                      aria-label="Decrease quantity"
                    >
                      <Minus className="h-3 w-3" />
                    </button>
                    <span className="min-w-[2rem] text-center text-xs font-semibold text-slate-800">
                      {entry.quantity}
                    </span>
                    <button
                      type="button"
                      onClick={() => onUpdateQuantity(entry.product_id, 1)}
                      className="px-2 py-1 text-slate-600 hover:bg-slate-100"
                      aria-label="Increase quantity"
                    >
                      <Plus className="h-3 w-3" />
                    </button>
                  </div>

                  {priced && (
                    <div className="text-right">
                      {priced.discount_amount > 0 && (
                        <div className="text-[11px] text-slate-400 line-through">
                          {formatMoney(priced.line_subtotal)}
                        </div>
                      )}
                      <div className="text-sm font-semibold text-slate-900">
                        {formatMoney(priced.line_total)}
                      </div>
                    </div>
                  )}
                </div>

                {priced && priced.applied_discounts.length > 0 && (
                  <div className="mt-2 flex flex-wrap gap-1">
                    {priced.applied_discounts.map((d, idx) => (
                      <span
                        key={`${d.rule}-${idx}`}
                        className="rounded bg-emerald-50 px-1.5 py-0.5 text-[10px] font-medium text-emerald-700"
                      >
                        -{formatMoney(d.amount)} ({d.rule.replace(/_/g, ' ')})
                      </span>
                    ))}
                  </div>
                )}
              </div>
            );
          })}
        </div>
      )}

      {/* Preview Loading / Error */}
      {previewLoading && cart.length > 0 && (
        <div className="mt-4 flex items-center gap-2 text-xs text-slate-500">
          <Loader2 className="h-3.5 w-3.5 animate-spin text-indigo-600" />
          Updating live vendor pricing &amp; discounts...
        </div>
      )}

      {previewError && (
        <div className="mt-4 flex items-start gap-2 rounded-lg border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700">
          <AlertCircle className="mt-0.5 h-4 w-4 shrink-0" />
          <span>{previewError}</span>
        </div>
      )}

      {/* Totals & Applied Discounts */}
      {preview && cart.length > 0 && !previewError && (
        <div className="mt-4 space-y-2 border-t border-slate-100 pt-4 text-sm">
          <div className="flex justify-between text-slate-600">
            <span>Subtotal</span>
            <span>{formatMoney(preview.subtotal)}</span>
          </div>

          {preview.applied_discounts.length > 0 && (
            <div className="space-y-1 rounded-lg bg-emerald-50/70 p-2.5 text-xs">
              <div className="font-semibold text-emerald-800">Applied Discount Rules</div>
              {preview.applied_discounts.map((discount) => (
                <div key={discount.rule} className="flex justify-between text-emerald-700">
                  <span className="pr-2">{discount.label}</span>
                  <span className="shrink-0 font-medium">-{formatMoney(discount.amount)}</span>
                </div>
              ))}
            </div>
          )}

          <div className="flex justify-between border-t border-slate-100 pt-2 text-base font-bold text-slate-900">
            <span>Total</span>
            <span>{formatMoney(preview.total)}</span>
          </div>

          <div className="text-xs text-slate-500">
            Will split into{' '}
            <strong className="text-slate-700">
              {preview.vendor_groups.length} vendor sub-order
              {preview.vendor_groups.length === 1 ? '' : 's'}
            </strong>
            .
          </div>

          <button
            type="button"
            onClick={onProceedToReview}
            disabled={previewLoading}
            className="mt-3 flex w-full items-center justify-center gap-2 rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800 disabled:opacity-50"
          >
            <span>Review Order</span>
            <ArrowRight className="h-4 w-4" />
          </button>
        </div>
      )}
    </aside>
  );
}
