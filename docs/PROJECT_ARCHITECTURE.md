# PROJECT ARCHITECTURE — Single-Vendor Clothing E-Commerce Platform

> **Status:** Planning Phase Blueprint (No application code or packages modified)
> **Domain:** Single-Vendor Clothing & Apparel E-Commerce (Bangladesh Market Primary, International-Grade Engineering)
> **Framework Baseline:** Inspected live environment — Laravel `^13.17`, PHP `8.4.27`, Node `22.23.5`, Tailwind CSS `^4.0.0`, Vite `^8.0.0`, PHPUnit `^12.5.12`

---

## 1. Existing Environment Audit

Before assuming versions or infrastructure, the workspace at `/home/smartdev/Documents/clothing-ecommerce` was inspected:

| Component | Detected State | Notes & Planning Implications |
| :--- | :--- | :--- |
| **PHP** | `8.4.27` (CLI, NTS, Zend OPcache) | Full PHP 8.4 support (property hooks, asymmetric visibility, typed constants, enums). |
| **Composer** | `2.7.1` | Functional; emits minor PHP 8.4 `E_STRICT` deprecation notice (recommend upgrading Composer to 2.8+ during setup). |
| **Laravel** | `laravel/framework ^13.17` | Modern Laravel 13 skeleton (`bootstrap/app.php` routing/middleware/exceptions, no legacy `Http/Kernel.php`). |
| **PHPUnit** | `^12.5.12` | Ready for Feature & Unit test suites. |
| **Node / npm** | `v22.23.5` / `10.9.9` | Supports Vite 8 and Tailwind CSS v4 cleanly. |
| **Frontend Build** | Vite `^8.0.0`, `laravel-vite-plugin ^3.1`, `@tailwindcss/vite ^4.0.0`, `tailwindcss ^4.0.0` | CSS-first Tailwind v4 (`@import "tailwindcss";` and `@theme` tokens—no legacy `tailwind.config.js` required). |
| **PHP Extensions** | `pdo_mysql`, `gd`, `intl`, `bcmath`, `exif`, `fileinfo`, `mbstring`, `openssl`, `pcntl`, `sodium`, `zip`, `Zend OPcache` | All core Laravel, MySQL, currency math (`bcmath`), and image processing (`gd` + `exif`) extensions are present. |
| **Database Binary** | `/usr/bin/mysql` available; `.env.example` defaults to `sqlite` | Production & local dev will target **MySQL 8.0+** (`utf8mb4_unicode_ci`). |
| **Redis** | `redis-cli` and `phpredis` **not currently installed** locally | Use `CACHE_STORE` / `QUEUE_CONNECTION` abstraction so local dev can run on `database` or Redis once installed; production **requires Redis** (`phpredis` or `predis/predis`). |
| **Existing Migrations** | Default Laravel `users`, `cache`, `jobs` tables only | Clean slate for domain schema design. |

### Planned Packages (To Be Installed Only After Phase Approval)

**Backend (Composer):**
- `spatie/laravel-permission` — Role & permission management (RBAC) for admin staff.
- `intervention/image-laravel` (using installed `gd` driver, or `imagick` in production) — Responsive image resizing, WebP conversion, and thumbnail generation.
- `laravel/reverb` — First-party WebSocket server for realtime admin notifications (new orders, low stock, active visitors) where enabled.
- `laravel/sanctum` — Lightweight token/SPA auth for future mobile app or headless integrations.
- `barryvdh/laravel-dompdf` (or `spatie/laravel-pdf`) — Printable BDT VAT/order invoices and courier shipping labels.
- `maatwebsite/excel` (or `openspout/openspout`) — Streaming CSV/XLSX exports for orders, inventory, and financial reports.
- `laravel/boost` (dev) — Per workspace `AGENTS.md` guidelines, install during implementation setup.

**Frontend (npm):**
- `alpinejs` + `@alpinejs/collapse` + `@alpinejs/focus` + `@alpinejs/persist` — Lightweight reactive UI (cart drawer, variant picker, mega menu, dark mode, modals, image gallery).
- `lucide` — Crisp, tree-shakable SVG icon set for storefront and admin.
- `apexcharts` — Interactive revenue, order funnel, and visitor analytics charts (admin-only bundle).

