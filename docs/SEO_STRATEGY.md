# SEO STRATEGY — Technical & On-Page Search Architecture

> **Core Principle:** Search engines reward fast, crawlable, semantically structured, original content. No technical system can *guarantee* Google rankings, but this architecture eliminates every technical SEO barrier and gives the store a best-in-class foundation for organic growth.

---

## 1. Why Server-Side Rendering (Laravel Blade) Powers SEO

Unlike client-side SPAs (React/Vue/Angular without SSR) that require Googlebot's two-wave JavaScript rendering queue, **Laravel Blade renders complete, semantic HTML5 on the very first HTTP response**:
- Every `<title>`, `<meta name="description">`, `<link rel="canonical">`, Open Graph tag, `<h1>`, product description, price, availability, breadcrumb, internal link, and `<script type="application/ld+json">` block is immediately present in the raw HTML payload.
- Alpine.js is used strictly for progressive UI interactivity (variant switching, cart drawer, modals, filter drawers) and never hides core crawlable text or links behind JS-only rendering.
- Fast Time to First Byte (TTFB) via OPcache, Redis caching, and eager-loaded queries directly supports crawl budget efficiency and Core Web Vitals.

---

## 2. URL Architecture & Canonical Strategy

### Clean, Permanent URL Patterns
| Page Type | URL Structure | Canonical Rule |
| :--- | :--- | :--- |
| Homepage | `/` | Self-referencing `https://domain.com/` |
| Product Detail | `/product/{slug}` | Self-referencing flat slug (immune to category restructuring) |
| Category / Subcategory | `/category/{slug}` (or `/category/{parent}/{child}`) | Self-referencing clean path (strips tracking/sort params) |
| Brand Archive | `/brand/{slug}` | Self-referencing |
| Blog Post | `/blog/{slug}` | Self-referencing |
| CMS Page | `/{slug}` (e.g., `/about`, `/privacy-policy`) | Self-referencing |
| Filtered / Sorted Shop | `/shop?size=L&color=black&sort=price_asc` | Canonical points to base `/shop` or `/category/{slug}`; `noindex,follow` when multiple faceted filters or sort params are active to prevent index bloat |
| Internal Search | `/search?q=...` | Always `noindex,follow` |
| Utility / Transactional | `/cart`, `/checkout`, `/account/*`, `/login`, `/register`, `/track-order` | Always `noindex,nofollow` |

### Slug & Redirect Discipline
- Slugs are auto-generated in lowercase hyphenated ASCII (`Str::slug()`), editable by admins, and enforced unique.
- **Automatic 301 Redirect on Slug Change:** When an admin changes the slug of a published Product, Category, Brand, or Blog Post, a Model Observer automatically inserts a `301` row in `redirects` pointing the old URL to the new URL—preserving all existing backlinks and search equity.

---

## 3. Dynamic Metadata & Social Tags (`SeoMetaResolver`)

Every indexable model (`Product`, `Category`, `Brand`, `BlogPost`, `Page`) has a `morphOne(SeoMeta::class, 'seoable')` relationship.

### Resolution Cascade
1. Explicit value stored in `seo_meta` (highest priority).
2. Configurable global template in `settings` (e.g., Product title template: `{product_name} — Buy Online in Bangladesh | {site_name}`, Description template: `Shop {product_name} by {brand_name} at ৳{price}. {short_description}`).
3. Safe site-wide default fallback.

### Meta & Social Tags Rendered in `layouts/storefront.blade.php`
- `<title>` (target 50–60 chars, character counter shown in admin UI)
- `<meta name="description">` (target 140–160 chars, live SERP preview in admin UI)
- `<link rel="canonical" href="...">`
- `<meta name="robots" content="index,follow">` (or per-entity `noindex,follow` / `noindex,nofollow`)
- **Open Graph:** `og:type` (`product`, `article`, `website`), `og:title`, `og:description`, `og:url`, `og:image` (1200x630 WebP/JPEG), `og:site_name`, `product:price:amount`, `product:price:currency` (`BDT`)
- **Twitter Cards:** `twitter:card` (`summary_large_image`), `twitter:title`, `twitter:description`, `twitter:image`

---

## 4. Structured Data (JSON-LD via `SchemaBuilder`)

Server-rendered `<script type="application/ld+json">` blocks validated against Schema.org and Google Rich Results guidelines:

