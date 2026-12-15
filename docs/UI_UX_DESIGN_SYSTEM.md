# UI/UX DESIGN SYSTEM — Premium Minimal & Modern Professional

> **Visual Direction:** International editorial clothing retail (inspired by clean luxury-minimalist apparel storefronts) paired with a crisp, modern SaaS-grade Admin Workspace.
> **Stack:** Laravel Blade Components + Tailwind CSS v4 (`@theme` CSS tokens) + Alpine.js + Lucide Icons + ApexCharts (Admin only).

---

## 1. Design Tokens (Tailwind CSS v4 `@theme`)

### Typography
- **Display / Headings (Storefront):** `Plus Jakarta Sans` or `Instrument Sans` (already bundled via Bunny Fonts in `vite.config.js` — zero Google Fonts privacy leak, fast local/edge loading).
- **Body & Admin UI:** `Inter` / `Instrument Sans` with `tabular-nums` (`font-variant-numeric: tabular-nums`) on all BDT prices, stock counts, SKU tables, and financial reports so digits align vertically.
- **Type Scale:** Clean editorial hierarchy (`text-xs` 12px captions/badges -> `text-sm` 14px UI controls -> `text-base` 16px body -> `text-2xl`/`text-4xl` refined section headings with tight tracking `-0.02em`).

### Color Palette

#### Storefront (Light-First Editorial Luxury)
| Token | Hex | Usage |
| :--- | :--- | :--- |
| `--color-surface` | `#FFFFFF` | Primary page background |
| `--color-surface-subtle` | `#F8F8F7` | Product image backdrops, subtle cards, footer |
| `--color-ink` | `#111111` | Primary text, headings, primary CTAs |
| `--color-ink-muted` | `#666666` | Secondary labels, metadata, breadcrumbs |
| `--color-border` | `#E7E5E4` | Hairline 1px borders, dividers |
| `--color-accent` | `#18181B` (or Brand Primary) | Active states, primary buttons |
| `--color-sale` | `#B91C1C` | Discount badges, sale price highlight |
| `--color-success` | `#15803D` | In-stock indicator, order confirmed |

#### Admin Panel (Light & Dark Mode — Persisted via `@alpinejs/persist`)
- **Light Mode:** Neutral Slate canvas (`#F8FAFC`), crisp `#FFFFFF` cards with subtle `1px solid #E2E8F0` borders, deep charcoal text (`#0F172A`), restrained Indigo/Zinc primary accent (`#18181B` or `#4F46E5`).
- **Dark Mode:** Deep Slate canvas (`#0B1120`), elevated `#111827` / `#1E293B` surfaces, `#334155` borders, `#F8FAFC` primary text, `#94A3B8` muted text. ApexCharts dynamically switches theme palette on mode toggle.

### Spacing, Radius & Motion
- **Container Max Width:** `1360px` (`max-w-[1360px] mx-auto px-4 sm:px-6 lg:px-8`) for storefront; full-bleed fluid layout with `260px` collapsible sidebar for admin.
- **Border Radius:** Refined minimal (`rounded-md` / `6px` for buttons/inputs, `rounded-xl` / `12px` for cards/modals, `rounded-full` for color swatches & status pills).
- **Motion:** Subtle, purposeful transitions (`150ms–250ms ease-out`) for hover image swaps, drawer slides, and dropdowns; respects `prefers-reduced-motion`.

---

## 2. Customer Storefront Component Architecture

### 2.1 Header, Navigation & Mega Menu
- **Announcement Bar:** Slim top bar (dismissible) for free shipping thresholds or seasonal campaigns (e.g., "Free Delivery on Orders Over ৳2,000").
- **Sticky Minimal Header:** Brand wordmark/logo left, clean category navigation center, icon actions right (Search trigger, Account, Wishlist with badge, Cart with live item count badge).
- **Mega Menu (Desktop):** Hover/click panel displaying multi-column subcategories + 1 featured editorial campaign card with CTA.
- **Mobile Navigation:** Slide-over drawer with collapsible category accordions, search bar, account links, and direct order-tracking link.

### 2.2 Hero & Merchandising Sections
- **Hero Slider:** Full-width editorial imagery with separate desktop (`16:7`) and mobile (`4:5`) art direction, crisp typography overlay, subtle gradient scrim for text contrast, and single clear CTA.
- **Product Card (`<x-storefront.product-card>`):**
  - **4:5 Portrait Aspect Ratio** (industry standard for clothing/apparel photography).
  - Secondary hover image swap (e.g., front view -> model back/detail view).
  - Minimal top-left badges (`NEW`, `-20%`, `SOLD OUT`) and top-right Wishlist heart toggle.
  - Hover Quick-Size / Quick-Add bar on desktop.
  - Below image: Brand micro-label, 1–2 line Product Title, BDT price (`৳1,490` + strikethrough `৳1,890`), compact color swatch dots.