---

## 2. Architectural Philosophy & Application Structure

The system uses a **Modular Monolith** built on clean, idiomatic Laravel 13 conventions. We avoid over-engineered DDD/CQRS layers while keeping business logic strictly out of controllers and Blade templates.

### Layered Flow
```text
HTTP Request
  -> Middleware (Security Headers, Redirects, Analytics, Auth/RBAC, Rate Limit)
  -> FormRequest (Input Validation & Authorization)
  -> Controller (Thin HTTP orchestration: delegates to Service/Action, returns View/Redirect/JSON)
  -> Service / Action Class (Transactional business logic, stock locking, gateway calls)
  -> Eloquent Models & Query Scopes (Data access, relationships, casts, Value Objects/Enums)
  -> Events -> Queued Listeners / Jobs (Emails, SMS, Analytics rollups, Sitemap rebuild, Reverb broadcasts)
  -> Blade Views + View Composers + Blade Components (Server-Side Rendered HTML for SEO & speed)
```

### Directory Organization

```text
app/
├── Actions/                    # Single-responsibility atomic operations
│   ├── Cart/                   # AddToCartAction, MergeGuestCartAction, ApplyCouponAction
│   ├── Checkout/               # PlaceOrderAction, CalculateShippingAction
│   └── Inventory/              # AdjustStockAction, ReserveStockAction, ReleaseStockAction
├── Console/Commands/           # SitemapGenerate, AnalyticsAggregate, AbandonedCartCleanup
├── Data/                       # Lightweight readonly DTOs (PHP 8.4) for Checkout, Shipping, Payment
├── Enums/                      # OrderStatus, PaymentStatus, PaymentMethod, ProductType, StockMovementType, UserType
├── Events/                     # OrderPlaced, OrderStatusChanged, LowStockDetected, PaymentVerified
├── Http/
│   ├── Controllers/
│   │   ├── Storefront/         # HomeController, ShopController, ProductController, CartController, CheckoutController, Account/...
│   │   ├── Admin/              # DashboardController, ProductController, OrderController, InventoryController, SeoController...
│   │   ├── Webhooks/           # BkashWebhookController, SslcommerzCallbackController, CourierWebhookController
│   │   └── Api/V1/             # Future-ready JSON API controllers (catalog, cart, orders, tracking)
│   ├── Middleware/             # EnsureAdminAccess, HandleSeoRedirects, TrackVisitorAnalytics, SecurityHeaders
│   └── Requests/
│       ├── Storefront/
│       └── Admin/
├── Jobs/                       # ProcessProductImage, RecordAnalyticsEvent, SendOrderNotification, SyncCourierStatus
├── Listeners/                  # UpdateInventoryOnOrder, BroadcastNewOrder, InvalidateCatalogCache
├── Models/                     # Clean Eloquent models with Scopes, Casts, and Relationships
├── Policies/                   # OrderPolicy, ProductPolicy, ReviewPolicy, CustomerAddressPolicy
├── Services/
│   ├── Payments/               # PaymentGatewayInterface + Cod, Bkash, Nagad, Rocket, Sslcommerz drivers
│   ├── Couriers/               # CourierServiceInterface + Pathao, Steadfast, RedX drivers
│   ├── Seo/                    # SeoMetaResolver, SchemaBuilder (JSON-LD), SitemapGenerator
│   ├── Analytics/              # VisitorTracker, AnalyticsReportService
│   ├── Catalog/                # ProductFilterService, PriceCalculator, VariantMatrixService
│   └── Media/                  # ImageProcessingService (WebP, responsive sizes, sanitization)
└── View/
    ├── Components/             # Reusable Blade components (Storefront & Admin UI primitives)
    └── Composers/              # MegaMenuComposer, CartSummaryComposer, StoreSettingsComposer
```

---

## 3. Frontend & Admin Panel Organization

