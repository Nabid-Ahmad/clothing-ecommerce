# DEVELOPMENT ROADMAP — Phased Production Implementation Plan

> **Strategy:** Build from the inside out—solid database & security foundations first, followed by catalog & inventory, storefront commerce, Bangladesh payment/courier integrations, SEO & CMS, analytics & reporting, and final production hardening. Every phase concludes with automated PHPUnit tests and verifiable completion criteria.

---

## Phase 0: Environment Setup & Core Foundations
- **Objectives:** Prepare the local/staging toolchain, MySQL 8 database, Redis (or dev fallback), Tailwind v4 dual-entry Vite build, and baseline project structure.
- **Modules:** Project bootstrap, `laravel/boost` setup (per `AGENTS.md`), base layout shells, Enums, Security Headers middleware, Settings service.
- **Dependencies:** Approval of this planning blueprint + MySQL database credentials.
- **Expected Deliverables:**
  - Composer & npm packages installed (`spatie/laravel-permission`, `intervention/image-laravel`, `alpinejs`, `lucide`, `apexcharts`, `laravel/reverb`, `barryvdh/laravel-dompdf`, `laravel/boost`).
  - Dual Vite entry points (`storefront.css/js` and `admin.css/js`) with Tailwind v4 `@theme` design tokens.
  - Core `settings` table migration + cached `SettingsService`.
  - `Model::preventLazyLoading()` enabled in non-production environments.
- **Testing Requirements:** Environment smoke tests, Vite build check (`npm run build`), `php artisan test` baseline passing.
- **Completion Criteria:** Clean dual-bundle build, MySQL connected, baseline tests green.

---

