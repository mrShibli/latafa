Latapa Fully Dynamic E-Commerce Plan (Expanded)

Storefront already exists. This plan turns it into a complete operations system from /admin—not only CRUD, but catalog science, size/stock truth, COD ops for Bangladesh, CMS, SEO, auth, and Meta ads readiness.

Locked defaults





Admin: Filament v4 at /admin, Latapa tokens (canvas/ink/accent), minimal chrome



Catalog truth: Categories + Fabrics + Tags + Marketing Collections/Edits + Products



Size truth: reusable Size Charts + per-product size availability + stock rules for unstitched vs stitched



Auth: phone/email+password + Google + Facebook (Socialite)



Roles: super_admin, order_manager, content_editor



Ads: Meta Pixel + CAPI + Facebook product catalog feed (no in-app campaign creator)



Media: Filament upload → disk, WebP, required alt for SEO



Notifications: Email + SMS templates for COD confirm and status updates



What was missing before (now included)

From your asks + e-com experience gaps that the prior plan under-specified:





Size management as its own module (charts + product sizes)—not just a hardcoded XS–XL UI



Catalog depth: Fabrics taxonomy, Tags, seasonal Collections/Edits (beyond Category)



Stock with movements, reserved COD, low-stock, back-in-stock alerts



Returns/exchanges workflow + stock restore



Payment methods toggle from admin (COD/bKash/Nagad/Card)



Invoices, staff roles, dashboard KPIs



Wishlist, FAQ CMS, Menus



SMS/Email notifications (critical for BD COD)



CSV import/export, activity log, duplicate product, soft deletes



Collection page filter/sort/promo controls from admin



Module map

flowchart TB
  subgraph catalog [Catalog]
    Cat[Categories]
    Fab[Fabrics]
    Tag[Tags]
    Col[Collections Edits]
    Prod[Products]
    Size[Size Charts]
    Stock[Stock Movements]
  end
  subgraph sales [Sales Ops]
    Ord[Orders]
    Pay[Payment Methods]
    Del[Delivery Courier]
    Ret[Returns Exchanges]
    Coup[Coupons]
    Inv[Invoices]
  end
  subgraph people [Customers]
    Cust[Customers]
    Wish[Wishlists]
    Msg[Contact Inbox]
    Notif[SMS Email Templates]
  end
  subgraph content [Content SEO]
    Site[Site Settings]
    Pages[Page Sections]
    Seo[SEO Scripts Sitemap]
    Ads[Meta Pixel CAPI]
  end
  Prod --> Size
  Prod --> Stock
  Ord --> Stock
  Ord --> Del
  Ord --> Notif
  Prod --> Seo
  Pages --> Site



Phase 0 — Admin foundation + Dashboard





Filament + Media Library + Socialite; theme Latapa colors.



Staff roles: super_admin, order_manager, content_editor.



Seed admin@latapa.com.



Dashboard: today/7d/30d revenue (BDT), orders, AOV, COD pending confirm, low stock, unfulfilled, new messages, top products.



Nav groups: Dashboard · Catalog · Sales · Customers · Content · SEO and Marketing · System.



Phase 1 — Catalog management

Categories (powers /collections/{slug})

Fields: name, slug, description, image, banner, sort, is_active, show_in_nav, show_on_home, SEO, optional intro/empty-state override.

Collection page admin controls: header media/copy, enabled filters (price, fabric, stitching, size, tag), default sort, SEO, optional promo strip.

Fabrics taxonomy

Admin-managed fabrics (Lawn, Chiffon…) for filters + product FK.

Tags

New In, Restocked, Festive, etc.—quiet merchandising (no neon badges).

Collections / Edits

Seasonal marketing catalogs (/edits/{slug}) with hero + product pivot/sort—separate from category tree.

Products (full admin tabs)

General · Media · Pricing · Sizes and Stock · Stitching · Content · Related · SEO

Key fields: SKU, status, featured/bestseller/new, compare_at price, stitch prices, gallery+hover+video+alt, related M2M, publish schedule, soft delete, duplicate action.

CSV import/export for bulk catalog.



Phase 2 — Size management (first-class)

Size Charts