Both the Storefront and Admin Panel are **server-rendered with Laravel Blade**, styled with **Tailwind CSS v4**, and enhanced with **Alpine.js**—eliminating SPA SEO issues while delivering smooth, modern interactivity.

### Separate Vite Entry Points (`vite.config.js`)
To keep customer storefront bundles ultra-light for Core Web Vitals, Admin-only libraries (ApexCharts, rich-text editors, drag-and-drop gallery sorters) are strictly split into a separate entry point:
- `resources/css/storefront.css` & `resources/js/storefront.js` — Tailwind v4, Alpine.js, Lucide (subset/SVG components).
- `resources/css/admin.css` & `resources/js/admin.js` — Tailwind v4 (with dark mode tokens), Alpine.js, ApexCharts, Lucide.

### Blade View Hierarchy
```text
resources/views/
├── layouts/
│   ├── storefront.blade.php    # Full SEO <head>, JSON-LD stack, Header, Mega Menu, Cart Drawer, Footer
│   ├── admin.blade.php         # Collapsible Sidebar, Topbar, Breadcrumbs, Dark Mode, Toast Notifications
│   └── auth.blade.php          # Clean minimal auth layout (Customer & Admin login)
├── components/
│   ├── ui/                     # Shared primitives: button, badge, modal, drawer, alert, input, pagination
│   ├── storefront/             # product-card, price-display, variant-selector, breadcrumb, rating-stars
│   └── admin/                  # stat-card, data-table, filter-bar, image-uploader, status-badge
├── storefront/                 # home, shop, category, brand, product, cart, checkout, account/*, blog/*, pages/*
└── admin/                      # dashboard, products/*, orders/*, inventory/*, seo/*, analytics/*, settings/*
```

---

## 4. Route Organization

Routes are split into dedicated files registered in `bootstrap/app.php` for clarity and clean middleware boundaries:

| Route File | Prefix / Domain | Middleware Group | Purpose |
| :--- | :--- | :--- | :--- |
| `routes/web.php` | `/` | `web`, `seo.redirects`, `analytics.track` | Storefront pages, SEO sitemap (`/sitemap.xml`), `robots.txt`, customer account, cart, checkout |
| `routes/admin.php` | `/admin` (configurable via `ADMIN_PREFIX`) | `web`, `auth:admin`, `admin.active`, `admin.audit` | All 27 admin management modules |
| `routes/webhooks.php` | `/webhooks` | `api` (CSRF-exempt, signature-verified) | Payment gateway IPN/callbacks (SSLCommerz, bKash, Nagad) & courier status webhooks |
| `routes/api.php` | `/api/v1` | `api`, `throttle:api` | Future mobile app / third-party ERP / storefront AJAX endpoints (live search, cart drawer, variant availability) |

### Key SEO-Friendly Storefront URL Structure
- `/` — Homepage
- `/shop` — Full catalog with clean query filters (`?category=...&size=L&color=black&sort=newest`)
- `/category/{slug}` & `/category/{parent}/{child}` — Category & subcategory archives
- `/brand/{slug}` — Brand archive
- `/product/{slug}` — Product detail page (canonical, flat slug for maximum SEO stability even if category changes)
- `/blog` & `/blog/{slug}` — Content marketing / fashion lookbooks
- `/pages/{slug}` (or root-level `/about`, `/contact`, `/privacy-policy`, `/terms-and-conditions`) — Static CMS pages
- `/track-order` — Public order tracking by Order Number + Phone/Email

---

## 5. Middleware Strategy

1. **`SecurityHeadersMiddleware`** (global web): Sets `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy`, and Content-Security-Policy (CSP) headers.
2. **`HandleSeoRedirectsMiddleware`** (storefront): Checks incoming GET paths against cached `redirects` table (Redis/cache map) and serves 301/302 redirects before hitting 404s.
3. **`TrackVisitorAnalyticsMiddleware`** (storefront): Excludes bots, admin routes, asset requests, and prefetch headers; assigns privacy-safe daily visitor hash + session ID and dispatches an async `RecordAnalyticsEvent` job so page response time is unaffected.
4. **`EnsureAdminAccess`** (admin): Verifies authenticated user has `is_admin` / admin role and `status === 'active'`.
5. **`ThrottleRequests`** (rate limiting):
   - Login / OTP / Password Reset: `5 attempts / minute` per IP + identifier.
   - Checkout / Order Submission: `10 requests / minute` per session/IP.
   - Search / AJAX endpoints: `60 requests / minute`.
   - Webhooks: Signature/IP verification + generous burst limit.