## Phase 1: Authentication, RBAC, Admin Shell & Audit Infrastructure
- **Objectives:** Establish dual-guard authentication (Admin vs Customer), role-based access control, the premium Admin Panel shell (with Light/Dark mode), and Activity Logs.
- **Modules:** User Roles & Permissions (#25), Activity Logs (#26), Website Settings (#22), Notification Management base (#27).
- **Dependencies:** Phase 0.
- **Expected Deliverables:**
  - Migrations for `users` (extended), `customer_profiles`, `customer_addresses`, RBAC tables, `activity_logs`, `notifications`.
  - Separate `admin` and `web` auth guards + login/register/password reset flows.
  - Starter roles & permissions seeder (`Super Admin`, `Store Manager`, `Order Executive`, `Content & SEO Editor`, `Finance Viewer`).
  - Responsive Admin Panel layout (collapsible sidebar, topbar, dark mode toggle, reusable Blade UI components).
  - Automatic activity logging trait/observer for admin actions.
- **Testing Requirements:** Feature tests for admin guard isolation, unauthorized permission 403 enforcement, role assignment, and activity log recording.
- **Completion Criteria:** Admins can log in at `/admin`, manage staff/roles/settings, and every mutation is logged in `activity_logs`.

---

## Phase 2: Catalog Engine, Variations, Media Gallery & Inventory Ledger
- **Objectives:** Build the complete apparel catalog and auditable inventory system.
- **Modules:** Category Management (#3), Brand Management (#4), Product Attributes (#5), Product Management (#2), Product Variations (#6), Product Image Gallery (#7), Inventory Management (#8), Stock In / Stock Out (#9).
- **Dependencies:** Phase 1.
- **Expected Deliverables:**
  - Migrations for `categories`, `brands`, `attributes`, `attribute_values`, `products`, `category_product`, `product_variants`, `product_variant_attribute_values`, `product_attribute_values`, `product_images`, `product_relations`, `stock_movements`.
  - Variant matrix generator (Size x Color) and bulk variant price/stock editor.
  - Queued `ProcessProductImage` job generating WebP `thumb`, `card`, `detail`, `og` sizes with EXIF stripping and ALT text management.
  - `AdjustStockAction` writing atomic `stock_movements` ledger entries + low-stock alert trigger.
- **Testing Requirements:** Unit & Feature tests for variant SKU uniqueness, stock IN/OUT ledger accuracy, image upload MIME validation, and category tree caching/invalidation.
- **Completion Criteria:** Admin can create simple and variable clothing products with galleries, generate Size/Color SKUs, and manage stock IN/OUT with full audit history.

---

## Phase 3: Storefront Discovery, Cart, Wishlist, Coupons & Guest/Auth Checkout
- **Objectives:** Deliver the complete, fast, mobile-first customer shopping experience from Homepage to Order Confirmation (COD ready).
- **Modules:** Customer Website (Homepage, Shop, Category, Brand, PDP, Search, Cart Drawer/Page, Checkout, Account Dashboard, Order Tracking, Wishlist), Shopping Cart Management (#12), Wishlist Management (#13), Coupon & Discount Management (#16), Customer Management (#11).
- **Dependencies:** Phase 2.
- **Expected Deliverables:**
  - Migrations for `carts`, `cart_items`, `wishlists`, `coupons`, `coupon_usages`, `orders`, `order_items`, `order_status_histories`, `payments`.
  - Storefront Blade templates + Alpine.js Cart Drawer, Variant Picker, Size Guide Modal, and Live Search.
  - `ProductFilterService` supporting category, brand, price range, size, color, in-stock, and sorting.
  - Guest cart persistence + `MergeGuestCartAction` on login.
  - `PlaceOrderAction` with `DB::transaction()` + `lockForUpdate()` stock deduction + coupon limit enforcement + Bangladesh Division/District/Upazila checkout form.
  - Customer Account Dashboard (`/account`) and Public Order Tracker (`/track-order`).
- **Testing Requirements:** Concurrency/transaction tests ensuring stock never goes negative, coupon expiry/per-phone limit tests, guest-to-user cart merge tests, and full checkout feature tests.
- **Completion Criteria:** Both guest and logged-in customers can browse, filter, add variants to cart, apply coupons, place a COD order, and track it.

---

## Phase 4: Order Fulfillment, Bangladesh Payment Gateways & Courier Integrations *(Completed)*
- **Objectives:** Complete back-office order fulfillment and pluggable Bangladesh payment & delivery integrations.
- **Modules:** Order Management (#10), Payment Management (#14), Courier & Delivery Management (#15).
- **Dependencies:** Phase 3.
- **Expected Deliverables:**
  - Migrations for `couriers`, `shipments`, `webhook_logs`.
  - Admin Order Management pipeline (status transitions, manual phone/Facebook order entry, printable BDT PDF invoices & packing slips, cancel/return with automatic stock restock).
  - Pluggable `PaymentGatewayManager` with `COD`, `SSLCommerz`, `bKash`, `Nagad`, and `Rocket` drivers + idempotent signed webhook/IPN handlers (each disabled until merchant sandbox/live credentials are configured).
  - Pluggable `CourierManager` with `Pathao`, `Steadfast`, `RedX`, and `Manual` drivers + shipping zone fee calculator + consignment booking & tracking sync job.
- **Testing Requirements:** Mocked HTTP (`Http::fake()`) integration tests for each payment gateway callback/verification and courier consignment creation, idempotency tests for duplicate webhooks, and order cancellation restock tests.
- **Completion Criteria:** Full order lifecycle works end-to-end; COD and manual delivery work out of the box; all BD payment & courier drivers pass mocked tests and are ready for merchant sandbox credentials.

---

## Phase 5: Content (Blog/Pages/Banners), Reviews & Complete SEO Engine
- **Objectives:** Maximize organic search discoverability, brand storytelling, and storefront social proof.
- **Modules:** Product Reviews (#17), Blog Management (#18), Page Management (#19), Banner & Slider Management (#20), SEO Management (#21).
- **Dependencies:** Phase 3.
- **Expected Deliverables:**
  - Migrations for `reviews`, `blog_categories`, `blog_posts`, `pages`, `banners`, `seo_meta`, `redirects`.
  - Verified-purchase review submission & admin moderation queue (auto-recalculates product `avg_rating`).
  - Blog, CMS Pages (About, Contact, Privacy, Terms, Return Policy), and scheduled Hero/Promo Banners.
  - `SeoMetaResolver`, `SchemaBuilder` (Organization, WebSite, Product, BreadcrumbList, Article JSON-LD), dynamic `/robots.txt`, chunked `/sitemap.xml` generator, automatic 301 redirects on slug change, and Admin SEO Health Auditor.
- **Testing Requirements:** Feature tests verifying SSR `<title>`, canonical URLs, `noindex` on filtered/cart/checkout pages, valid JSON-LD output, 301 redirect loop prevention, and XML sitemap generation.
- **Completion Criteria:** All storefront pages output clean, validated SEO metadata and structured data; admins control banners, blogs, pages, reviews, and redirects without code changes.

---

## Phase 6: First-Party Analytics, Business Reports & Realtime Admin Dashboard
- **Objectives:** Deliver executive visibility into traffic, conversion funnels, profitability, and live operational alerts.
- **Modules:** Dashboard (#1), Visitor Analytics (#23), Sales & Business Reports (#24), Realtime Notifications via Laravel Reverb (#27).
- **Dependencies:** Phase 4 & Phase 5.
- **Expected Deliverables:**
  - Migrations for `analytics_sessions`, `analytics_events`, `analytics_daily_summaries`.
  - `TrackVisitorAnalyticsMiddleware` + queued `RecordAnalyticsEvent` job + scheduled `analytics:aggregate` & `analytics:prune` commands.
  - Admin Dashboard & Analytics views powered by ApexCharts (revenue trends, funnel drop-off, traffic sources, devices, active visitors).
  - Sales, COGS/Profit, Payment Method, Courier Return-Rate, and Coupon ROI reports with CSV/XLSX export.
  - Laravel Reverb realtime broadcasts for new orders, low-stock alerts, and live visitor counter.
- **Testing Requirements:** Feature tests for privacy-safe hashing (asserting raw IP is never stored), bot filtering, funnel conversion math, daily rollup accuracy, and CSV export streaming.
- **Completion Criteria:** Dashboard loads in <200ms using rolled-up data, funnel metrics match order records, and admins receive realtime order/stock alerts.

---

## Phase 7: Security Hardening, Performance Tuning & Production Deployment
- **Objectives:** Validate production readiness, Core Web Vitals, security posture, backups, and deployment automation.
- **Modules:** Cross-cutting QA, Security, Performance, DevOps.
- **Dependencies:** Phases 0–6.
- **Expected Deliverables:**
  - Full PHPUnit regression suite + Laravel Pint code style verification.
  - Query profiling audit (zero N+1 queries, slow query check with `EXPLAIN`).
  - Rate limiting verification across auth, checkout, search, and contact forms.
  - Lighthouse / Core Web Vitals optimization pass (LCP < 2.5s, CLS < 0.1, Accessibility >= 95).
  - Production deployment runbook (Nginx, PHP-FPM 8.4, MySQL 8, Redis, Supervisor for queues + Reverb, Cron scheduler, S3/R2 automated DB backups).
- **Testing Requirements:** End-to-end checkout & admin smoke suite, security header verification, backup/restore dry run.
- **Completion Criteria:** Zero critical/high vulnerabilities, all tests green, staging sign-off complete, ready for live launch.

---

## Essential Clarifying Questions Before Starting Phase 0

Before writing code or installing packages, please confirm these **4 brief business decisions** (we have sensible defaults ready if you prefer to proceed with our recommendations):

1. **Store Brand & Language:** Will the storefront launch in **English only** (standard for premium BD clothing brands) or **Bilingual (English + Bangla)**? *(Recommended: English-first with clean localization-ready Blade strings.)*
2. **Checkout Policy:** Should **Guest Checkout** be enabled by default alongside optional account creation, and do you want an optional **Partial Advance Delivery Fee** rule for Outside-Dhaka COD orders? *(Recommended: Yes to both, configurable in Settings.)*
3. **VAT / Tax Handling:** Are product prices in BDT **tax-inclusive** (standard in BD retail) or **tax-exclusive** (VAT added at checkout)? *(Recommended: Tax-inclusive default, with optional VAT % setting.)*
4. **Local Dev Infrastructure:** Do you want us to configure **MySQL** immediately in `.env` during Phase 0 (and install Redis locally, or use `database` cache/queue driver locally and Redis in production)?

