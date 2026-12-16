# Architecture & Design Decisions Guide

This document explains **what was built**, **how the components fit together**, and—most importantly—**why each technical path was chosen over the alternatives**.

---

## 1. Repository & Stack Topology: Decoupled Laravel API + React SPA vs. Monolithic Inertia.js

- **Chosen**: Separate `backend/` (Laravel REST API) and `frontend/` (React + Vite + TypeScript SPA), orchestrated together via `docker-compose.yml`.
- **Alternatives Considered**:
  1. *Laravel + Inertia.js*: Tightly couples frontend views to Laravel web routes and session/CSRF auth.
  2. *Blade + Alpine.js*: Faster to scaffold, but does not satisfy the React SPA / API-driven integration requirement cleanly.
- **Why this path**:
  - The specification explicitly calls for submitting orders *through the Laravel API* and keeping a clean frontend/backend separation.
  - A standalone JSON API can be consumed by mobile apps, external partners, or automated API tests (`postJson('/api/orders', ...)`) with zero session/CSRF friction.
  - TypeScript interfaces in `frontend/src/types/index.ts` mirror Laravel's API Resources (`ProductResource`, `PricingSummaryResource`, `OrderResource`), making contract mismatches immediately visible at build time.

---

## 2. Dynamic Discount Engine: Container Tagging (`$app->tag`) vs. Hardcoded `if/else` or Database Rules

- **Chosen**: Strategy pattern (`DiscountRuleInterface`) combined with **Laravel Service Container tagging** in `PricingServiceProvider` driven by `config/pricing.php`.
- **Alternatives Considered**:
  1. *Hardcoded `if/else` inside `OrderProcessingService`*: Violates Open/Closed Principle; adding a rule requires modifying core order-processing logic and re-testing the entire service.
  2. *Database-stored DSL / rule expressions*: Over-engineered for a focused pricing engine and harder to type-check, version-control, and unit-test.
  3. *Pipeline (`Illuminate\Pipeline\Pipeline`)*: Good for sequential mutations, but less transparent when you want to inspect each rule's independent eligibility (`applies()`) and produce an itemized breakdown per rule.
- **Why this path**:
  - `PricingServiceProvider` reads `config('pricing.rules')`, tags all implementations under `pricing.discount_rules`, and injects `$app->tagged('pricing.discount_rules')` into `DiscountEngine`.
  - Adding a new rule (e.g., `FirstOrderDiscountRule` or `SeasonalPromoRule`) requires **zero changes** to `DiscountEngine` or `OrderProcessingService`—just implement `DiscountRuleInterface` and register the class in `config/pricing.php`.
  - Because rules are resolved through Laravel's container, any future rule can freely inject repositories, services, or config values via its constructor.

---

## 3. Discount Accounting: Per-Item Allocation vs. Order-Level Lump Sum

- **Chosen**: Every rule (including `LoyaltyCustomerDiscountRule`) returns a `DiscountResult` containing an `itemBreakdown` map (`product_id => discount_amount`), and `ResolvedCartItem::applyDiscount()` clamps each line's total discount so it can never exceed `lineSubtotal`.
- **Alternatives Considered**:
  1. *Order-level lump-sum discounts*: Applying loyalty discount only on `orders.discount_total` without allocating it to items/sub-orders.
- **Why this path**:
  - In a **multi-vendor** system, if a customer gets a 5% loyalty discount across a $200 order split between Vendor A ($140) and Vendor B ($60), each vendor sub-order needs to reconcile with the main order (`sum(sub_orders.total) === order.total`).
  - Per-item allocation guarantees exact financial reconciliation across `order_items`, `sub_orders`, and `orders`, and prevents negative totals when multiple discounts stack.
  - **Additive vs. Compounding Discounts**: All rules calculate against `lineSubtotal` (additive) rather than sequentially compounding on the post-discount price. Additive stacking is deterministic regardless of rule registration order (e.g., 10% category + 5% loyalty = 15% total, whether Category runs before Loyalty or vice versa), avoiding subtle order-dependent bugs.

---

## 4. Lowest-Price Selection & Greedy Multi-Vendor Splitting: `BestPriceResolver` + `lockForUpdate()`

- **Chosen**: Dedicated `BestPriceResolver` service that:
  1. Merges duplicate `product_id` entries in the incoming cart first.
  2. Queries all in-stock `vendor_products` (`stock > 0`), ordered by `price ASC, vendor_id ASC`, using `SELECT ... FOR UPDATE` (`lockForUpdate()`) during `placeOrder()` inside `DB::transaction()`.
  3. **Greedily allocates** requested units starting from the cheapest vendor (`min($remaining, $offer->stock)`), exhausting the lowest-priced store first and spilling any remaining units to the next cheapest vendor(s).
  4. Throws `InsufficientStockException` (HTTP `422`) only when the **combined stock across all vendors** is less than the requested quantity.
