# DATABASE DESIGN — MySQL 8.0+ Blueprint

> **Engine:** InnoDB (all tables) | **Charset:** `utf8mb4` | **Collation:** `utf8mb4_unicode_ci`
> **Money Precision:** `DECIMAL(12,2)` (BDT) | **IDs:** `BIGINT UNSIGNED AUTO_INCREMENT` (with public `ULID`/`UUID` or formatted codes where exposed externally, e.g., `ORD-20261213-XXXX`)

---

## 1. Entity Relationship Overview

```mermaid
erDiagram
    users ||--o| customer_profiles : has
    users ||--o{ customer_addresses : has
    users ||--o{ orders : places
    users ||--o{ reviews : writes
    users ||--o{ wishlists : saves
    users ||--o{ activity_logs : performs

    categories ||--o{ categories : parent_of
    categories ||--o{ products : categorizes
    brands ||--o{ products : manufactures

    products ||--o{ product_images : has
    products ||--o{ product_variants : has
    products ||--o{ product_attribute_values : tagged_with
    products ||--o{ product_relations : relates_to
    products ||--o{ reviews : receives

    attributes ||--o{ attribute_values : defines
    product_variants }o--o{ attribute_values : composed_of
    product_variants ||--o{ stock_movements : tracks

    carts ||--o{ cart_items : contains
    orders ||--o{ order_items : contains
    orders ||--o{ payments : paid_by
    orders ||--o{ shipments : fulfilled_by
    orders ||--o{ order_status_histories : logs
    coupons ||--o{ coupon_usages : redeemed_in
```

---

## 2. Core Design Guarantees

1. **Stock Consistency & Concurrency:**
   - Authoritative stock lives on `product_variants.stock_quantity` (for variable products) and `products.stock_quantity` (for simple products).
   - Every stock change (order placement, cancellation, restock, manual adjustment, return) writes an immutable audit row to `stock_movements` inside the same `DB::transaction()`.
   - Checkout acquires row-level locks (`SELECT ... FOR UPDATE`) ordered by `id ASC` to eliminate deadlocks and prevent negative stock under concurrent checkouts.
2. **Order Immutability (Snapshot Pattern):**
   - `order_items` snapshots `product_name`, `variant_name`, `sku`, `unit_price`, `cost_price`, and `tax_amount` at purchase time. Editing or deleting a product later never corrupts historical orders or accounting reports.
   - `orders` snapshots shipping & billing addresses as JSON + structured columns so updating a customer address never alters past invoices.
3. **Cart Persistence (Guest + Authenticated):**
   - `carts` supports both `user_id` (nullable) and `session_token` (nullable, indexed). On customer login, `MergeGuestCartAction` atomically merges guest cart items into the user's cart (respecting max available stock).
4. **Soft Deletes vs Hard Deletes:**
   - Business-critical entities (`users`, `products`, `product_variants`, `categories`, `brands`, `orders`, `coupons`, `blog_posts`, `pages`) use `deleted_at` (`softDeletes`) to preserve referential integrity and historical analytics.

---

## 3. Complete Table Specifications

### 3.1 Users, Authentication & RBAC

#### `users`
| Column | Type | Constraints / Indexes | Notes |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | |
| `name` | `VARCHAR(150)` | NOT NULL | |
| `email` | `VARCHAR(191)` | UNIQUE, NULLABLE | Nullable if phone-only registration is enabled |
| `phone` | `VARCHAR(20)` | UNIQUE, NULLABLE, INDEX | Normalized BD format `01XXXXXXXXX` |
| `password` | `VARCHAR(255)` | NOT NULL | Bcrypt/Argon2id hash |
| `user_type` | `ENUM('admin','customer')` | NOT NULL, DEFAULT `'customer'`, INDEX | Guard boundary |
| `status` | `ENUM('active','inactive','banned')` | NOT NULL, DEFAULT `'active'`, INDEX | |
| `avatar_path` | `VARCHAR(255)` | NULLABLE | |
| `email_verified_at` | `TIMESTAMP` | NULLABLE | |
| `phone_verified_at` | `TIMESTAMP` | NULLABLE | |
| `last_login_at` | `TIMESTAMP` | NULLABLE | |
| `remember_token` | `VARCHAR(100)` | NULLABLE | |
| `created_at` / `updated_at` / `deleted_at` | `TIMESTAMP` | NULLABLE | Soft deletes |

#### `customer_profiles`
| Column | Type | Constraints / Indexes | Notes |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | |
| `user_id` | `BIGINT UNSIGNED` | UNIQUE, FK -> `users.id` (CASCADE) | 1:1 with customer user |
| `date_of_birth` | `DATE` | NULLABLE | Optional |
| `gender` | `ENUM('male','female','other')` | NULLABLE | Optional apparel personalization |
| `marketing_opt_in` | `BOOLEAN` | NOT NULL, DEFAULT `0` | |
| `total_orders_count` | `INT UNSIGNED` | NOT NULL, DEFAULT `0` | Denormalized summary |
| `total_spent` | `DECIMAL(14,2)` | NOT NULL, DEFAULT `0.00` | Denormalized LTV (BDT) |
| `notes` | `TEXT` | NULLABLE | Internal admin CRM notes |
| `created_at` / `updated_at` | `TIMESTAMP` | NULLABLE | |