### 2.3 Product Detail Page (PDP)
- **Two-Column Asymmetric Layout (Desktop):**
  - Left (60%): Vertical thumbnail rail + large primary image with click-to-zoom lightbox; automatically jumps to matching photo when customer clicks a Color swatch.
  - Right (40%, sticky): Breadcrumbs, Brand, `<h1>` Title, Rating stars + review count, BDT price & savings badge, Color Swatch selector, Size Button grid (with crossed-out disabled styling for out-of-stock sizes) + "Size Guide" modal trigger, Stock urgency indicator ("Only 3 left in L"), Quantity stepper, full-width `Add to Cart` + secondary `Buy Now` buttons, BD Delivery & Return assurance box.
- **Below the Fold:** Clean tabbed section (Description, Specifications/Fabric, Shipping & Exchange, Customer Reviews with rating histogram & verified badges), followed by "You May Also Like" carousel.

### 2.4 Slide-Over Cart Drawer & Single-Page Checkout
- **Cart Drawer (Alpine.js):** Opens immediately on Add to Cart without page reload. Shows free-shipping progress bar, item thumbnails, variant label, inline `- / +` quantity stepper, remove button, subtotal, and prominent `Proceed to Checkout` + `View Cart` links.
- **Checkout Page (`/checkout`):** Distraction-free header (logo + "Secure Checkout" lock icon). Left column: Contact & Shipping Form (with BD Division -> District -> Upazila selects), Delivery Method, Payment Method visual radio cards (COD, bKash, Nagad, Rocket, SSLCommerz). Right column (sticky): Collapsible Order Summary, Coupon input, Subtotal/Discount/Shipping/Grand Total in BDT, and `Place Order` button with loading spinner to prevent double-submission.

---

## 3. Admin Panel Component Architecture

### 3.1 Workspace Shell (`layouts/admin.blade.php`)
- **Collapsible Sidebar:** Grouped into logical sections (`Overview`, `Catalog`, `Sales & Fulfillment`, `Customers`, `Marketing`, `Content & SEO`, `Insights`, `System`), active route highlight, permission-gated visibility (users only see modules they have permissions for).
- **Topbar:** Mobile sidebar toggle, Global Quick Search (`Cmd/Ctrl + K` command palette for jumping to orders, SKUs, or customers), Light/Dark mode toggle, Realtime Notification Bell dropdown, Admin Profile menu.

### 3.2 Reusable Admin UI Primitives
- **KPI Stat Cards (`<x-admin.stat-card>`):** Metric label, large `tabular-nums` value, period-over-period delta pill (`+14.2%` green / `-3.1%` red), Lucide icon.
- **Interactive Charts (ApexCharts):** Area spline for Revenue vs Orders, Horizontal bar for Top Categories/Traffic Sources, Donut for Order Status & Device Share — all responsive and dark-mode aware.
- **Advanced Data Tables (`<x-admin.data-table>`):** Search input, multi-filter dropdown bar (Status, Category, Date Range), sortable column headers, row checkboxes with contextual Bulk Action bar, empty-state illustrations, clean pagination with per-page selector.
- **Product Authoring Form:** Two-column workspace (Main content left: Title, Descriptions, Media Gallery, Pricing, Variations Matrix, SEO; Meta sidebar right: Status, Visibility, Categories, Brand, Featured, Tags) with a **sticky bottom save bar** so admins never lose the Save button on long forms.
- **Image Upload & Gallery Manager:** Drag-and-drop dropzone with instant client-side thumbnail previews, upload progress indicator, drag-to-reorder handles, primary star toggle, variant dropdown, and inline ALT text input.

---

## 4. Core Web Vitals & Accessibility Standards

### Core Web Vitals Targets
- **LCP (Largest Contentful Paint) < 2.5s:** Preload hero/PDP primary image with `fetchpriority="high"`, serve WebP `srcset`, keep storefront JS under ~40KB gzipped, server-render HTML via Blade.
- **CLS (Cumulative Layout Shift) < 0.1:** Explicit `width` and `height` + `aspect-[4/5]` on every product image and banner; reserved skeleton height for dynamic drawers/modals.
- **INP (Interaction to Next Paint) < 200ms:** Lightweight Alpine.js reactive state without heavy virtual DOM hydration overhead.

### Accessibility (WCAG 2.1 AA)
- Semantic HTML5 landmarks (`<header>`, `<nav>`, `<main>`, `<aside>`, `<footer>`), single `<h1>` per page.
- Full keyboard navigation (`Tab`, `Escape` to close modals/drawers, `@alpinejs/focus` focus trapping inside Cart Drawer and Modals).
- Minimum `4.5:1` text contrast ratio (verified in both Light and Dark admin themes).
- Proper `aria-label` on icon-only buttons, `aria-live="polite"` for cart/toast feedback, and descriptive `alt` text on all product and editorial images.

