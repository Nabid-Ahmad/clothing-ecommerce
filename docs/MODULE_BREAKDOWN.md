# MODULE BREAKDOWN — Admin Panel, Product Architecture & Customer Storefront

> Covers all **27 Admin Panel Modules**, **Product Management Strategy**, and the **Customer-Facing Storefront & User Journey**.

---

## Part A: Complete Admin Panel Modules (27 Modules)

### 1. Dashboard
- **Purpose:** Executive real-time command center summarizing store health, revenue, fulfillment bottlenecks, and live traffic.
- **Main Features:** KPI cards (Today/MTD Revenue in BDT, Orders, Conversion Rate, Avg. Order Value, Active Visitors), ApexCharts revenue & order trend graph, order status breakdown donut, recent orders table, low-stock alerts widget, top-selling products widget.
- **Dependencies:** Orders, Payments, Inventory, Analytics, Reverb (optional live updates).
- **Database Tables:** `orders`, `order_items`, `payments`, `product_variants`, `analytics_daily_summaries`, `analytics_sessions`.
- **Admin Actions:** Filter by date range (Today, 7d, 30d, Custom), click through to pending orders or low-stock SKUs, export summary snapshot.

### 2. Product Management
- **Purpose:** Full lifecycle authoring and merchandising of apparel catalog items.
- **Main Features:** Simple & variable product builder, SKU/slug generator, multi-category assignment, brand selector, short & rich descriptions, regular/sale pricing with schedule, cost price (COGS), weight/dimensions, apparel size chart JSON editor, related/upsell/cross-sell picker, status (`draft`, `published`, `archived`), featured toggle, inline SEO tab, duplicate product tool, bulk status/price actions.
- **Dependencies:** Categories, Brands, Attributes, Variations, Image Gallery, Inventory, SEO.
- **Database Tables:** `products`, `category_product`, `product_relations`, `product_attribute_values`, `seo_meta`.
- **Admin Actions:** Create, edit, duplicate, publish/unpublish, archive/restore, bulk update status/category, preview on storefront.

### 3. Category Management
- **Purpose:** Hierarchical catalog taxonomy powering navigation mega menus, shop filtering, and SEO category landing pages.
- **Main Features:** Multi-level parent/child tree (e.g., Men -> Tops -> Polo Shirts), drag-and-drop sort order, category banner/thumbnail + ALT text, featured flag, active toggle, SEO metadata editor.
- **Dependencies:** Media storage, SEO.
- **Database Tables:** `categories`, `category_product`, `seo_meta`.
- **Admin Actions:** Create/edit/delete category, reorder tree, toggle visibility/featured, manage SEO metadata.

### 4. Brand Management
- **Purpose:** Manage fashion labels/brands for filtering, brand pages, and structured data.
- **Main Features:** Brand name, slug, logo upload + ALT text, brand story/description, website URL, featured carousel flag, SEO metadata.
- **Dependencies:** Media storage, SEO.
- **Database Tables:** `brands`, `seo_meta`.
- **Admin Actions:** Create, edit, toggle active/featured, delete (safely nullifies `products.brand_id`), manage SEO.

### 5. Product Attributes
- **Purpose:** Define reusable structured product characteristics (both variation-driving like Size/Color and specification-only like Fabric/Fit/Sleeve).
- **Main Features:** Attribute groups with display modes (`select`, `color_swatch` with hex picker, `text_button`), filterable toggle for storefront sidebar, sort ordering of values (e.g., XS, S, M, L, XL, XXL).
- **Dependencies:** None (core catalog foundation).
- **Database Tables:** `attributes`, `attribute_values`, `product_attribute_values`.
- **Admin Actions:** Create/edit/delete attributes, add/reorder attribute values, assign color hex codes.