#### `customer_addresses`
| Column | Type | Constraints / Indexes | Notes |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | |
| `user_id` | `BIGINT UNSIGNED` | FK -> `users.id` (CASCADE), INDEX | |
| `label` | `VARCHAR(50)` | NOT NULL, DEFAULT `'Home'` | Home, Office, etc. |
| `recipient_name` | `VARCHAR(150)` | NOT NULL | |
| `phone` | `VARCHAR(20)` | NOT NULL | |
| `division` | `VARCHAR(80)` | NOT NULL | e.g., Dhaka, Chattogram |
| `district` | `VARCHAR(80)` | NOT NULL, INDEX | e.g., Dhaka, Gazipur |
| `upazila_thana` | `VARCHAR(100)` | NOT NULL | e.g., Dhanmondi, Uttara |
| `postal_code` | `VARCHAR(20)` | NULLABLE | |
| `address_line` | `VARCHAR(500)` | NOT NULL | House, Road, Block, Landmark |
| `is_default_shipping` | `BOOLEAN` | NOT NULL, DEFAULT `0` | |
| `is_default_billing` | `BOOLEAN` | NOT NULL, DEFAULT `0` | |
| `created_at` / `updated_at` | `TIMESTAMP` | NULLABLE | |

#### RBAC Tables (`spatie/laravel-permission` Standard Schema)
- `roles` (`id`, `name`, `guard_name`, `timestamps`) — UNIQUE(`name`, `guard_name`)
- `permissions` (`id`, `name`, `guard_name`, `group_name`, `timestamps`) — UNIQUE(`name`, `guard_name`)
- `model_has_roles` (`role_id` FK -> `roles.id`, `model_type`, `model_id`) — PK(`role_id`, `model_id`, `model_type`)
- `model_has_permissions` (`permission_id` FK -> `permissions.id`, `model_type`, `model_id`) — PK(`permission_id`, `model_id`, `model_type`)
- `role_has_permissions` (`permission_id` FK -> `permissions.id`, `role_id` FK -> `roles.id`) — PK(`permission_id`, `role_id`)

---

### 3.2 Catalog: Categories, Brands, Attributes, Products & Variations

#### `categories`
| Column | Type | Constraints / Indexes | Notes |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | |
| `parent_id` | `BIGINT UNSIGNED` | NULLABLE, FK -> `categories.id` (SET NULL), INDEX | Supports multi-level hierarchy |
| `name` | `VARCHAR(150)` | NOT NULL | |
| `slug` | `VARCHAR(191)` | UNIQUE | SEO URL slug |
| `description` | `TEXT` | NULLABLE | Top/bottom SEO archive copy |
| `image_path` | `VARCHAR(255)` | NULLABLE | Category thumbnail/banner |
| `image_alt` | `VARCHAR(255)` | NULLABLE | |
| `icon` | `VARCHAR(80)` | NULLABLE | Optional Lucide icon identifier |
| `sort_order` | `INT` | NOT NULL, DEFAULT `0`, INDEX | Menu & display order |
| `is_featured` | `BOOLEAN` | NOT NULL, DEFAULT `0`, INDEX | Homepage showcase |
| `is_active` | `BOOLEAN` | NOT NULL, DEFAULT `1`, INDEX | |
| `created_at` / `updated_at` / `deleted_at` | `TIMESTAMP` | NULLABLE | |

#### `brands`
| Column | Type | Constraints / Indexes | Notes |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | |
| `name` | `VARCHAR(150)` | NOT NULL | |
| `slug` | `VARCHAR(191)` | UNIQUE | |
| `logo_path` | `VARCHAR(255)` | NULLABLE | |
| `logo_alt` | `VARCHAR(255)` | NULLABLE | |
| `description` | `TEXT` | NULLABLE | |
| `website_url` | `VARCHAR(255)` | NULLABLE | |
| `is_featured` | `BOOLEAN` | NOT NULL, DEFAULT `0`, INDEX | |
| `is_active` | `BOOLEAN` | NOT NULL, DEFAULT `1`, INDEX | |
| `sort_order` | `INT` | NOT NULL, DEFAULT `0` | |
| `created_at` / `updated_at` / `deleted_at` | `TIMESTAMP` | NULLABLE | |

