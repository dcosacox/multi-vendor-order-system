import { useEffect, useMemo, useState } from 'react';
import { AlertCircle, Layers, Loader2, Sparkles } from 'lucide-react';
import { api } from './api/client';
import type { CartEntry, Customer, Order, PricingSummary, Product } from './types';
import { ProductCatalog } from './components/ProductCatalog';
import { CartSidebar } from './components/CartSidebar';
import { OrderReview } from './components/OrderReview';
import { OrderConfirmation } from './components/OrderConfirmation';

type Step = 'shop' | 'review' | 'confirmed';

export function App() {
  const [step, setStep] = useState<Step>('shop');
  const [products, setProducts] = useState<Product[]>([]);
  const [customers, setCustomers] = useState<Customer[]>([]);
  const [initialLoading, setInitialLoading] = useState(true);
  const [initialError, setInitialError] = useState<string | null>(null);

  const [cart, setCart] = useState<CartEntry[]>([]);
  const [selectedCustomerId, setSelectedCustomerId] = useState<number | null>(null);

  const [preview, setPreview] = useState<PricingSummary | null>(null);
  const [previewLoading, setPreviewLoading] = useState(false);
  const [previewError, setPreviewError] = useState<string | null>(null);

  const [submitting, setSubmitting] = useState(false);
  const [submitError, setSubmitError] = useState<string | null>(null);
  const [createdOrder, setCreatedOrder] = useState<Order | null>(null);

  const loadCatalog = async () => {
    setInitialLoading(true);
    setInitialError(null);
    try {
      const [loadedProducts, loadedCustomers] = await Promise.all([
        api.getProducts(),
        api.getCustomers(),
      ]);
      setProducts(loadedProducts);
      setCustomers(loadedCustomers);
      if (loadedCustomers.length > 0 && selectedCustomerId === null) {
        setSelectedCustomerId(loadedCustomers[0].id);
      }
    } catch (err) {
      setInitialError(err instanceof Error ? err.message : 'Failed to load store data.');
    } finally {
      setInitialLoading(false);
    }
  };

  useEffect(() => {
    void loadCatalog();
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  // Live backend pricing preview whenever cart or selected customer changes
  useEffect(() => {
    if (cart.length === 0) {
      setPreview(null);
      setPreviewError(null);
      return;
    }

    let cancelled = false;
    setPreviewLoading(true);
    setPreviewError(null);

    api
      .previewCart(cart, selectedCustomerId)
      .then((summary) => {
        if (!cancelled) {
          setPreview(summary);
        }
      })
      .catch((err) => {
        if (!cancelled) {
          setPreview(null);
          setPreviewError(err instanceof Error ? err.message : 'Failed to calculate pricing.');
        }
      })
      .finally(() => {
        if (!cancelled) {
          setPreviewLoading(false);
        }
      });

    return () => {
      cancelled = true;
    };
  }, [cart, selectedCustomerId]);

  const productsById = useMemo(
    () => Object.fromEntries(products.map((p) => [p.id, p])),
    [products]
  );

  const cartQuantities = useMemo(
    () => Object.fromEntries(cart.map((c) => [c.product_id, c.quantity])),
    [cart]
  );

  const handleAddToCart = (productId: number) => {
    setCart((prev) => {
      const existing = prev.find((item) => item.product_id === productId);
      if (existing) {
        return prev.map((item) =>
          item.product_id === productId ? { ...item, quantity: item.quantity + 1 } : item
        );
      }
      return [...prev, { product_id: productId, quantity: 1 }];
    });
  };

  const handleUpdateQuantity = (productId: number, delta: number) => {
    setCart((prev) =>
      prev
        .map((item) =>
          item.product_id === productId ? { ...item, quantity: item.quantity + delta } : item
        )
        .filter((item) => item.quantity > 0)
    );
  };

  const handleRemoveItem = (productId: number) => {
    setCart((prev) => prev.filter((item) => item.product_id !== productId));
  };

  const handleConfirmOrder = async () => {
    setSubmitting(true);
    setSubmitError(null);
    try {
      const order = await api.placeOrder(cart, selectedCustomerId);
      setCreatedOrder(order);
      setCart([]);
      setPreview(null);
      setStep('confirmed');
      // Refresh product stock counts in background
      void api.getProducts().then(setProducts).catch(() => {});
    } catch (err) {
      setSubmitError(err instanceof Error ? err.message : 'Failed to place order.');
    } finally {
      setSubmitting(false);
    }
  };

  const handleStartNewOrder = () => {
    setCreatedOrder(null);
    setSubmitError(null);
    setStep('shop');
  };

  return (
    <div className="min-h-screen bg-slate-50">
      {/* Header */}
      <header className="border-b border-slate-200 bg-white">
        <div className="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8">
          <div className="flex items-center gap-2.5">
            <div className="flex h-9 w-9 items-center justify-center rounded-lg bg-indigo-600 text-white">
              <Layers className="h-5 w-5" />
            </div>
            <div>
              <h1 className="text-lg font-bold text-slate-900">Multi-Vendor Order Engine</h1>
              <p className="text-xs text-slate-500">
                Lowest-Price Vendor Matching · Dynamic Discount Engine · Queued Sub-Order Dispatch
              </p>
            </div>
          </div>

          {/* Step Indicator */}
          <div className="flex items-center gap-2 text-xs font-medium">
            {(['shop', 'review', 'confirmed'] as Step[]).map((s, idx) => (
              <div key={s} className="flex items-center gap-2">
                <span
                  className={`rounded-full px-2.5 py-1 ${
                    step === s
                      ? 'bg-indigo-600 text-white'
                      : 'bg-slate-100 text-slate-500'
                  }`}
                >
                  {idx + 1}. {s === 'shop' ? 'Catalog & Cart' : s === 'review' ? 'Review' : 'Confirmed'}
                </span>
              </div>
            ))}
          </div>
        </div>

        {/* Active Dynamic Rules Banner */}
        <div className="border-t border-indigo-100 bg-indigo-50/70">
          <div className="mx-auto flex max-w-7xl flex-wrap items-center gap-x-6 gap-y-1 px-4 py-2 text-xs text-indigo-900 sm:px-6 lg:px-8">
            <span className="inline-flex items-center gap-1 font-semibold">
              <Sparkles className="h-3.5 w-3.5 text-indigo-600" />
              Active Dynamic Discount Rules:
            </span>
            <span>Category: 10% off Electronics, 5% off Accessories</span>
            <span>Quantity: 5% off 3+ units, 10% off 5+ units</span>
            <span>Loyalty: 5% off for Loyalty Members</span>
          </div>
        </div>
      </header>

      {/* Main Content */}
      <main className="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        {initialLoading ? (
          <div className="flex flex-col items-center justify-center py-20 text-slate-500">
            <Loader2 className="h-8 w-8 animate-spin text-indigo-600" />
            <p className="mt-3 text-sm">Loading multi-vendor catalog...</p>
          </div>
        ) : initialError ? (
          <div className="mx-auto max-w-lg rounded-xl border border-rose-200 bg-rose-50 p-6 text-center">
            <AlertCircle className="mx-auto h-8 w-8 text-rose-600" />
            <h2 className="mt-2 font-semibold text-rose-900">Unable to connect to Laravel API</h2>
            <p className="mt-1 text-sm text-rose-700">{initialError}</p>
            <button
              type="button"
              onClick={() => void loadCatalog()}
              className="mt-4 rounded-lg bg-rose-600 px-4 py-2 text-sm font-medium text-white hover:bg-rose-700"
            >
              Retry
            </button>
          </div>
        ) : step === 'shop' ? (
          <div className="grid grid-cols-1 gap-8 lg:grid-cols-12">
            <div className="lg:col-span-8">
              <ProductCatalog
                products={products}
                cartQuantities={cartQuantities}
                onAddToCart={handleAddToCart}
              />
            </div>
            <div className="lg:col-span-4">
              <CartSidebar
                cart={cart}
                productsById={productsById}
                customers={customers}
                selectedCustomerId={selectedCustomerId}
                onSelectCustomer={setSelectedCustomerId}
                onUpdateQuantity={handleUpdateQuantity}
                onRemoveItem={handleRemoveItem}
                preview={preview}
                previewLoading={previewLoading}
                previewError={previewError}
                onProceedToReview={() => {
                  setSubmitError(null);
                  setStep('review');
                }}
              />
            </div>
          </div>
        ) : step === 'review' && preview ? (
          <OrderReview
            preview={preview}
            submitting={submitting}
            submitError={submitError}
            onBack={() => setStep('shop')}
            onConfirmOrder={() => void handleConfirmOrder()}
          />
        ) : step === 'confirmed' && createdOrder ? (
          <OrderConfirmation
            order={createdOrder}
            onOrderRefreshed={setCreatedOrder}
            onStartNewOrder={handleStartNewOrder}
          />
        ) : null}
      </main>
    </div>
  );
}

export default App;