### 6. Product Variations (Size, Color, etc.)
- **Purpose:** Manage sellable SKU combinations (e.g., `Navy Blue / L`, `Olive / XL`) with independent pricing, stock, barcode, and weight.
- **Main Features:** One-click variant matrix generator from selected variation attributes, bulk price/stock editor across variants, per-variant SKU/barcode, default variant selector, active/inactive toggle per variant.
- **Dependencies:** Products, Attributes, Inventory.
- **Database Tables:** `product_variants`, `product_variant_attribute_values`.
- **Admin Actions:** Generate combinations, inline edit price/SKU/stock, disable specific out-of-season variants, link color-specific gallery photos.

### 7. Product Image Gallery
- **Purpose:** Centralized multi-image management with responsive WebP optimization and SEO ALT text enforcement.
- **Main Features:** Multi-file drag-and-drop upload with instant client previews, drag-to-reorder sort order, primary image selector, optional assignment to a specific color/variant, ALT text editor per image, automatic background generation of `thumb`, `card`, `detail`, and `og` WebP sizes.
- **Dependencies:** Products, Variations, Queue (`ProcessProductImage`), Storage.
- **Database Tables:** `product_images`.
- **Admin Actions:** Upload, reorder, set primary, attach to variant, edit ALT text, delete (cleans up all generated file variants).

### 8. Inventory Management
- **Purpose:** Real-time visibility and control over stock levels across all simple products and variants.
- **Main Features:** Unified SKU inventory table, filter by Out of Stock / Low Stock / In Stock / Category / Brand, configurable low-stock threshold per product/variant, stock valuation (qty x cost_price), CSV export.
- **Dependencies:** Products, Variations, Notifications.
- **Database Tables:** `products`, `product_variants`, `stock_movements`.
- **Admin Actions:** View stock health, update low-stock thresholds, trigger quick Stock In/Out modal, export inventory sheet.

### 9. Stock In / Stock Out
- **Purpose:** Auditable warehouse stock ledger tracking every unit entering or leaving inventory.
- **Main Features:** Dedicated Stock In (purchase/restock with unit cost & supplier note) and Stock Out (damage, sample, offline sale, manual adjustment) workflows, bulk CSV stock adjustment, full immutable movement history filterable by SKU, type, admin user, and date.
- **Dependencies:** Inventory, Activity Logs.
- **Database Tables:** `stock_movements`, `products`, `product_variants`.
- **Admin Actions:** Record Stock In, record Stock Out / damage, inspect movement audit trail, export ledger.

### 10. Order Management
- **Purpose:** End-to-end order processing, verification, invoicing, and fulfillment workflow.
- **Main Features:** Status pipeline (`pending` -> `confirmed` -> `processing` -> `packed` -> `shipped` -> `out_for_delivery` -> `delivered` | `cancelled` | `returned` | `refunded`), manual order creation (for phone/Facebook orders), printable PDF invoice & packing slip, order timeline with customer-visible vs internal notes, automatic stock restock option on cancel/return.
- **Dependencies:** Customers, Inventory, Payments, Couriers, Notifications.
- **Database Tables:** `orders`, `order_items`, `order_status_histories`.
- **Admin Actions:** Filter/search orders, confirm/advance status, print invoice/label, cancel/refund with stock restore, dispatch to courier, add internal notes.

### 11. Customer Management
- **Purpose:** CRM view of registered and guest buyers, order history, and account controls.
- **Main Features:** Customer directory with lifetime spend (BDT), order count, saved addresses, recent orders, account status (`active`/`banned`), internal admin notes, guest-to-customer lookup by phone number.
- **Dependencies:** Users, Orders.
- **Database Tables:** `users`, `customer_profiles`, `customer_addresses`, `orders`.
- **Admin Actions:** Search by name/phone/email, inspect order & address history, update CRM notes, activate/ban abusive accounts (e.g., repeat fake COD orders).

### 12. Shopping Cart Management
- **Purpose:** Monitor active and abandoned carts to understand drop-off and recover lost revenue.
- **Main Features:** List of active/abandoned carts (item count, BDT value, last updated, customer or guest indicator), cart item breakdown, filter abandoned carts older than X hours, cleanup stale guest carts.
- **Dependencies:** Products, Customers.
- **Database Tables:** `carts`, `cart_items`.
- **Admin Actions:** Inspect abandoned cart contents, export abandoned cart leads (authenticated users), purge expired guest carts.