#### `products`
| Column | Type | Constraints / Indexes | Notes |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | |
| `category_id` | `BIGINT UNSIGNED` | NULLABLE, FK -> `categories.id` (SET NULL), INDEX | Primary category |
| `brand_id` | `BIGINT UNSIGNED` | NULLABLE, FK -> `brands.id` (SET NULL), INDEX | |
| `product_type` | `ENUM('simple','variable')` | NOT NULL, DEFAULT `'variable'`, INDEX | Grouped omitted unless needed (see Module Breakdown) |
| `name` | `VARCHAR(255)` | NOT NULL | FULLTEXT index with `short_description` |
| `slug` | `VARCHAR(191)` | UNIQUE | Canonical product URL |
| `sku` | `VARCHAR(100)` | UNIQUE | Master SKU |
| `barcode` | `VARCHAR(100)` | NULLABLE, INDEX | Optional EAN/UPC |
| `short_description` | `TEXT` | NULLABLE | |
| `description` | `LONGTEXT` | NULLABLE | Sanitized HTML |
| `regular_price` | `DECIMAL(12,2)` | NOT NULL | Display/base price (BDT) |
| `sale_price` | `DECIMAL(12,2)` | NULLABLE | Active discounted price |
| `sale_starts_at` | `TIMESTAMP` | NULLABLE | Scheduled sale window |
| `sale_ends_at` | `TIMESTAMP` | NULLABLE | |
| `cost_price` | `DECIMAL(12,2)` | NULLABLE | COGS for profit reporting |
| `stock_quantity` | `INT` | NOT NULL, DEFAULT `0`, INDEX | Direct stock (simple) or synced sum of variants |
| `low_stock_threshold` | `INT UNSIGNED` | NOT NULL, DEFAULT `5` | Reorder alert trigger |
| `track_inventory` | `BOOLEAN` | NOT NULL, DEFAULT `1` | |
| `allow_backorder` | `BOOLEAN` | NOT NULL, DEFAULT `0` | |
| `weight_grams` | `INT UNSIGNED` | NULLABLE | Used for courier shipping weight calculation |
| `length_cm` | `DECIMAL(8,2)` | NULLABLE | |
| `width_cm` | `DECIMAL(8,2)` | NULLABLE | |
| `height_cm` | `DECIMAL(8,2)` | NULLABLE | |
| `size_guide_json` | `JSON` | NULLABLE | Apparel size chart table (Chest, Length, Shoulder) |
| `is_featured` | `BOOLEAN` | NOT NULL, DEFAULT `0`, INDEX | |
| `status` | `ENUM('draft','published','archived')` | NOT NULL, DEFAULT `'draft'`, INDEX | |
| `published_at` | `TIMESTAMP` | NULLABLE, INDEX | |
| `views_count` | `BIGINT UNSIGNED` | NOT NULL, DEFAULT `0` | Denormalized counter |
| `sales_count` | `INT UNSIGNED` | NOT NULL, DEFAULT `0`, INDEX | Denormalized best-seller sort |
| `avg_rating` | `DECIMAL(3,2)` | NOT NULL, DEFAULT `0.00`, INDEX | Cached from approved reviews |
| `reviews_count` | `INT UNSIGNED` | NOT NULL, DEFAULT `0` | |
| `created_at` / `updated_at` / `deleted_at` | `TIMESTAMP` | NULLABLE | |
| **Composite Indexes** | `(status, category_id, published_at)`, `(status, is_featured)`, `(status, regular_price)` | | Optimizes shop filtering & sorting |

#### `category_product` (Secondary Categories Pivot)
| Column | Type | Constraints / Indexes |
| :--- | :--- | :--- |
| `category_id` | `BIGINT UNSIGNED` | FK -> `categories.id` (CASCADE) |
| `product_id` | `BIGINT UNSIGNED` | FK -> `products.id` (CASCADE) |
| **PK** | `(category_id, product_id)` | Allows a product in multiple collections (e.g., Men > Shirts + Eid Collection) |

#### `product_images`
| Column | Type | Constraints / Indexes | Notes |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | |
| `product_id` | `BIGINT UNSIGNED` | FK -> `products.id` (CASCADE), INDEX | |
| `variant_id` | `BIGINT UNSIGNED` | NULLABLE, FK -> `product_variants.id` (SET NULL), INDEX | Optional color-specific image |
| `path` | `VARCHAR(255)` | NOT NULL | Original/master path |
| `variants_json` | `JSON` | NULLABLE | Paths for `thumb`, `card`, `detail`, `og` WebP |
| `alt_text` | `VARCHAR(255)` | NULLABLE | Required for SEO & a11y |
| `width` | `SMALLINT UNSIGNED` | NULLABLE | Prevents CLS |
| `height` | `SMALLINT UNSIGNED` | NULLABLE | Prevents CLS |
| `sort_order` | `SMALLINT UNSIGNED` | NOT NULL, DEFAULT `0` | |
| `is_primary` | `BOOLEAN` | NOT NULL, DEFAULT `0`, INDEX | |
| `created_at` / `updated_at` | `TIMESTAMP` | NULLABLE | |

#### `attributes` & `attribute_values`
- **`attributes`**: `id` (PK), `name` (`VARCHAR(100)`, e.g., Size, Color, Fabric, Fit), `slug` (`VARCHAR(100)`, UNIQUE), `display_type` (`ENUM('select','color_swatch','text_button')`), `is_variation` (`BOOLEAN` — used to generate SKUs), `is_filterable` (`BOOLEAN` — shown in shop sidebar), `sort_order` (`INT`), `timestamps`.
- **`attribute_values`**: `id` (PK), `attribute_id` (FK -> `attributes.id` CASCADE, INDEX), `value` (`VARCHAR(100)`, e.g., `XL`, `Navy Blue`, `100% Cotton`), `slug` (`VARCHAR(100)`), `color_hex` (`VARCHAR(7)`, NULLABLE), `sort_order` (`INT`), `timestamps`. UNIQUE(`attribute_id`, `slug`).