---

## 6. Service & Repository Strategy

**Pragmatic Laravel Approach:**
- **Do NOT create blanket repositories** for every Eloquent model—Eloquent already implements Active Record cleanly, and unnecessary repository wrappers add boilerplate without value.
- **Use Services & Action Classes** wherever business rules span multiple models, external APIs, or database transactions:
  - `PlaceOrderAction`: Validates cart & coupon, locks product/variant stock rows (`lockForUpdate()`), creates `orders` + `order_items`, deducts stock via `stock_movements`, records initial `payments` row, clears cart, dispatches `OrderPlaced` event—all inside `DB::transaction()`.
  - `PaymentGatewayManager` (Strategy Pattern): Resolves `cod`, `bkash`, `nagad`, `rocket`, or `sslcommerz` driver behind a unified `PaymentGatewayInterface` (`initiate()`, `verify()`, `refund()`, `handleWebhook()`).
  - `CourierManager` (Strategy Pattern): Resolves `pathao`, `steadfast`, or `redx` behind `CourierServiceInterface` (`calculateRate()`, `createConsignment()`, `trackConsignment()`, `cancelConsignment()`).
  - `ProductFilterService`: Builds indexed, safe Eloquent queries for storefront filtering (price range, category tree, brand, attributes/sizes/colors, in-stock, sorting) with zero SQL injection risk.
  - `SeoMetaResolver`: Resolves entity-specific SEO metadata with automatic template fallbacks (e.g., `{product_name} | {brand} | {site_name}`).

---

## 7. Authentication & Authorization

### Dual-Context Identity Design
- **Single `users` table** (or clearly separated `users` with `type` enum: `admin` | `customer`) vs separate tables:
  - **Recommended:** Keep a unified `users` table for authentication simplicity (Laravel Breeze/Fortify/Sanctum compatibility) with a `user_type` enum (`admin`, `customer`), paired with a dedicated `customer_profiles` table for customer-specific attributes (loyalty metrics, default addresses, marketing consent, phone verification) and `spatie/laravel-permission` roles exclusively for `admin` users.
  - **Dedicated Auth Guards:** Configure separate `web` (customer) and `admin` guards in `config/auth.php` with distinct session keys and login routes (`/login` vs `/admin/login`), preventing session bleed and allowing an admin to test the storefront as a customer in the same browser.
- **Guest Checkout Support:** Customers can browse, add to cart, apply coupons, and place orders without registering. Guest orders are linked by phone/email and can be claimed if the user later registers with the same verified email/phone.
- **RBAC (Admin Panel):** Granular permissions (`products.view`, `products.create`, `products.edit`, `products.delete`, `orders.manage`, `inventory.adjust`, `finance.view`, `seo.manage`, `settings.edit`, `roles.manage`) grouped into starter roles:
  - `Super Admin` (full access)
  - `Store Manager` (catalog, orders, inventory, coupons, customers)
  - `Order & Fulfillment Executive` (orders, couriers, stock out)
  - `Content & SEO Editor` (blogs, pages, banners, SEO, reviews)
  - `Finance & Reports Viewer` (payments, sales reports, read-only orders)

---

## 8. File & Image Storage Strategy

- **Storage Abstraction:** Laravel Filesystem (`config/filesystems.php`) targeting `public` disk locally (`storage/app/public` symlinked) and **S3-compatible Object Storage + CDN** (Cloudflare R2 / AWS S3 + CloudFront) in production.
- **Upload Security:**
  - Validate real MIME type via `fileinfo` (`image/jpeg`, `image/png`, `image/webp`, `image/avif`) and file size limits (e.g., max 5MB per product image).
  - Never trust client filenames; store under randomized UUID/ULID paths organized by date/entity (`products/{product_id}/{ulid}.webp`).
  - Re-encode uploaded images through `Intervention Image` to strip EXIF metadata and neutralize polyglot/script payloads.