### 13. Wishlist Management
- **Purpose:** Demand intelligence showing which products customers save most frequently.
- **Main Features:** Top wishlisted products leaderboard (helps restocking & discount planning), per-customer wishlist view in CRM.
- **Dependencies:** Products, Customers.
- **Database Tables:** `wishlists`.
- **Admin Actions:** View most-wishlisted products report, filter by category/stock status.

### 14. Payment Management
- **Purpose:** Track all financial transactions across COD, bKash, Nagad, Rocket, and SSLCommerz.
- **Main Features:** Transaction ledger with gateway, TrxID, amount, status, timestamp, and raw gateway payload inspector; manual COD payment collection recording (marks order paid upon courier settlement); refund logging; gateway configuration panel (sandbox/live mode toggle, encrypted credentials).
- **Dependencies:** Orders, Settings.
- **Database Tables:** `payments`, `orders`, `settings`.
- **Admin Actions:** Verify transaction, record COD settlement/partial payment, mark refunded, configure payment gateway credentials & enable/disable methods.

### 15. Courier and Delivery Management
- **Purpose:** Manage Bangladesh shipping zones/rates and dispatch parcels via Pathao, Steadfast, RedX, or in-house riders.
- **Main Features:** Shipping fee configuration (Inside Dhaka / Sub-Dhaka / Outside Dhaka + free shipping threshold + weight surcharge), one-click consignment booking to active courier API, live tracking number & status sync, bulk parcel dispatch, delivery status history.
- **Dependencies:** Orders, Settings, Queue.
- **Database Tables:** `couriers`, `shipments`, `orders`.
- **Admin Actions:** Configure courier API credentials & rates, create consignment from order, print courier label, sync tracking status, cancel consignment.

### 16. Coupon and Discount Management
- **Purpose:** Run promotional campaigns with strict financial guardrails.
- **Main Features:** Percentage, fixed BDT, and free-shipping coupons; max discount cap; minimum order amount; global & per-customer/phone usage limits; category/product targeting; start/end schedule; redemption log.
- **Dependencies:** Orders, Carts, Products, Categories.
- **Database Tables:** `coupons`, `coupon_usages`.
- **Admin Actions:** Create/edit/deactivate coupon, monitor redemption count & total discount given, expire campaign immediately.

### 17. Product Reviews
- **Purpose:** Moderate customer ratings and reviews to build storefront trust and power rich Google review snippets.
- **Main Features:** Moderation queue (`pending`, `approved`, `rejected`), verified-purchase badge indicator, photo review viewer, official store reply box, automatic recalculation of `products.avg_rating` and `reviews_count`.
- **Dependencies:** Products, Customers, Orders.
- **Database Tables:** `reviews`, `products`.
- **Admin Actions:** Approve, reject, reply publicly, delete spam reviews.

### 18. Blog Management
- **Purpose:** Publish SEO-driven fashion guides, lookbooks, and brand stories for organic search acquisition.
- **Main Features:** Blog categories, rich content editor (HTML-sanitized), featured image + ALT text, draft/scheduled/published workflow, author attribution, per-post SEO & Article JSON-LD metadata.
- **Dependencies:** Media, SEO, Users.
- **Database Tables:** `blog_categories`, `blog_posts`, `seo_meta`.
- **Admin Actions:** Create/edit/schedule/publish/delete posts, manage blog categories, optimize SEO metadata.

### 19. Page Management
- **Purpose:** Manage legal, informational, and landing pages without code deployments.
- **Main Features:** CMS pages for About Us, Contact Us, Privacy Policy, Terms & Conditions, Return & Exchange Policy, Size Guide; template selector; per-page SEO metadata.
- **Dependencies:** SEO.
- **Database Tables:** `pages`, `seo_meta`.
- **Admin Actions:** Create/edit/publish static pages, manage slugs and SEO meta.