#### `product_variants`
| Column | Type | Constraints / Indexes | Notes |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | |
| `product_id` | `BIGINT UNSIGNED` | FK -> `products.id` (CASCADE), INDEX | |
| `sku` | `VARCHAR(100)` | UNIQUE | e.g., `TSH-BLK-XL` |
| `barcode` | `VARCHAR(100)` | NULLABLE, INDEX | |
| `name` | `VARCHAR(255)` | NOT NULL | e.g., `Black / XL` |
| `regular_price` | `DECIMAL(12,2)` | NULLABLE | Overrides product price if set |
| `sale_price` | `DECIMAL(12,2)` | NULLABLE | |
| `cost_price` | `DECIMAL(12,2)` | NULLABLE | |
| `stock_quantity` | `INT` | NOT NULL, DEFAULT `0`, INDEX | Locked during checkout |
| `low_stock_threshold` | `INT UNSIGNED` | NOT NULL, DEFAULT `5` | |
| `weight_grams` | `INT UNSIGNED` | NULLABLE | |
| `is_active` | `BOOLEAN` | NOT NULL, DEFAULT `1`, INDEX | |
| `is_default` | `BOOLEAN` | NOT NULL, DEFAULT `0` | Pre-selected on PDP |
| `created_at` / `updated_at` / `deleted_at` | `TIMESTAMP` | NULLABLE | |

#### `product_variant_attribute_values` (Pivot)
- `product_variant_id` (FK -> `product_variants.id` CASCADE), `attribute_id` (FK -> `attributes.id` CASCADE), `attribute_value_id` (FK -> `attribute_values.id` CASCADE).
- **PK:** `(product_variant_id, attribute_value_id)`.
- **UNIQUE:** `(product_variant_id, attribute_id)` — guarantees a variant cannot have two different Sizes at once.
- **INDEX:** `(attribute_value_id, product_variant_id)` — fast facet filtering on shop page.

#### `product_attribute_values` (Non-variation specs, e.g., Fabric = Linen, Fit = Slim)
- `product_id` (FK -> `products.id` CASCADE), `attribute_id` (FK -> `attributes.id` CASCADE), `attribute_value_id` (FK -> `attribute_values.id` CASCADE).
- **PK:** `(product_id, attribute_value_id)`.

#### `product_relations` (Related / Cross-sell / Upsell)
- `product_id` (FK -> `products.id` CASCADE), `related_product_id` (FK -> `products.id` CASCADE), `relation_type` (`ENUM('related','upsell','cross_sell')`), `sort_order` (`SMALLINT`).
- **PK:** `(product_id, related_product_id, relation_type)`.

---

### 3.3 Inventory & Stock Ledger

#### `stock_movements` (Immutable Audit Ledger)
| Column | Type | Constraints / Indexes | Notes |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | |
| `product_id` | `BIGINT UNSIGNED` | FK -> `products.id` (RESTRICT), INDEX | |
| `product_variant_id` | `BIGINT UNSIGNED` | NULLABLE, FK -> `product_variants.id` (RESTRICT), INDEX | |
| `type` | `ENUM('stock_in','stock_out','order_deduction','order_restock','return_restock','adjustment','damage','transfer_in','transfer_out')` | NOT NULL, INDEX | |
| `quantity_change` | `INT` | NOT NULL | Positive for IN, negative for OUT |
| `quantity_before` | `INT` | NOT NULL | Snapshot before change |
| `quantity_after` | `INT` | NOT NULL | Snapshot after change |
| `unit_cost` | `DECIMAL(12,2)` | NULLABLE | For Stock In valuation |
| `reason` | `VARCHAR(150)` | NULLABLE | Concise movement reason |
| `reference_type` | `VARCHAR(100)` | NULLABLE | Polymorphic (e.g., `Order`, `ManualBatch`) |
| `reference_id` | `BIGINT UNSIGNED` | NULLABLE | INDEX(`reference_type`, `reference_id`) |
| `note` | `VARCHAR(500)` | NULLABLE | Supplier invoice #, damage reason, etc. |
| `created_by` | `BIGINT UNSIGNED` | NULLABLE, FK -> `users.id` (SET NULL) | Admin or system |
| `created_at` | `TIMESTAMP` | NOT NULL, INDEX | Append-only (no `updated_at`) |

---

### 3.4 Cart, Wishlist & Coupons

#### `carts`
| Column | Type | Constraints / Indexes | Notes |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | |
| `user_id` | `BIGINT UNSIGNED` | NULLABLE, FK -> `users.id` (CASCADE), INDEX | Authenticated customer |
| `session_token` | `VARCHAR(100)` | NULLABLE, UNIQUE | HttpOnly cookie/session token for guests |
| `coupon_id` | `BIGINT UNSIGNED` | NULLABLE, FK -> `coupons.id` (SET NULL) | Currently applied coupon |
| `abandoned_notified_at` | `TIMESTAMP` | NULLABLE | Optional recovery tracking |
| `expires_at` | `TIMESTAMP` | NULLABLE, INDEX | Cleanup job target |
| `created_at` / `updated_at` | `TIMESTAMP` | NULLABLE | |

#### `cart_items`
| Column | Type | Constraints / Indexes | Notes |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | |
| `cart_id` | `BIGINT UNSIGNED` | FK -> `carts.id` (CASCADE), INDEX | |
| `product_id` | `BIGINT UNSIGNED` | FK -> `products.id` (CASCADE) | |
| `product_variant_id` | `BIGINT UNSIGNED` | NULLABLE, FK -> `product_variants.id` (CASCADE) | |
| `quantity` | `INT UNSIGNED` | NOT NULL | |
| `unit_price_snapshot` | `DECIMAL(12,2)` | NOT NULL | Refreshed on checkout from live catalog |
| `created_at` / `updated_at` | `TIMESTAMP` | NULLABLE | |
| **UNIQUE** | `(cart_id, product_id, product_variant_id)` | Prevents duplicate lines (use `0` or app-level check for NULL variant) |

