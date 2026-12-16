# Multi-Vendor Order Processing with Dynamic Pricing Engine

A standalone **Laravel + React + MySQL (Docker)** e-commerce order-processing system supporting multiple vendors per product, automatic lowest-price vendor selection, a dynamically bound discount rule engine, vendor-grouped sub-orders, and queued vendor notifications.

> For a deep dive into **what was built and why** (including design alternatives and trade-offs), see [ARCHITECTURE.md](./ARCHITECTURE.md).

---

## Features

- **Greedy Lowest-Price Vendor Matching (`BestPriceResolver`)**: Automatically allocates each product starting from the cheapest in-stock vendor and, if the requested quantity exceeds that vendor's stock, spills the remaining units to the next cheapest vendor(s) until fulfilled (or returns HTTP `422` if combined stock across all vendors is insufficient).
- **Dynamic Discount Rule Engine (`DiscountRuleInterface` + `DiscountEngine`)**:
  - `CategoryDiscountRule` — 10% off *Electronics*, 5% off *Accessories*
  - `QuantityDiscountRule` — 5% off 3+ units, 10% off 5+ units per product
  - `LoyaltyCustomerDiscountRule` — 5% off for loyalty members
  - Dynamically resolved via Laravel Service Container tagging (`PricingServiceProvider`) from `config/pricing.php`.
- **Vendor-Grouped Sub-Orders (`OrderProcessingService`)**: Creates 1 main `Order` and N `SubOrder`s (one per winning vendor) inside a database transaction with row-level stock locking (`lockForUpdate()`).
- **Queued Vendor Notifications (`NotifyVendorJob`)**: Dispatched via `DB::afterCommit()` for each vendor sub-order, processed by a dedicated queue worker, and logged to `backend/storage/logs/laravel.log`.
- **React + TypeScript Frontend**: Browse catalog, compare vendor prices, manage cart quantities, see live split-vendor allocations when a product spans multiple stores, switch between Standard & Loyalty customers, preview live pricing/discounts, review planned vendor sub-orders, submit orders, and inspect created sub-orders + notification status.
- **Automated Tests**: Unit and feature tests covering lowest-price selection, vendor grouping, discount rules, dynamic container resolution, queue dispatching, log output, and validation.

---

## Quick Start (Docker Compose)

### Prerequisites
- Docker & Docker Compose

### 1. Start the full stack
```bash
docker compose up -d --build
```

The startup entrypoint automatically:
- Copies `backend/.env` from `backend/.env.example`
- Installs Composer dependencies if missing
- Generates `APP_KEY`
- Runs MySQL migrations
- Seeds the demo catalog (3 vendors, 3 categories, 8 products, Standard & Loyalty customers)
- Starts the Laravel API, background Queue Worker, and React Vite dev server

### 2. Access the app
- **Frontend (React)**: http://localhost:5173
- **Backend API (Laravel)**: http://localhost:8000/api/products
- **MySQL**: `localhost:3307` (`multi_vendor` / user: `multi_vendor_user` / pass: `secret`)

### 3. Run automated tests
Tests run against a dedicated MySQL test database (`multi_vendor_test`):
```bash
docker compose exec backend php artisan test
```

### 4. Inspect simulated vendor notifications
After placing an order from the UI (or API), check the queue worker and Laravel log:
```bash
docker compose logs queue-worker --tail=20
tail -n 20 backend/storage/logs/laravel.log
```

---

## API Endpoints

| Method | Endpoint | Description |
| :--- | :--- | :--- |
| `GET` | `/api/products` | List products with category, all vendor offers, and computed lowest available price |
| `GET` | `/api/customers` | List demo customers (Standard vs. Loyalty Member) |
| `POST` | `/api/cart/preview` | Calculate live lowest-price vendors, discounts, and vendor grouping without persisting |
| `POST` | `/api/orders` | Create 1 main order + vendor sub-orders and dispatch `NotifyVendorJob` per vendor |
| `GET` | `/api/orders` | List recent orders |
| `GET` | `/api/orders/{order}` | Retrieve an order with its vendor sub-orders and notification status |

### Example `POST /api/orders` payload
```json
{
  "customer_id": 2,
  "items": [
    { "product_id": 1, "quantity": 1 },
    { "product_id": 2, "quantity": 1 },
    { "product_id": 5, "quantity": 3 }
  ]
}
```

---

## Adding a New Discount Rule

1. Create a class implementing `App\Pricing\Contracts\DiscountRuleInterface` (`name()`, `applies()`, `calculate()`).
2. Add the class to the `rules` array in `backend/config/pricing.php`.

No changes to `DiscountEngine`, `OrderProcessingService`, or any controller are required.