### 20. Banner and Slider Management
- **Purpose:** Merchandising control over homepage hero sliders, promo bars, and category campaign banners.
- **Main Features:** Separate desktop & mobile responsive images, ALT text, headline/subtitle/CTA link, placement slot selector, drag-to-reorder, start/end campaign scheduling.
- **Dependencies:** Media, Cache invalidation.
- **Database Tables:** `banners`.
- **Admin Actions:** Create/edit/reorder/schedule/toggle banners by placement.

### 21. SEO Management
- **Purpose:** Centralized technical SEO control panel.
- **Main Features:** Global meta title/description templates, default OG image, `robots.txt` editor, XML sitemap status & manual regeneration trigger, 301/302 redirect manager (with hit counter & CSV import), bulk missing-ALT-text & missing-meta auditor, verification tags (Google Search Console, Bing).
- **Dependencies:** Products, Categories, Brands, Blogs, Pages, Queue.
- **Database Tables:** `seo_meta`, `redirects`, `settings`.
- **Admin Actions:** Edit global SEO defaults, add/edit/delete 301 redirects, edit `robots.txt`, regenerate sitemaps, audit SEO gaps.

### 22. Website Settings
- **Purpose:** Store-wide configuration without touching `.env` or code.
- **Main Features:** Tabbed interface: General (Site name, logo light/dark, favicon, contact phone/email/address, social links), Store & Currency (BDT format, VAT/tax rules, guest checkout toggle, partial COD advance rule), Mail/SMS templates, Maintenance mode toggle, Cache clear utility.
- **Dependencies:** Cache, Storage.
- **Database Tables:** `settings`.
- **Admin Actions:** Update settings per group, upload brand logos, clear application/view cache.

### 23. Visitor Analytics
- **Purpose:** Privacy-friendly first-party traffic, behavior, and e-commerce conversion funnel dashboard.
- **Main Features:** Active visitors (last 5 mins), total & unique visitors, page views, e-commerce funnel (`Product View -> Add to Cart -> Checkout -> Purchase`) with conversion rates, top landing pages, traffic sources/UTM campaigns, device & browser breakdown, date-range comparisons.
- **Dependencies:** Analytics pipeline, Queue.
- **Database Tables:** `analytics_sessions`, `analytics_events`, `analytics_daily_summaries`.
- **Admin Actions:** Filter by date range/source/device, inspect funnel drop-offs, export CSV report.

### 24. Sales and Business Reports
- **Purpose:** Financial and merchandising intelligence for store owners.
- **Main Features:** Revenue & net profit (Revenue - COGS - Discounts) by day/month, sales by category/brand/product, payment method breakdown (COD vs bKash vs SSLCommerz), courier delivery vs return rate report, coupon ROI report, tax/VAT summary, CSV/XLSX export.
- **Dependencies:** Orders, Payments, Inventory, Shipments, Coupons.
- **Database Tables:** `orders`, `order_items`, `payments`, `shipments`, `coupons`.
- **Admin Actions:** Run filtered reports, compare periods, export CSV/XLSX.

### 25. User Roles and Permissions
- **Purpose:** Secure least-privilege access control for admin team members.
- **Main Features:** Admin staff CRUD, role CRUD, grouped permission matrix checkboxes (Catalog, Orders, Inventory, Finance, Content, SEO, Analytics, System), protect Super Admin from self-lockout.
- **Dependencies:** Users, `spatie/laravel-permission`.
- **Database Tables:** `users`, `roles`, `permissions`, `model_has_roles`, `role_has_permissions`.
- **Admin Actions:** Create staff accounts, assign/revoke roles, customize role permissions, deactivate staff.

### 26. Activity Logs
- **Purpose:** Accountability and forensic audit trail of all critical admin operations.
- **Main Features:** Automatic logging of create/update/delete/status-change events on Products, Orders, Inventory, Coupons, Settings, and Roles with before/after JSON diff, actor, IP, and timestamp.
- **Dependencies:** All admin modules.
- **Database Tables:** `activity_logs`.
- **Admin Actions:** Search & filter by admin user, module, action, or date range; inspect field-level diff.