#### `wishlists`
- `id` (PK), `user_id` (FK -> `users.id` CASCADE), `product_id` (FK -> `products.id` CASCADE), `product_variant_id` (NULLABLE, FK -> `product_variants.id` SET NULL), `created_at`.
- **UNIQUE:** `(user_id, product_id)`.

#### `coupons`
| Column | Type | Constraints / Indexes | Notes |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | |
| `code` | `VARCHAR(50)` | UNIQUE | Uppercased (e.g., `EID20`) |
| `name` | `VARCHAR(150)` | NOT NULL | Internal campaign name |
| `discount_type` | `ENUM('percentage','fixed_amount','free_shipping')` | NOT NULL | |
| `discount_value` | `DECIMAL(12,2)` | NOT NULL | |
| `max_discount_amount` | `DECIMAL(12,2)` | NULLABLE | Cap for percentage discounts |
| `min_order_amount` | `DECIMAL(12,2)` | NULLABLE | Minimum subtotal (BDT) |
| `usage_limit` | `INT UNSIGNED` | NULLABLE | Global redemption cap |
| `usage_limit_per_user` | `INT UNSIGNED` | NULLABLE, DEFAULT `1` | Per customer/phone cap |
| `used_count` | `INT UNSIGNED` | NOT NULL, DEFAULT `0` | Incremented atomically inside order transaction |
| `applicable_category_ids` | `JSON` | NULLABLE | Optional category restriction |
| `applicable_product_ids` | `JSON` | NULLABLE | Optional product restriction |
| `starts_at` | `TIMESTAMP` | NULLABLE, INDEX | |
| `expires_at` | `TIMESTAMP` | NULLABLE, INDEX | |
| `is_active` | `BOOLEAN` | NOT NULL, DEFAULT `1`, INDEX | |
| `created_at` / `updated_at` / `deleted_at` | `TIMESTAMP` | NULLABLE | |

#### `coupon_usages`
- `id` (PK), `coupon_id` (FK -> `coupons.id` CASCADE, INDEX), `order_id` (FK -> `orders.id` CASCADE, UNIQUE), `user_id` (NULLABLE, FK -> `users.id` SET NULL, INDEX), `customer_phone` (`VARCHAR(20)`, INDEX — enforces per-user limit even for guest checkouts), `discount_amount` (`DECIMAL(12,2)`), `used_at` (`TIMESTAMP`).

---

### 3.5 Orders, Payments & Courier Fulfillment

#### `orders`
| Column | Type | Constraints / Indexes | Notes |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | |
| `order_number` | `VARCHAR(30)` | UNIQUE | Human-readable e.g. `ORD-261213-0042` |
| `user_id` | `BIGINT UNSIGNED` | NULLABLE, FK -> `users.id` (SET NULL), INDEX | NULL for guest orders |
| `customer_name` | `VARCHAR(150)` | NOT NULL | |
| `customer_email` | `VARCHAR(191)` | NULLABLE, INDEX | |
| `customer_phone` | `VARCHAR(20)` | NOT NULL, INDEX | Primary contact for BD delivery |
| `status` | `ENUM('pending','confirmed','processing','packed','shipped','out_for_delivery','delivered','cancelled','returned','refunded')` | NOT NULL, DEFAULT `'pending'`, INDEX | |
| `payment_status` | `ENUM('unpaid','partially_paid','paid','failed','refunded')` | NOT NULL, DEFAULT `'unpaid'`, INDEX | |
| `payment_method` | `ENUM('cod','bkash','nagad','rocket','sslcommerz')` | NOT NULL, INDEX | |
| `currency` | `CHAR(3)` | NOT NULL, DEFAULT `'BDT'` | |
| `subtotal` | `DECIMAL(12,2)` | NOT NULL | Sum of line totals before discounts |
| `discount_amount` | `DECIMAL(12,2)` | NOT NULL, DEFAULT `0.00` | Coupon discount |
| `shipping_cost` | `DECIMAL(12,2)` | NOT NULL, DEFAULT `0.00` | |
| `tax_amount` | `DECIMAL(12,2)` | NOT NULL, DEFAULT `0.00` | VAT if applicable |
| `grand_total` | `DECIMAL(12,2)` | NOT NULL | `subtotal - discount + shipping + tax` |
| `paid_amount` | `DECIMAL(12,2)` | NOT NULL, DEFAULT `0.00` | Supports partial advance + COD remainder |
| `due_amount` | `DECIMAL(12,2)` | NOT NULL | `grand_total - paid_amount` |
| `coupon_code` | `VARCHAR(50)` | NULLABLE | Snapshot of code used |
| `shipping_address_json` | `JSON` | NOT NULL | Full immutable snapshot (division, district, upazila, address) |
| `billing_address_json` | `JSON` | NULLABLE | |
| `customer_note` | `TEXT` | NULLABLE | Delivery instructions |
| `admin_note` | `TEXT` | NULLABLE | Internal handling notes |
| `source` | `ENUM('web','admin_manual','phone','facebook')` | NOT NULL, DEFAULT `'web'` | Useful for BD omnichannel manual entry |
| `placed_at` | `TIMESTAMP` | NOT NULL, INDEX | |
| `stock_deducted_at` / `stock_restored_at` | `TIMESTAMP` | NULLABLE | Idempotency guards preventing duplicate stock deduction or restock |
| `confirmed_at` / `shipped_at` / `delivered_at` / `cancelled_at` | `TIMESTAMP` | NULLABLE | Lifecycle timestamps |
| `created_at` / `updated_at` / `deleted_at` | `TIMESTAMP` | NULLABLE | |
| **Composite Indexes** | `(status, placed_at)`, `(payment_status, placed_at)`, `(user_id, placed_at)` | | Fast admin filters & customer history |