- **Responsive Image Pipeline (Queued Job `ProcessProductImage`):**
  - On upload, generate optimized WebP variants (and JPEG fallback if needed):
    - `thumb` (200x250 — cart/admin thumbnails, 4:5 apparel aspect ratio)
    - `card` (600x750 — product grid cards)
    - `detail` (1200x1500 — PDP zoom gallery)
    - `og` (1200x630 — social sharing)
  - Store `width`, `height`, `alt_text`, and `variants` JSON in `product_images` so Blade can render exact `width`/`height` attributes (zero Cumulative Layout Shift) and `srcset`/`sizes`.

---

## 9. API Requirements for Future Integrations

Even though Phase 1–6 is Blade SSR, the architecture stays **API-ready**:
- Versioned `/api/v1` route namespace with Laravel Sanctum authentication.
- JSON API Resources (`ProductResource`, `OrderResource`, `CartResource`) sharing the exact same Services/Actions as web controllers.
- Storefront AJAX endpoints (cart drawer add/update/remove, live search autocomplete, coupon check, district/upazila selector) return clean JSON and work seamlessly with Alpine.js.
- Webhook endpoints for payment gateways and couriers are idempotent (keyed by gateway transaction ID) and logged in `webhook_logs` for replay/debugging.

---

## 10. Caching, Queue & Realtime Architecture

### Caching Strategy (Redis in Production)
| Data | Cache Key / Tag | TTL | Invalidation Strategy |
| :--- | :--- | :--- | :--- |
| Website Settings | `settings:all` | 24h | Model Observer on `Setting` save |
| Mega Menu / Category Tree | `catalog:category_tree` | 6h | Observer on `Category` create/update/delete |
| Homepage Sections & Banners | `storefront:home` | 15m | Observer on `Banner`, featured `Product` |
| 301 Redirect Map | `seo:redirects` | 1h | Observer on `Redirect` |
| Active Visitors Counter | Redis Sorted Set (`analytics:active_visitors`) | 5m sliding window | Auto-pruned by score (timestamp) |
| Product Detail Page Data | `product:slug:{slug}` | 10m | Observer on `Product`, `ProductVariant`, `Review` |

*Note: Never cache personalized data (cart, checkout, account, CSRF tokens) in shared page caches.*

### Queue Architecture (Laravel Queue + Redis + Supervisor)
Dedicated named queues prevent slow tasks from blocking urgent order notifications:
- `high`: Order confirmation emails/SMS, payment verification webhooks, low-stock alerts.
- `default`: Image resizing/WebP conversion, courier consignment creation, cache warming.
- `low`: Analytics event ingestion, daily report rollups, XML sitemap regeneration.

### Realtime (Laravel Reverb — Selective & Purposeful)
Reverb is used strictly where realtime adds operational value (Admin Panel only, avoiding WebSocket overhead on public storefront visitors):
- Instant Admin Notification toast + badge update when a **new order** is placed.
- Live **active visitor count** on Admin Dashboard.
- **Low-stock alert** broadcast when a variant crosses its reorder threshold.

---

## 11. Bangladesh E-Commerce Integration Architecture

All local payment and courier integrations are designed as **pluggable, environment-configured drivers** (never assumed active until merchant credentials are configured and tested in sandbox/live mode):

### Currency & Localization
- Primary currency: **BDT (৳)**, stored as `DECIMAL(12,2)` (exact arithmetic via `bcmath` where needed, zero float rounding errors).
- Bangladesh phone validation (`/^(\+880|880|0)?1[3-9]\d{8}$/`, normalized to `01XXXXXXXXX`).
- Address hierarchy: **Division -> District -> Upazila/Thana -> Area/Street** (essential for Dhaka Metro vs Outside Dhaka delivery fees and courier zone mapping).

