# ANALYTICS ARCHITECTURE — Privacy-First First-Party Visitor Analytics

> **Goal:** Provide accurate, real-time traffic and e-commerce conversion intelligence directly inside the Admin Panel—with zero third-party tracking script bloat, zero ad-blocker loss, and strict respect for user privacy.

---

## 1. Privacy-First Visitor Identification Strategy

We deliberately **avoid** storing raw IP addresses, browser canvas fingerprints, or unnecessary PII in analytics tables:

1. **Daily Rotating Salted Visitor Hash (`visitor_hash`):**
   - Computed server-side as:
     `HMAC-SHA256(daily_rotating_salt, truncated_ip_subnet + "|" + user_agent_family + "|" + accept_language)`
   - The `daily_rotating_salt` rotates automatically every 24 hours via Laravel Scheduler (stored in cache/settings and discarded after rotation).
   - **Result:** Accurately counts **Unique Visitors per day** without storing any reversible IP address or requiring invasive cross-site tracking cookies.
2. **Anonymous Session Hash (`session_hash`):**
   - Stored in a lightweight, first-party `HttpOnly`, `SameSite=Lax` cookie (`_ecom_sid`, 30-minute sliding inactivity window).
   - Groups sequential `page_view`, `product_view`, `add_to_cart`, `begin_checkout`, and `purchase` events into a coherent conversion funnel.
3. **Bot & Noise Filtering:**
   - Excludes known crawlers/bots (`Googlebot`, `Bingbot`, `facebookexternalhit`, `AhrefsBot`, `curl`, headless probes), `/admin/*`, `/webhooks/*`, `/api/*`, static assets, and browser `Sec-Purpose: prefetch` requests.
   - Honors `DNT` / privacy preferences if configured in Admin Settings.

---

## 2. Tracked Metrics & E-Commerce Funnel Events

| Metric / Event | Trigger Point | Stored Fields |
| :--- | :--- | :--- |
| **Active Visitors** | Any storefront page request | Redis Sorted Set `analytics:active_visitors` (member = `session_hash`, score = Unix timestamp; count of members within last 5 minutes) |
| **Total Visitors (Sessions)** | New `session_hash` created | `analytics_sessions` row with `landing_path`, `referrer_domain`, `utm_*`, `device_type`, `browser`, `os` |
| **Unique Visitors** | Distinct `visitor_hash` in period | Aggregated from `analytics_sessions` |
| **Page Views (`page_view`)** | Storefront GET returning 200 HTML | `path`, `occurred_at` |
| **Product Views (`product_view`)** | Product Detail Page (`/product/{slug}`) | `subject_type=Product`, `subject_id`, `value=effective_price` |
| **Add to Cart (`add_to_cart`)** | `AddToCartAction` succeeds | `subject_type=Product`, `subject_id`, `value=line_total`, `meta_json={variant_id, qty}` |
| **Checkout Started (`begin_checkout`)** | Checkout page load with non-empty cart | `value=cart_subtotal`, `meta_json={items_count}` |
| **Purchase (`purchase`)** | Order confirmed (`OrderPlaced` event) | `subject_type=Order`, `subject_id`, `value=grand_total`, `meta_json={payment_method, coupon}` |
| **Internal Search (`search`)** | Storefront `/search` query | `meta_json={query, results_count}` (helps identify zero-result demand!) |

### Conversion Rates Computed
- **Product-to-Cart Rate:** `(Sessions with add_to_cart / Sessions with product_view) * 100`
- **Cart-to-Checkout Rate:** `(Sessions with begin_checkout / Sessions with add_to_cart) * 100`
- **Checkout-to-Purchase Rate:** `(Sessions with purchase / Sessions with begin_checkout) * 100`
- **Overall Store Conversion Rate:** `(Sessions with purchase / Total Sessions) * 100`

---

## 3. Non-Blocking Ingestion Pipeline (Zero Impact on Page Speed)

Analytics must never slow down customer page loads:

```text
Storefront HTTP Request
  -> TrackVisitorAnalyticsMiddleware (lightweight <1ms check: skip bots/admin)
  -> Updates Redis active visitor timestamp (fire-and-forget, or DB fallback locally)
  -> Dispatches RecordAnalyticsEvent::dispatch($payload)->onQueue('low')
  -> Customer receives Blade HTML immediately (no synchronous analytics DB writes on hot path)

Background Queue Worker (`low` queue)
  -> Upserts `analytics_sessions` (updates `last_activity_at`)
  -> Inserts `analytics_events` row
  -> Increments product `views_count` (batched or atomic increment for `product_view`)
```

---

## 4. Aggregation, Retention & Dashboard Performance

Querying millions of raw `analytics_events` rows directly on every Admin Dashboard load would degrade MySQL performance over time. Therefore:

1. **Hourly & Daily Rollup Command (`analytics:aggregate`):**
   - Scheduled every hour (updates today's row) and finalized nightly for yesterday into `analytics_daily_summaries`.
   - Stores pre-computed totals (`total_visitors`, `unique_visitors`, `page_views`, `product_views`, `add_to_carts`, `checkouts`, `purchases`, `revenue`) plus `breakdown_json` (top 20 referrers, UTM campaigns, landing pages, device splits, browser splits).
2. **Fast Admin Reporting:**
   - Date ranges of 7d / 30d / 90d / 12m read directly from `analytics_daily_summaries` in <10ms.
   - Live "Today" metrics combine today's rollup + Redis active visitor count.
3. **Data Retention Policy:**
   - Raw `analytics_events` and `analytics_sessions` are pruned after **90 days** (configurable in Settings) via `analytics:prune` scheduled weekly.
   - `analytics_daily_summaries` is retained indefinitely (tiny footprint: ~365 rows/year) for year-over-year business comparisons.