Reusable charts (Pret Standard, etc.) with rows XS–XXL/custom: chest, waist, hip, kameez, sleeve, trouser, shoulder, armhole; inch/cm.

Size Guide page links chart(s) + CMS tailoring copy.

Product sizes

product_sizes: size_code, enabled, optional per-size stock.

Stock decision (locked):





Unstitched: decrement products.stock_qty



Custom stitched: size required; also decrement products.stock_qty (fabric reserved); size recorded on line item



Optional later: track_finished_skus per product for true per-size finished inventory

Customer saved measurements remain on account; usable at stitch checkout.



Phase 3 — Stock / inventory





stock_movements (sale, restock, adjustment, return, cancel_restore)



On-hand / reserved / available; low-stock filter + dashboard widget



Oversell protection at checkout



Back-in-stock alert list (stock_alerts)



Phase 4 — Sales ops

Orders

Pipeline: pending_confirmation → processing → quality_checked → shipped → delivered / cancelled / returned.
COD high-value threshold → force confirm. Staff notes. Payment status unpaid/paid/refunded. Resend notification.

Payment methods

Admin enable/disable COD, bKash, Nagad, Card + instruction text. Checkout reads DB.
No live gateway capture in v1—trx reference + mark paid manually.

Delivery

Shipping zones/fees; courier name/tracking URL; packing slips; SLA copy from settings.

Returns / exchanges

return_requests with approve/reject → stock restore.

Coupons + Invoices

Dynamic coupons; printable invoice for admin + customer account.



Phase 5 — Customers and communications





Customers: LTV, notes, COD blacklist, addresses, measurements, auth providers



Wishlist (storefront + admin demand signal)



Contact inbox persisted



Notifications: Email + SMS templates for placed/confirmed/shipped/delivered/cancelled; admin notification settings; notification_logs



Phase 6 — Content CMS (each page)

Site Settings: logo, favicon, announcement, contacts, social, OG default, COD threshold, copyright.

Menus: header/footer link columns (admin-managed).

Sections: Home, Collection defaults, About, Contact, Size Guide, Policies, FAQ (new), Auth side image—schema-fixed to current Latapa UI.



Phase 7 — SEO

Per-entity SEO; scripts (GTM/GA4/custom); sitemap.xml; robots.txt; redirects; required image alt; JSON-LD (Organization, WebSite, Product, Breadcrumb, CollectionPage, FAQPage).



Phase 8 — Auth

Password + Google + Facebook Socialite; account linking; admin on/off toggles; secrets in .env.



Phase 9 — Meta / Facebook boost

Admin menu: Pixel ID, CAPI token/test code, catalog feed URL, domain-verify checklist, privacy URL.

Events: PageView, ViewContent, Search, AddToCart, InitiateCheckout, Purchase (Pixel+CAPI deduped).



Phase 10 — System hygiene

Activity log; soft deletes; duplicate product; CSV import/export; maintenance toggle; failed notification visibility.



Explicit non-goals (v1)

Multi-vendor/warehouse; live bKash/Nagad APIs; in-app Meta campaign creator; drag-drop page builder; public star ratings on cards (aesthetic); full BN/EN i18n.



Build order





Admin + roles + dashboard + Site Settings/Menus



Fabrics, Tags, Categories, Collections/Edits



Size Charts + Product form



Stock movements + storefront checks



Orders, payments, shipping, invoices



Returns, coupons, deliveries



Customers, wishlist, contact, notifications



Page CMS including FAQ



SEO stack



Socialite



Meta Pixel/CAPI/feed



CSV + activity log



Testing pass



Testing plan

Feature: publish visibility; filters; size required on stitch; stock lock; coupon/shipping math; returns restore stock; wishlist; notifications faked; sitemap/robots; Socialite mock; CAPI payload; role permissions.

Browser: admin→storefront catalog; full checkout→track; CMS edits; payment toggle; low stock widget; OAuth buttons; feed + Pixel in source.

SEO/Ads QA: titles/H1/OG/JSON-LD; Events Manager + CAPI dedupe.



Success criteria

Ops runs catalog, sizes, stock, orders, delivery, returns, customers, content, SEO, and ads settings without deploys; social logins work; Meta boost stack ready; tests + smoke checklist pass.