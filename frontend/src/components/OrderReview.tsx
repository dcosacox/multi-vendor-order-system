import { AlertCircle, ArrowLeft, CheckCircle2, Loader2, Store, Tag } from 'lucide-react';
import type { PricingSummary } from '../types';
import { formatMoney } from '../api/client';

interface OrderReviewProps {
  preview: PricingSummary;
  submitting: boolean;
  submitError: string | null;
  onBack: () => void;
  onConfirmOrder: () => void;
}

export function OrderReview({
  preview,
  submitting,
  submitError,
  onBack,
  onConfirmOrder,
}: OrderReviewProps) {
  return (
    <div className="mx-auto max-w-4xl space-y-6">
      <div className="flex items-center justify-between">
        <div>
          <button
            type="button"
            onClick={onBack}
            disabled={submitting}
            className="inline-flex items-center gap-1 text-sm font-medium text-slate-500 hover:text-slate-800"
          >
            <ArrowLeft className="h-4 w-4" /> Back to Catalog &amp; Cart
          </button>
          <h2 className="mt-2 text-2xl font-bold text-slate-900">Review Your Order</h2>
          <p className="text-sm text-slate-500">
            Verify selected lowest-price vendors, sub-order grouping, and dynamic discounts before submitting.
          </p>
        </div>
      </div>

      {submitError && (
        <div className="flex items-start gap-2 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700">
          <AlertCircle className="mt-0.5 h-5 w-5 shrink-0" />
          <span>{submitError}</span>
        </div>
      )}

      {/* Vendor Sub-Order Preview Cards */}
      <div className="space-y-4">
        <h3 className="text-sm font-semibold uppercase tracking-wide text-slate-500">
          Planned Vendor Sub-Orders ({preview.vendor_groups.length})
        </h3>

        {preview.vendor_groups.map((group) => (
          <div
            key={group.vendor.id}
            className="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs"
          >
            <div className="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 bg-slate-50 px-5 py-3">
              <div className="flex items-center gap-2">
                <Store className="h-4 w-4 text-indigo-600" />
                <span className="font-semibold text-slate-900">{group.vendor.name}</span>
                <span className="text-xs text-slate-400">({group.vendor.email})</span>
              </div>
              <div className="text-sm font-semibold text-slate-900">
                Sub-order Total: {formatMoney(group.total)}
              </div>
            </div>

            <div className="divide-y divide-slate-100 px-5">
              {group.items.map((item) => (
                <div
                  key={`${item.product_id}-${item.vendor.id}`}
                  className="flex flex-wrap items-center justify-between gap-3 py-3 text-sm"
                >
                  <div>
                    <div className="font-medium text-slate-900">{item.product_name}</div>
                    <div className="text-xs text-slate-500">
                      {item.quantity} × {formatMoney(item.unit_price)} · {item.category.name}
                    </div>
                    {item.applied_discounts.length > 0 && (
                      <div className="mt-1 flex flex-wrap gap-1.5">
                        {item.applied_discounts.map((d, idx) => (
                          <span
                            key={`${d.rule}-${idx}`}
                            className="inline-flex items-center gap-1 rounded bg-emerald-50 px-2 py-0.5 text-[11px] font-medium text-emerald-700"
                          >
                            <Tag className="h-3 w-3" />
                            {d.label}: -{formatMoney(d.amount)}
                          </span>
                        ))}
                      </div>
                    )}
                  </div>

                  <div className="text-right">
                    {item.discount_amount > 0 && (
                      <div className="text-xs text-slate-400 line-through">
                        {formatMoney(item.line_subtotal)}
                      </div>
                    )}
                    <div className="font-semibold text-slate-900">
                      {formatMoney(item.line_total)}
                    </div>
                  </div>
                </div>
              ))}
            </div>
          </div>
        ))}
      </div>

      {/* Order Summary & Submit */}
      <div className="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
        <div className="space-y-2 text-sm">
          <div className="flex justify-between text-slate-600">
            <span>Customer</span>
            <span className="font-medium text-slate-900">
              {preview.customer ? preview.customer.name : 'Guest'}
            </span>
          </div>
          <div className="flex justify-between text-slate-600">
            <span>Subtotal</span>
            <span>{formatMoney(preview.subtotal)}</span>
          </div>
          {preview.applied_discounts.map((discount) => (
            <div key={discount.rule} className="flex justify-between text-emerald-700">
              <span>{discount.label}</span>
              <span className="font-medium">-{formatMoney(discount.amount)}</span>
            </div>
          ))}
          <div className="flex justify-between border-t border-slate-100 pt-3 text-lg font-bold text-slate-900">
            <span>Final Total</span>
            <span>{formatMoney(preview.total)}</span>
          </div>
        </div>

        <div className="mt-5 flex flex-wrap items-center justify-end gap-3">
          <button
            type="button"
            onClick={onBack}
            disabled={submitting}
            className="rounded-lg border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"
          >
            Edit Cart
          </button>
          <button
            type="button"
            onClick={onConfirmOrder}
            disabled={submitting}
            className="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-indigo-700 disabled:opacity-60"
          >
            {submitting ? (
              <>
                <Loader2 className="h-4 w-4 animate-spin" />
                Submitting Order...
              </>
            ) : (
              <>
                <CheckCircle2 className="h-4 w-4" />
                Submit Order
              </>
            )}
          </button>
        </div>
      </div>
    </div>
  );
}