1. **Organization & WebSite Schema (Homepage / Global):**
   - `Organization`: Brand name, logo URL, contact phone/email, social `sameAs` links, Bangladesh address.
   - `WebSite`: `SearchAction` (`target: /search?q={search_term_string}`) for Sitelinks Searchbox eligibility.
2. **Product Schema (Product Detail Page):**
   - `Product` with `name`, `image[]`, `description`, `sku`, `brand` (`Brand`), `offers` (`Offer` or `AggregateOffer` for variable pricing with `priceCurrency: "BDT"`, `price`, `availability` mapped to `InStock` / `OutOfStock` / `PreOrder`, `url`, `itemCondition: NewCondition`).
   - `aggregateRating` & `review[]` included *only* when the product has at least 1 approved review (follows Google's structured data spam policies).
3. **BreadcrumbList Schema (All inner pages):**
   - Mirrors visible UI breadcrumbs (`Home -> Men -> Shirts -> Slim Fit Oxford Shirt`).
4. **Article / BlogPosting Schema (Blog Posts):**
   - `headline`, `image`, `author`, `publisher`, `datePublished`, `dateModified`, `mainEntityOfPage`.

---

## 5. XML Sitemaps & `robots.txt`

### Segmented XML Sitemap Index (`/sitemap.xml`)
Generated asynchronously via scheduled Artisan command (`seo:generate-sitemap`, daily + on-demand admin button) and cached/stored statically for instant serving:
- `/sitemap.xml` — Sitemap Index linking to:
  - `/sitemaps/pages.xml` (Homepage, Shop, active CMS pages)
  - `/sitemaps/categories.xml` (Active, indexable categories)
  - `/sitemaps/brands.xml` (Active, indexable brands)
  - `/sitemaps/products-1.xml` (Published, indexable products — chunked at 10,000 URLs/file with `<lastmod>` and `<image:image>` extensions)
  - `/sitemaps/blog.xml` (Published blog posts)
- Automatically excludes `noindex`, `draft`, `archived`, and soft-deleted entities.

### Dynamic `robots.txt` (`/robots.txt`)
Served via Laravel controller (cached in Redis) and editable from Admin SEO Management, defaulting to:
```txt
User-agent: *
Disallow: /admin/
Disallow: /cart
Disallow: /checkout
Disallow: /account/
Disallow: /search
Disallow: /api/
Allow: /

Sitemap: https://your-domain.com/sitemap.xml
```

---

## 6. Pagination, Image & Faceted Navigation SEO

- **Pagination SEO:**
  - Clean page URLs (`/category/mens-shirts?page=2`).
  - Self-referencing canonical on each paginated page (`?page=2` canonicalizes to `?page=2`, NOT page 1, per Google's current guidance).
  - Dynamic title suffix on page 2+: `Men's Shirts — Page 2 | Brand Name` to avoid duplicate title warnings.
  - Category SEO description rendered only on Page 1 to prevent duplicate thin copy across pages.
- **Image SEO:**
  - Descriptive SEO filenames or clean structured paths + mandatory/fallback `alt` text (`product_images.alt_text`, defaulting to `{product_name} - {color_or_view}` if left blank).
  - Modern WebP format, responsive `srcset`, `loading="lazy"` below the fold, `fetchpriority="high"` on hero/PDP primary LCP image, explicit `width` and `height` attributes.
- **Faceted Filter Crawl Control:**
  - Single-category and single-brand archives are crawlable and indexable.
  - Multi-parameter filter combinations (`?size=L&color=blue&price_min=500&sort=newest`) output `<meta name="robots" content="noindex,follow">` and canonicalize to the clean parent archive, preventing crawl-budget waste.

---

## 7. 301 Redirects & Admin SEO Governance

- **`redirects` Table + `HandleSeoRedirectsMiddleware`:**
  - Supports exact path matching for `301` (Permanent) and `302` (Temporary).
  - Prevents redirect loops and self-redirects at validation time.
  - Tracks `hits_count` and `last_hit_at` (queued/batched update) so admins know which legacy URLs still receive traffic.
- **Built-in Admin SEO Health Auditor:**
  - Surfaces actionable lists: Products missing custom meta descriptions, images missing ALT text, duplicate meta titles, and products out of stock for >30 days (suggesting keep-with-alternatives or 301 redirect rather than abrupt 404).