- **Alternatives Considered**:
  1. *Single-vendor-only fulfillment (`where('stock', '>=', $quantity)->first()`)*: Simpler, because each product maps 1-to-1 to a single vendor—but suboptimal for customers. If Vendor A has 10 units at \$42 and Vendor B has 50 units at \$48, ordering 15 units would skip Vendor A completely and charge \$48 for all 15 units instead of 10 × \$42 + 5 × \$48.
  2. *Allowing the frontend to send `vendor_id` and `unit_price`*: Security flaw—clients could spoof prices or submit stale vendor selections.
  3. *No row locking*: Under concurrent checkouts, two customers could buy the last item from the same vendor, causing negative stock.
- **Why this path**:
  - Guarantees the **true mathematical minimum cost** for the customer when adding items one by one past the cheapest vendor's stock limit, while locking and decrementing stock safely on every allocated vendor offer.
  - Because a single product can now produce multiple `ResolvedCartItem` allocations (one per vendor), `DiscountEngine` and all `DiscountRuleInterface` implementations key item breakdowns by a composite `lineKey` (`"{product_id}:{vendor_id}"`).
  - `QuantityDiscountRule` sums total quantity **per `product_id` across all vendor splits** before resolving the bulk tier—so ordering 5 units split as 3 + 2 across two stores still earns the 5+ unit tier (10% off) on both allocations rather than penalizing the customer for vendor stock limits.
  - Deterministic tie-breaking (`orderBy('vendor_id', 'asc')`) guarantees reproducible results in tests and production when two vendors list the exact same price.

---

## 5. Single Source of Truth for Frontend Previews: `POST /api/cart/preview` vs. Client-Side Calculation

- **Chosen**: A stateless `POST /api/cart/preview` endpoint that runs the exact same `OrderProcessingService::preview()` (`BestPriceResolver` + `DiscountEngine`) without persisting anything.
- **Alternatives Considered**:
  1. *Duplicating pricing & discount logic in React*: Fast offline, but creates logic drift—any change to a PHP discount rule or stock threshold would require duplicating changes in TypeScript.
- **Why this path**:
  - What the user sees in the Cart and Order Review screens is guaranteed to match the exact numbers saved by `POST /api/orders`.
  - If a customer increases quantity beyond the cheapest vendor's stock, the live preview immediately switches to the next cheapest vendor that can fulfill the quantity—or shows a clear 422 stock message before they even try to submit.

---

## 6. Transaction Safety & Queued Notifications: `DB::afterCommit()` + Dedicated Worker Container

- **Chosen**: `OrderProcessingService::placeOrder()` wraps all writes in `DB::transaction()` and dispatches `NotifyVendorJob` inside `DB::afterCommit()`. In Docker, a dedicated `queue-worker` container runs `php artisan queue:work` backed by MySQL's `jobs` table (`QUEUE_CONNECTION=database`).
- **Alternatives Considered**:
  1. *Dispatching jobs directly inside `DB::transaction()`*: If a job runs immediately on another worker before the transaction commits, `SerializesModels` throws `ModelNotFoundException`; if the transaction rolls back, ghost notifications are sent to vendors for non-existent orders.
  2. *Using `QUEUE_CONNECTION=sync`*: Blocks the HTTP response and doesn't exercise real async queueing.
  3. *Adding Redis + Horizon*: Great at high scale, but adds extra infrastructure for a portable demo/assessment project.
- **Why this path**:
  - `DB::afterCommit()` eliminates both race conditions and phantom notifications.
  - The `database` queue driver reuses the existing MySQL container with zero extra services, while still running genuinely asynchronously in `mv_queue_worker` and writing structured notifications to `backend/storage/logs/laravel.log`.
  - `sub_orders` also records `status` (`pending_notification` → `notified`) and `notified_at`, allowing the React confirmation screen to reflect real-time worker completion.

---

## 7. Database & Test Environment: Real MySQL 8 for Both App & PHPUnit

- **Chosen**: Docker Compose with MySQL 8.0 and an init script (`docker/mysql/init.sql`) creating both `multi_vendor` (app) and `multi_vendor_test` (PHPUnit).
- **Alternatives Considered**:
  1. *SQLite `:memory:` for PHPUnit while running MySQL in Docker*: Faster, but hides MySQL-specific constraints, decimal casting nuances, and `FOR UPDATE` locking behavior.
- **Why this path**:
  - Running `php artisan test` against `multi_vendor_test` in MySQL 8 gives 100% parity between tests and runtime, while still completing all 15 tests (80 assertions) in ~2 seconds.
  - Host port `3307` is mapped to container `3306` so the stack never collides with a developer's local MySQL instance.
