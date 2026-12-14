export interface Category {
  id: number;
  name: string;
  slug: string;
}

export interface VendorOffer {
  vendor_id: number;
  vendor_name: string;
  price: number;
  stock: number;
}

export interface Product {
  id: number;
  sku: string;
  name: string;
  description: string | null;
  category: Category;
  best_offer: VendorOffer | null;
  max_available_stock: number;
  vendor_offers: VendorOffer[];
}

export interface Customer {
  id: number;
  name: string;
  email: string;
  is_loyalty_member: boolean;
}

export interface AppliedDiscount {
  rule: string;
  label: string;
  amount: number;
}

export interface PricedCartItem {
  product_id: number;
  sku: string;
  product_name: string;
  category: {
    name: string;
    slug: string;
  };
  vendor: {
    id: number;
    name: string;
  };
  quantity: number;
  unit_price: number;
  line_subtotal: number;
  discount_amount: number;
  line_total: number;
  applied_discounts: AppliedDiscount[];
}

export interface VendorGroupPreview {
  vendor: {
    id: number;
    name: string;
    email: string;
  };
  subtotal: number;
  discount_total: number;
  total: number;
  items: PricedCartItem[];
}

export interface PricingSummary {
  customer: Customer | null;
  subtotal: number;
  discount_total: number;
  total: number;
  applied_discounts: AppliedDiscount[];
  items: PricedCartItem[];
  vendor_groups: VendorGroupPreview[];
}

export interface SubOrderItem {
  id: number;
  product_id: number;
  sku: string;
  product_name: string;
  category: string;
  quantity: number;
  unit_price: number;
  line_subtotal: number;
  discount_amount: number;
  line_total: number;
  applied_discounts: AppliedDiscount[];
}

export interface SubOrder {
  id: number;
  sub_order_number: string;
  status: string;
  notified_at: string | null;
  subtotal: number;
  discount_total: number;
  total: number;
  vendor: {
    id: number;
    name: string;
    email: string;
  };
  items: SubOrderItem[];
}

export interface Order {
  id: number;
  order_number: string;
  status: string;
  subtotal: number;
  discount_total: number;
  total: number;
  applied_discounts: AppliedDiscount[];
  created_at: string;
  customer: Customer | null;
  sub_orders: SubOrder[];
}

export interface CartEntry {
  product_id: number;
  quantity: number;
}