#### `order_items`
| Column | Type | Constraints / Indexes | Notes |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | |
| `order_id` | `BIGINT UNSIGNED` | FK -> `orders.id` (CASCADE), INDEX | |
| `product_id` | `BIGINT UNSIGNED` | NULLABLE, FK -> `products.id` (SET NULL), INDEX | |
| `product_variant_id` | `BIGINT UNSIGNED` | NULLABLE, FK -> `product_variants.id` (SET NULL) | |
| `product_name` | `VARCHAR(255)` | NOT NULL | Snapshot |
| `variant_name` | `VARCHAR(255)` | NULLABLE | Snapshot e.g. `Black / XL` |
| `sku` | `VARCHAR(100)` | NOT NULL | Snapshot |
| `quantity` | `INT UNSIGNED` | NOT NULL | |
| `unit_price` | `DECIMAL(12,2)` | NOT NULL | Snapshot |
| `cost_price` | `DECIMAL(12,2)` | NULLABLE | Snapshot for margin reports |
| `discount_amount` | `DECIMAL(12,2)` | NOT NULL, DEFAULT `0.00` | |
| `line_total` | `DECIMAL(12,2)` | NOT NULL | |
| `created_at` / `updated_at` | `TIMESTAMP` | NULLABLE | |

#### `order_status_histories`
- `id` (PK), `order_id` (FK -> `orders.id` CASCADE, INDEX), `from_status` (`VARCHAR(40)`, NULLABLE), `to_status` (`VARCHAR(40)`), `comment` (`TEXT`, NULLABLE), `is_customer_visible` (`BOOLEAN`, DEFAULT `1`), `changed_by` (NULLABLE, FK -> `users.id` SET NULL), `created_at` (`TIMESTAMP`).

#### `payments`
| Column | Type | Constraints / Indexes | Notes |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | |
| `order_id` | `BIGINT UNSIGNED` | FK -> `orders.id` (RESTRICT), INDEX | |
| `gateway` | `ENUM('cod','bkash','nagad','rocket','sslcommerz')` | NOT NULL, INDEX | |
| `transaction_id` | `VARCHAR(150)` | UNIQUE, NULLABLE | Gateway TrxID (idempotency key) |
| `merchant_reference` | `VARCHAR(150)` | UNIQUE | Internal reference sent to gateway |
| `amount` | `DECIMAL(12,2)` | NOT NULL | |
| `currency` | `CHAR(3)` | NOT NULL, DEFAULT `'BDT'` | |
| `status` | `ENUM('pending','processing','completed','failed','cancelled','refunded')` | NOT NULL, INDEX | |
| `gateway_payload` | `JSON` | NULLABLE | Sanitized callback/verification response |
| `paid_at` | `TIMESTAMP` | NULLABLE | |
| `created_at` / `updated_at` | `TIMESTAMP` | NULLABLE | |

#### `couriers` & `shipments`
- **`couriers`**: `id` (PK), `name` (`VARCHAR(100)`), `code` (`ENUM('pathao','steadfast','redx','manual')`, UNIQUE), `is_active` (`BOOLEAN`), `settings_json` (`TEXT` — Laravel `encrypted:array` cast for API keys/tokens), `inside_dhaka_fee` (`DECIMAL(10,2)`), `outside_dhaka_fee` (`DECIMAL(10,2)`), `timestamps`.
- **`shipments`**: `id` (PK), `order_id` (FK -> `orders.id` CASCADE, INDEX), `courier_id` (FK -> `couriers.id` RESTRICT, INDEX), `idempotency_key` (`VARCHAR(100)`, UNIQUE), `consignment_id` (`VARCHAR(120)`, NULLABLE, INDEX), `tracking_number` (`VARCHAR(120)`, NULLABLE, INDEX), `tracking_url` (`VARCHAR(500)`, NULLABLE), `cod_amount` (`DECIMAL(12,2)`), `delivery_fee` (`DECIMAL(10,2)`), `status` (`ENUM('pending','booked','picked_up','in_transit','out_for_delivery','delivered','failed','returned','cancelled')`, INDEX), `is_return` (`BOOLEAN`, DEFAULT `0`), `failure_reason` (`VARCHAR(255)`, NULLABLE), `courier_response_json` (`JSON`, NULLABLE), `shipped_at` (`TIMESTAMP`, NULLABLE), `delivered_at` (`TIMESTAMP`, NULLABLE), `timestamps`.
- **`courier_api_logs`**: `id` (PK), `courier_id` (FK -> `couriers.id` CASCADE), `shipment_id` (NULLABLE FK -> `shipments.id` SET NULL), `order_id` (NULLABLE FK -> `orders.id` SET NULL), `action`, `endpoint`, `request_payload` (JSON), `response_status`, `response_payload` (JSON), `is_success`, `error_message`, `created_at`.
- **`webhook_logs`**: `id` (PK), `provider`, `event_type`, `external_id` (INDEX), `signature_valid`, `payload_json` (JSON), `status`, `error_message`, `processed_at`, `created_at`.

---

### 3.6 Reviews, Content (CMS), Banners, SEO & Settings

