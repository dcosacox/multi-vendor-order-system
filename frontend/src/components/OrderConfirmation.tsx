import { useState } from 'react';
import { Bell, CheckCircle2, Clock, RefreshCw, ShoppingBag, Store } from 'lucide-react';
import type { Order } from '../types';
import { api, formatMoney } from '../api/client';

interface OrderConfirmationProps {
  order: Order;
  onOrderRefreshed: (order: Order) => void;
  onStartNewOrder: () => void;
}

export function OrderConfirmation({
  order,
  onOrderRefreshed,
  onStartNewOrder,
}: OrderConfirmationProps) {
  const [refreshing, setRefreshing] = useState(false);

  const handleRefresh = async () => {
    setRefreshing(true);
    try {
      const updated = await api.getOrder(order.id);
      onOrderRefreshed(updated);
    } finally {
      setRefreshing(false);
    }
  };

  return (
    <div className="mx-auto max-w-4xl space-y-6">
      {/* Success Banner */}
      <div className="rounded-xl border border-emerald-200 bg-emerald-50 p-6">
        <div className="flex flex-wrap items-start justify-between gap-4">
          <div className="flex items-start gap-3">
            <CheckCircle2 className="mt-0.5 h-7 w-7 shrink-0 text-emerald-600" />
            <div>
              <h2 className="text-xl font-bold text-emerald-950">Order Confirmed</h2>
              <p className="mt-1 text-sm text-emerald-800">
                Main Order <span className="font-mono font-semibold">{order.order_number}</span> was
                created and split into <strong>{order.sub_orders.length}</strong> vendor sub-order
                {order.sub_orders.length === 1 ? '' : 's'}. Queued notification jobs have been
                dispatched for each vendor.
              </p>
            </div>
          </div>

          <button
            type="button"
            onClick={handleRefresh}
            disabled={refreshing}
            className="inline-flex items-center gap-1.5 rounded-lg border border-emerald-300 bg-white px-3 py-1.5 text-xs font-medium text-emerald-800 hover:bg-emerald-100"
          >
            <RefreshCw className={`h-3.5 w-3.5 ${refreshing ? 'animate-spin' : ''}`} />
            Refresh Notification Status
          </button>
        </div>
      </div>

      {/* Main Order Summary */}
      <div className="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
        <h3 className="text-sm font-semibold uppercase tracking-wide text-slate-500">
          Main Order Summary
        </h3>
        <div className="mt-3 grid grid-cols-2 gap-4 text-sm sm:grid-cols-4">
          <div>
            <div className="text-xs text-slate-500">Customer</div>
            <div className="font-medium text-slate-900">
              {order.customer ? order.customer.name : 'Guest'}
            </div>
          </div>
          <div>
            <div className="text-xs text-slate-500">Subtotal</div>
            <div className="font-medium text-slate-900">{formatMoney(order.subtotal)}</div>
          </div>
          <div>
            <div className="text-xs text-slate-500">Total Savings</div>
            <div className="font-medium text-emerald-700">
              -{formatMoney(order.discount_total)}
            </div>
          </div>
          <div>
            <div className="text-xs text-slate-500">Grand Total</div>
            <div className="text-base font-bold text-slate-900">{formatMoney(order.total)}</div>
          </div>
        </div>

        {order.applied_discounts.length > 0 && (
          <div className="mt-4 flex flex-wrap gap-2 border-t border-slate-100 pt-3">
            {order.applied_discounts.map((d) => (
              <span
                key={d.rule}
                className="rounded-full bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-700"
              >
                {d.label}: -{formatMoney(d.amount)}
              </span>
            ))}
          </div>
        )}
      </div>

      {/* Vendor Sub-Orders */}
      <div className="space-y-4">
        <h3 className="text-sm font-semibold uppercase tracking-wide text-slate-500">
          Vendor Sub-Orders ({order.sub_orders.length})
        </h3>

        {order.sub_orders.map((sub) => {
          const isNotified = sub.status === 'notified';

          return (
            <div
              key={sub.id}
              className="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs"
            >
              <div className="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 bg-slate-50 px-5 py-3">
                <div>
                  <div className="flex items-center gap-2">
                    <Store className="h-4 w-4 text-indigo-600" />
                    <span className="font-semibold text-slate-900">{sub.vendor.name}</span>
                    <span className="font-mono text-xs text-slate-500">{sub.sub_order_number}</span>
                  </div>
                  <div className="text-xs text-slate-400">{sub.vendor.email}</div>
                </div>

                <div className="flex items-center gap-3">
                  <span
                    className={`inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-medium ${
                      isNotified
                        ? 'bg-emerald-100 text-emerald-800'
                        : 'bg-amber-100 text-amber-800'
                    }`}
                  >
                    {isNotified ? (
                      <>
                        <Bell className="h-3 w-3" /> Notified (logged)
                      </>
                    ) : (
                      <>
                        <Clock className="h-3 w-3" /> Notification queued
                      </>
                    )}
                  </span>
                  <span className="text-sm font-bold text-slate-900">
                    {formatMoney(sub.total)}
                  </span>
                </div>
              </div>

              <div className="divide-y divide-slate-100 px-5">
                {sub.items.map((item) => (
                  <div
                    key={item.id}
                    className="flex items-center justify-between py-3 text-sm"
                  >
                    <div>
                      <div className="font-medium text-slate-900">{item.product_name}</div>
                      <div className="text-xs text-slate-500">
                        {item.quantity} × {formatMoney(item.unit_price)} · {item.category}
                        {item.discount_amount > 0 && (
                          <span className="ml-2 text-emerald-700">
                            (saved {formatMoney(item.discount_amount)})
                          </span>
                        )}
                      </div>
                    </div>
                    <div className="font-semibold text-slate-900">
                      {formatMoney(item.line_total)}
                    </div>
                  </div>
                ))}
              </div>
            </div>
          );
        })}
      </div>

      <div className="flex justify-end">
        <button
          type="button"
          onClick={onStartNewOrder}
          className="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-slate-800"
        >
          <ShoppingBag className="h-4 w-4" />
          Place Another Order
        </button>
      </div>
    </div>
  );
}