### 27. Notification Management
- **Purpose:** Keep admins informed of operational events and manage customer transactional notifications.
- **Main Features:** Admin topbar notification bell (new order, payment received, low stock, new review pending) with realtime Reverb push + mark-as-read; configurable notification channels (Database, Email, optional SMS gateway for BD order updates).
- **Dependencies:** Orders, Inventory, Reviews, Queue, Reverb.
- **Database Tables:** `notifications`, `settings`.
- **Admin Actions:** View/filter notifications, mark read/all read, toggle alert preferences.

---

## Part B: Product Management Strategy (Simple vs Variable vs Grouped)

### Supported Product Fields
Every product supports all required attributes: Product Name, Master SKU, Slug, Primary Category + Secondary Subcategories/Collections, Brand, Short Description, Full Description, Multiple Images & Gallery (with per-image ALT text & responsive WebP), Regular Price, Sale Price (with optional schedule), Stock Quantity, Product Variations (Size, Color, etc.), Non-variation Attributes (Fabric, Fit, Care), Weight & Dimensions (for courier shipping), Featured flag, Related/Upsell/Cross-sell Products, Status (`draft`, `published`, `archived`), SEO Title, SEO Description, Canonical URL, and Apparel Size Guide.

### Recommendation on Product Types
1. **Simple Product (`simple`):** **INCLUDE.** Essential for one-size apparel accessories (caps, belts, wallets, scarves, gift boxes, perfumes). Stock & price live directly on `products`.
2. **Variable Product (`variable`):** **INCLUDE (Primary default for clothing).** Essential for garments with Size (S, M, L, XL, XXL) and Color variations. Each combination is a `product_variant` with its own SKU, stock, optional price override, and optional color-linked gallery image.
3. **Grouped Product (`grouped`):** **DEFER / OMIT FROM CORE MVP.** In single-vendor clothing e-commerce, true "grouped products" (a parent container listing multiple independent child products on one page) add substantial UI/cart/SEO complexity while rarely being needed. Instead:
   - Use **Related / "Complete the Look" Cross-Sell Products** (`product_relations`) for outfit pairing (e.g., Panjabi + Pajama + Koti).
   - If fixed outfit bundles (e.g., "3-Pack T-Shirt Combo") are needed, they work cleanly as a **Simple** or **Variable** product (Size: M/L/XL) with combo pricing.

---

## Part C: Customer-Facing Website & End-to-End User Journey

