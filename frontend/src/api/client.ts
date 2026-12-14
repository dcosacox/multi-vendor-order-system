import type { CartEntry, Customer, Order, PricingSummary, Product } from '../types';

const API_BASE = import.meta.env.VITE_API_URL || 'http://localhost:8000/api';

async function request<T>(path: string, options?: RequestInit): Promise<T> {
  const response = await fetch(`${API_BASE}${path}`, {
    headers: {
      'Content-Type': 'application/json',
      Accept: 'application/json',
      ...(options?.headers ?? {}),
    },
    ...options,
  });

  const payload = await response.json().catch(() => null);

  if (!response.ok) {
    const firstValidationError =
      payload?.errors && typeof payload.errors === 'object'
        ? Object.values<string[]>(payload.errors).flat()[0]
        : null;

    throw new Error(firstValidationError || payload?.message || `Request failed (${response.status})`);
  }

  return (payload?.data ?? payload) as T;
}

export const api = {
  getProducts: () => request<Product[]>('/products'),
  getCustomers: () => request<Customer[]>('/customers'),
  previewCart: (items: CartEntry[], customerId: number | null) =>
    request<PricingSummary>('/cart/preview', {
      method: 'POST',
      body: JSON.stringify({
        customer_id: customerId,
        items,
      }),
    }),
  placeOrder: (items: CartEntry[], customerId: number | null) =>
    request<Order>('/orders', {
      method: 'POST',
      body: JSON.stringify({
        customer_id: customerId,
        items,
      }),
    }),
  getOrder: (orderId: number) => request<Order>(`/orders/${orderId}`),
};

export function formatMoney(amount: number): string {
  return new Intl.NumberFormat('en-US', {
    style: 'currency',
    currency: 'USD',
  }).format(amount);
}