#### `reviews`
- `id` (PK), `product_id` (FK -> `products.id` CASCADE, INDEX), `user_id` (NULLABLE, FK -> `users.id` SET NULL), `order_id` (NULLABLE, FK -> `orders.id` SET NULL — marks `is_verified_purchase`), `reviewer_name` (`VARCHAR(150)`), `rating` (`TINYINT UNSIGNED` 1–5, INDEX), `title` (`VARCHAR(200)`, NULLABLE), `comment` (`TEXT`), `images_json` (`JSON`, NULLABLE), `is_verified_purchase` (`BOOLEAN`, DEFAULT `0`), `status` (`ENUM('pending','approved','rejected')`, DEFAULT `'pending'`, INDEX), `admin_reply` (`TEXT`, NULLABLE), `replied_at` (`TIMESTAMP`, NULLABLE), `timestamps`.
- **INDEX:** `(product_id, status, created_at)`.

#### `blog_categories` & `blog_posts`
- **`blog_categories`**: `id` (PK), `name` (`VARCHAR(150)`), `slug` (`VARCHAR(191)`, UNIQUE), `description` (`TEXT`, NULLABLE), `is_active` (`BOOLEAN`), `timestamps`.
- **`blog_posts`**: `id` (PK), `blog_category_id` (NULLABLE, FK -> `blog_categories.id` SET NULL), `author_id` (FK -> `users.id` RESTRICT), `title` (`VARCHAR(255)`), `slug` (`VARCHAR(191)`, UNIQUE), `excerpt` (`TEXT`, NULLABLE), `content` (`LONGTEXT`), `featured_image` (`VARCHAR(255)`, NULLABLE), `featured_image_alt` (`VARCHAR(255)`, NULLABLE), `status` (`ENUM('draft','published','scheduled')`, INDEX), `published_at` (`TIMESTAMP`, NULLABLE, INDEX), `views_count` (`BIGINT UNSIGNED`, DEFAULT `0`), `timestamps`, `deleted_at`.

#### `pages`
- `id` (PK), `title` (`VARCHAR(255)`), `slug` (`VARCHAR(191)`, UNIQUE), `content` (`LONGTEXT`), `template` (`VARCHAR(50)`, DEFAULT `'default'`), `is_active` (`BOOLEAN`, DEFAULT `1`), `timestamps`, `deleted_at`. (Covers About, Privacy Policy, Terms & Conditions, Return Policy, Size Guide, Contact).

#### `banners`
- `id` (PK), `title` (`VARCHAR(200)`), `subtitle` (`VARCHAR(300)`, NULLABLE), `placement` (`ENUM('hero_slider','promo_top','home_grid','category_banner','sidebar')`, INDEX), `desktop_image` (`VARCHAR(255)`), `mobile_image` (`VARCHAR(255)`, NULLABLE), `image_alt` (`VARCHAR(255)`), `cta_text` (`VARCHAR(80)`, NULLABLE), `cta_url` (`VARCHAR(500)`, NULLABLE), `sort_order` (`INT`, DEFAULT `0`), `starts_at` (`TIMESTAMP`, NULLABLE), `ends_at` (`TIMESTAMP`, NULLABLE), `is_active` (`BOOLEAN`, DEFAULT `1`, INDEX), `timestamps`.

#### `seo_meta` (Polymorphic SEO Metadata)
| Column | Type | Constraints / Indexes | Notes |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | |
| `seoable_type` | `VARCHAR(120)` | NOT NULL | `Product`, `Category`, `Brand`, `BlogPost`, `Page` |
| `seoable_id` | `BIGINT UNSIGNED` | NOT NULL | |
| `meta_title` | `VARCHAR(160)` | NULLABLE | |
| `meta_description` | `VARCHAR(320)` | NULLABLE | |
| `canonical_url` | `VARCHAR(500)` | NULLABLE | |
| `robots` | `VARCHAR(60)` | NOT NULL, DEFAULT `'index,follow'` | Supports `noindex,follow`, `noindex,nofollow` |
| `og_title` | `VARCHAR(160)` | NULLABLE | |
| `og_description` | `VARCHAR(320)` | NULLABLE | |
| `og_image` | `VARCHAR(255)` | NULLABLE | |
| `twitter_card` | `VARCHAR(40)` | NOT NULL, DEFAULT `'summary_large_image'` | |
| `schema_override_json` | `JSON` | NULLABLE | Optional custom JSON-LD fields |
| `created_at` / `updated_at` | `TIMESTAMP` | NULLABLE | |
| **UNIQUE** | `(seoable_type, seoable_id)` | 1:1 polymorphic lookup |

#### `redirects`
- `id` (PK), `source_path` (`VARCHAR(500)`, UNIQUE), `target_url` (`VARCHAR(500)`), `status_code` (`SMALLINT UNSIGNED`, DEFAULT `301`), `hits_count` (`BIGINT UNSIGNED`, DEFAULT `0`), `last_hit_at` (`TIMESTAMP`, NULLABLE), `is_active` (`BOOLEAN`, DEFAULT `1`, INDEX), `timestamps`.

#### `settings`
- `id` (PK), `group` (`VARCHAR(60)`, INDEX — `general`, `store`, `shipping`, `seo`, `mail`, `social`, `analytics`), `key` (`VARCHAR(120)`), `value` (`LONGTEXT`, NULLABLE), `type` (`ENUM('string','boolean','integer','json','encrypted')`, DEFAULT `'string'`), `timestamps`.
- **UNIQUE:** `(group, key)`.