### Complete Storefront Pages
1. **Homepage (`/`):** Hero slider, trust strip (Authentic Apparel, Fast BD Delivery, Easy Exchange, COD Available), featured categories grid, New Arrivals, Best Sellers, promotional lookbook banner, Featured Brands strip, recent blog stories, newsletter signup.
2. **Shop Page (`/shop`):** Full catalog grid with advanced sidebar/drawer filtering (Category, Brand, Price slider, Size buttons, Color swatches, In-Stock toggle), active filter chips, sorting (Newest, Price Low-High, Price High-Low, Best Selling, Top Rated), SEO-friendly pagination.
3. **Category & Subcategory Pages (`/category/{slug}`):** Category hero/banner, subcategory pills, filtered product grid, collapsible SEO description block.
4. **Brand Pages (`/brand/{slug}`):** Brand header/logo/story + brand product grid with full filters.
5. **Product Details Page (`/product/{slug}`):** High-res image gallery with zoom & color-synced thumbnails, breadcrumbs, title/brand/SKU/rating summary, BDT price + discount badge, interactive Color swatches & Size buttons (disabling out-of-stock combos), Size Guide modal, live stock indicator, quantity stepper, Add to Cart + Buy Now + Wishlist buttons, delivery estimate (Dhaka / Outside Dhaka), tabbed Description / Specifications / Shipping & Returns / Verified Reviews, Related Products carousel.
6. **Search Results (`/search?q=...`):** Instant Alpine.js live search dropdown in header + full search results page with filters and "no results" fallback suggestions.
7. **Shopping Cart (`/cart` + Slide-Over Cart Drawer):** Instant slide-over drawer on Add to Cart + dedicated `/cart` page with quantity updates, item removal, coupon code box, free-shipping progress bar, and Proceed to Checkout CTA.
8. **Checkout (`/checkout`):** Streamlined single-page checkout supporting **Guest Checkout** & **Logged-in saved addresses**; Bangladesh Division -> District -> Upazila cascading selector; live shipping fee calculation; Payment method cards (COD, bKash, Nagad, Rocket, SSLCommerz — showing only enabled/configured methods); order summary; atomic order placement.
9. **Customer Auth (`/register`, `/login`, `/forgot-password`):** Clean minimal auth with automatic guest cart merge upon login/registration.
10. **Customer Dashboard (`/account`):** Profile & password management, Saved Addresses book, Order History with status badges & printable invoices, Order Detail view, Wishlist grid, My Reviews.
11. **Order Tracking (`/track-order`):** Public self-service lookup via Order Number + Phone Number showing visual step progress bar and courier tracking link.
12. **Blog (`/blog`, `/blog/{slug}`):** Editorial grid, category filters, clean reading typography, related products embedded in articles.
13. **Static & Trust Pages:** Contact Page (form with rate limiting + store map/phone/WhatsApp), About Page, Privacy Policy, Terms & Conditions, Return & Exchange Policy.

### End-to-End Customer User Journey
```text
1. Discovery (Organic Google Search / Social Ad / Direct)
   -> Lands on Homepage, Category, Blog, or Product Detail Page (SSR HTML, fast LCP)
   -> Privacy-safe analytics logs `page_view` + UTM/referrer source

2. Exploration & Evaluation
   -> Uses Mega Menu, Live Search, or Shop Filters (Size, Color, Price, Brand)
   -> Opens Product Detail Page (`product_view` logged)
   -> Inspects gallery, selects Color & Size, checks Size Guide & Verified Reviews

3. Purchase Intent
   -> Clicks "Add to Cart" (`add_to_cart` logged) -> Slide-over Cart Drawer opens
   -> Optionally applies Coupon code or adds another item to reach Free Shipping threshold

4. Conversion (Checkout)
   -> Clicks "Checkout" (`begin_checkout` logged)
   -> Enters Name, BD Phone, Division/District/Upazila, Street Address (or selects saved address)
   -> Reviews auto-calculated shipping fee, selects Payment Method (COD or Online Gateway)
   -> Submits Order -> `PlaceOrderAction` runs atomic DB transaction with stock locking
   -> If Online Payment: redirects to bKash/Nagad/SSLCommerz -> verified via callback/IPN
   -> If COD: immediately confirms receipt -> redirects to Order Confirmation page (`purchase` logged)

5. Post-Purchase & Retention
   -> Receives Order Confirmation Email (and optional SMS) with Order Number
   -> Admin receives instant notification -> confirms order -> dispatches via Pathao/Steadfast/RedX
   -> Customer tracks delivery via `/track-order` or `/account/orders`
   -> After delivery, customer receives review invite -> submits Verified Purchase Review
```


---

## Phase 4 Implementation Status (Modules #10, #14, #15)
- **Order Management (#10):** Implemented with KPI overview (Total, Pending, Processing, Delivered, Cancelled, Payment Summary), advanced filters, bulk status transitions, state-machine enforcement (`OrderStatus::allowedTransitions()`), immutable timeline, printable invoices, and customer online cancellation + delivered-order return requests.
- **Payment Management (#14):** Implemented with transaction ledger, gateway readiness badges, manual verification, failure/refund handling, and signature-verified webhooks.
- **Courier & Delivery Management (#15):** Implemented with encrypted provider configuration, shipment creation, tracking URLs, failure reason capture, return shipments, and API logs.