### Payment Gateways (`PaymentGatewayInterface`)
1. **Cash on Delivery (COD):** Built-in default; supports optional partial advance delivery fee rule (common in BD clothing e-commerce to reduce fake orders) and COD fee surcharge.
2. **SSLCommerz:** Hosted checkout redirect + IPN webhook + Server-to-Server Order Validation API.
3. **bKash (Tokenized Checkout):** OAuth grant token (cached), create payment, execute payment, query/refund API.
4. **Nagad:** Merchant API initialization, challenge/encryption handshake, callback verification.
5. **Rocket (DBBL):** Gateway integration via SSLCommerz or direct manual/merchant verification flow depending on merchant account type.

### Courier Integrations (`CourierServiceInterface`)
1. **Pathao Courier:** OAuth token, city/zone/area sync, price plan calculation, parcel creation, webhook status sync.
2. **Steadfast Courier:** API Key/Secret auth, single/bulk consignment creation, tracking code & delivery status polling/webhook.
3. **RedX:** Bearer token auth, area lookup, parcel creation, tracking timeline sync.
4. **Manual / In-House Delivery:** Built-in fallback for local Dhaka riders.

---

## 12. Security, Performance & Deployment Architecture

### Security Checklist
- **CSRF:** Laravel `VerifyCsrfToken` on all state-changing web routes; webhooks verified via HMAC signatures / IPN server validation.
- **XSS:** Strict Blade `{{ }}` escaping everywhere; sanitized HTML allowlist (e.g., `HTMLPurifier` / `mews/purifier`) for rich product/blog descriptions.
- **SQL Injection:** 100% Eloquent ORM / Parameterized Query Builder; strict allowlists for dynamic `ORDER BY` sort columns.
- **Passwords:** Bcrypt (cost 12) or Argon2id (`PASSWORD_ARGON2ID`), password confirmation for sensitive admin actions, optional 2FA for Super Admins.
- **Transactions & Concurrency:** `DB::transaction()` + pessimistic row locking (`SELECT ... FOR UPDATE`) during checkout stock deduction and coupon usage increment to prevent overselling under concurrent traffic.

### Production Deployment Architecture
```text
Internet -> Cloudflare (DNS, WAF, DDoS, SSL, Static Asset CDN)
         -> Nginx (Reverse Proxy, HTTP/2, Gzip/Brotli, TLS termination)
         -> PHP-FPM 8.4 (Laravel 13 App, OPcache + JIT enabled)
         -> Services:
            ├── MySQL 8.0+ (Primary DB + automated daily encrypted backups to S3/R2)
            ├── Redis 7+ (Cache, Sessions, Queues, Rate Limiting, Active Visitors)
            ├── Supervisor (Laravel Queue Workers: high, default, low + Laravel Reverb daemon)
            └── Cron (`php artisan schedule:run` every minute)
```

### Backup & Disaster Recovery
- Automated daily logical backups (`mysqldump --single-transaction`) + weekly full backups encrypted and shipped off-server (S3/R2) with 30-day retention.
- Zero-downtime deployments using atomic symlink switches (`php artisan config:cache`, `route:cache`, `view:cache`, `event:cache`, `queue:restart`).


---

## Phase 4 Implementation Notes (Verified)
- **Payments:** Implemented via `PaymentGatewayInterface`, `ConfigurableGatewayDriver`, `PaymentGatewayManager`, `PaymentService`, and `POST /webhooks/payments/{provider}` (HMAC-SHA256 verified, idempotent, logged in `webhook_logs`). COD & Manual Bank Transfer are active locally; bKash, Nagad, Rocket, and SSLCommerz remain inactive until merchant credentials & webhook secrets are set in `.env`.
- **Couriers:** Implemented via `CourierDriverInterface`, `ManualCourierDriver`, `HttpCourierDriver` (`pathao`, `steadfast`, `redx`), `CourierManager`, and `ShipmentService` with `idempotency_key` and `courier_api_logs`. Manual delivery is active locally; Pathao, Steadfast, and RedX are verified via `Http::fake()` tests and remain inactive until configured in `/admin/couriers`.