---

### 3.7 First-Party Analytics, Activity Logs & Notifications

#### `analytics_sessions`
| Column | Type | Constraints / Indexes | Notes |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | |
| `session_hash` | `CHAR(64)` | UNIQUE | Privacy-safe anonymous session ID |
| `visitor_hash` | `CHAR(64)` | NOT NULL, INDEX | Daily rotating salted hash (no raw IP stored) |
| `user_id` | `BIGINT UNSIGNED` | NULLABLE, FK -> `users.id` (SET NULL), INDEX | Optional link if logged in |
| `landing_path` | `VARCHAR(500)` | NOT NULL | |
| `referrer_domain` | `VARCHAR(191)` | NULLABLE, INDEX | e.g., `google.com`, `facebook.com`, `direct` |
| `utm_source` / `utm_medium` / `utm_campaign` | `VARCHAR(100)` | NULLABLE, INDEX(`utm_source`) | Campaign attribution |
| `device_type` | `ENUM('desktop','mobile','tablet')` | NOT NULL, INDEX | |
| `browser` | `VARCHAR(60)` | NULLABLE | Parsed from UA |
| `os` | `VARCHAR(60)` | NULLABLE | Parsed from UA |
| `country_code` | `CHAR(2)` | NULLABLE | Optional GeoIP country only |
| `started_at` | `TIMESTAMP` | NOT NULL, INDEX | |
| `last_activity_at` | `TIMESTAMP` | NOT NULL, INDEX | |

#### `analytics_events`
| Column | Type | Constraints / Indexes | Notes |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | |
| `analytics_session_id` | `BIGINT UNSIGNED` | FK -> `analytics_sessions.id` (CASCADE), INDEX | |
| `event_type` | `ENUM('page_view','product_view','add_to_cart','begin_checkout','purchase','search')` | NOT NULL, INDEX | |
| `path` | `VARCHAR(500)` | NOT NULL | |
| `subject_type` | `VARCHAR(100)` | NULLABLE | e.g., `Product`, `Order` |
| `subject_id` | `BIGINT UNSIGNED` | NULLABLE | INDEX(`subject_type`, `subject_id`) |
| `value` | `DECIMAL(12,2)` | NULLABLE | Order value / product price |
| `meta_json` | `JSON` | NULLABLE | Search query, variant ID, etc. |
| `occurred_at` | `TIMESTAMP` | NOT NULL, INDEX | |
| **Composite Index** | `(event_type, occurred_at)` | Fast funnel & date-range aggregations |

#### `analytics_daily_summaries` (Pre-Aggregated Rollup Table)
- `id` (PK), `date` (`DATE`, UNIQUE), `total_visitors` (`INT UNSIGNED`), `unique_visitors` (`INT UNSIGNED`), `page_views` (`INT UNSIGNED`), `product_views` (`INT UNSIGNED`), `add_to_carts` (`INT UNSIGNED`), `checkouts` (`INT UNSIGNED`), `purchases` (`INT UNSIGNED`), `revenue` (`DECIMAL(14,2)`), `breakdown_json` (`JSON` — top sources, devices, landing pages).
- Keeps Admin Dashboard queries sub-10ms even after millions of raw events (raw events can be pruned/archived after 90–180 days).

#### `activity_logs`
- `id` (PK), `causer_id` (NULLABLE, FK -> `users.id` SET NULL, INDEX), `log_name` (`VARCHAR(60)`, INDEX — `order`, `product`, `inventory`, `auth`, `settings`), `event` (`VARCHAR(60)` — `created`, `updated`, `deleted`, `status_changed`), `subject_type` (`VARCHAR(120)`, NULLABLE), `subject_id` (`BIGINT UNSIGNED`, NULLABLE), `description` (`VARCHAR(500)`), `properties_json` (`JSON` — `old` & `attributes` diff), `ip_address` (`VARCHAR(45)`, NULLABLE), `user_agent` (`VARCHAR(255)`, NULLABLE), `created_at` (`TIMESTAMP`, INDEX).

#### `notifications` (Laravel Standard Polymorphic Table)
- `id` (`CHAR(36)`, PK), `type` (`VARCHAR(191)`), `notifiable_type` (`VARCHAR(191)`), `notifiable_id` (`BIGINT UNSIGNED`), `data` (`TEXT`), `read_at` (`TIMESTAMP`, NULLABLE), `timestamps`.
- **INDEX:** `(notifiable_type, notifiable_id)`.

---

## 4. Database Performance & Indexing Guidelines

1. **Avoid N+1 Queries:** Enforce `Model::preventLazyLoading(! app()->isProduction())` in `AppServiceProvider` during development and testing.
2. **Search Indexing:** Start with MySQL `FULLTEXT(name, short_description)` on `products` + indexed `sku` prefix search; architecture cleanly supports upgrading to Laravel Scout + Meilisearch if catalog grows beyond ~50,000 SKUs.
3. **Pagination Performance:** Use `simplePaginate()` or keyset/cursor pagination on high-volume tables (`analytics_events`, `activity_logs`, `stock_movements`).
4. **Foreign Key Discipline:** Use `RESTRICT` on financial/ledger foreign keys (`payments.order_id`, `stock_movements.product_id`) and `CASCADE` only on true child-owned records (`cart_items`, `order_items`, `product_images`).

