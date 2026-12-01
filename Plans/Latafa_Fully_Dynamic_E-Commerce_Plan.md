Latafa Fully Dynamic E-Commerce Plan

Source storefront already exists (Blade + Alpine + session cart). Missing: admin, CMS, social auth, SEO ops, ads tooling.

Locked defaults





Admin: Filament v4 at /admin (clean tables/forms; Latafa ink/canvas theme tokens)



Page CMS: section schemas mapped to existing Blade UIs (not freeform page-builder)



Auth: keep phone/email+password; add Laravel Socialite for Google + Facebook



Ads: Admin stores Meta Pixel ID, Conversions API token, test event code, catalog feed toggle—not full Ads Manager API



Media: Spatie Media Library or Filament FileUpload → storage (WebP conversion on upload)



Roles: single admin users table flag / is_admin for v1 (no multi-tenant)



Current vs target

flowchart LR
  subgraph now [Now]
    Blade[Hardcoded Blade pages]
    Seed[Seeded products]
    SessionCart[Session cart orders]
  end
  subgraph target [Target]
    FilamentAdmin[Filament Admin]
    CMS[Site settings plus page sections]
    Catalog[Categories Products Stock]
    Ops[Orders Delivery Customers]
    SEO[SEO scripts sitemap robots]
    AuthSocial[Password Google Facebook]
    Pixel[Meta Pixel plus CAPI]
  end
  FilamentAdmin --> CMS
  FilamentAdmin --> Catalog
  FilamentAdmin --> Ops
  FilamentAdmin --> SEO
  FilamentAdmin --> Pixel
  CMS --> Blade
  Catalog --> Blade
  AuthSocial --> Blade



Phase 0 — Admin foundation





Install Filament + Spatie Media Library + Socialite.



Add users.is_admin, seed first admin (admin@latafa.com).



Theme Filament: canvas #FAF8F5, ink #1C1B1A, accent #8C6D46, hairline borders—minimal chrome.



Navigation groups (fixed):





Catalog — Categories, Products, Inventory



Sales — Orders, Deliveries, Coupons/Promos



Customers — Customers, Contact inquiries



Content — Site Settings, Home, About, Contact, Size Guide, Policies, Announcement



SEO & Marketing — SEO pages, Scripts, Sitemap/Robots, Meta Pixel / Ads



System — Admins, Media library

Key files: app/Providers/Filament/AdminPanelProvider.php, app/Filament/Resources/*



Phase 1 — Catalog, stock, media (dynamic shop)

Domain upgrades

Extend existing [Product](app/Models/Product.php) / [Category](app/Models/Category.php):







Field



Purpose





stock_qty



integer stock





low_stock_threshold



admin alert





is_featured / is_bestseller



home grids





status



draft/published





meta_title, meta_description, og_image



per-product SEO





seo_keywords



optional





Category: image, is_active, meta_*



collection hero

Stock rules: decrement on order place (COD reserved); restore on cancel; block add-to-cart when stock_qty < 1 (or allow backorder flag later).

Filament resources





CategoryResource: name, slug auto, description, image, sort, SEO



ProductResource: multi-image gallery, hover image, fabric, prices, stitching, sizes JSON, stock, status, SEO tabs



Inventory page: bulk adjust stock + history table stock_movements (type, qty, reason, order_id)

Storefront impact: Home featured/bestsellers from DB; Collection images from category; PDP gallery from media.



Phase 2 — Orders, delivery, customers, promos

Orders (Sales)

Filament OrderResource on existing [Order](app/Models/Order.php) / [OrderItem](app/Models/OrderItem.php):





List filters: status, payment, district, date



Detail: items, address, payment, promo



Actions: mark Quality Checked → Handed to Courier → Delivered; set courier_name, courier_tracking_url, tracking number



Print packing slip (simple Blade PDF/view)

Delivery management

Dedicated Deliveries view (same orders filtered by status in shipped/processing) + courier fields. Dhaka vs outside rates move from hardcoded [BangladeshDistricts](app/Support/BangladeshDistricts.php) into ShippingZones admin settings (fee table).

Customers

CustomerResource = User where !is_admin: orders count, phone, addresses, measurements; soft notes.

Contact inquiries

Persist contact form to contact_messages (name, contact, order_id, message, status); Filament inbox.

Promos

Replace hardcoded LATAFA10 with coupons table (code, type %, fixed, min order, usage limit, active dates).



Phase 3 — Site settings + section CMS (each page dynamic)

Global Site Settings (singleton)

Logo (header/footer), favicon, brand name, announcement bar text/on-off, default OG image, contact WhatsApp/phone/email/hours, social links, currency label BDT.

Page section model

pages (slug, title, is_published) + page_sections (page_id, key, sort, content JSON, is_visible).

Each storefront page gets a fixed section schema matching current UI—admin edits fields, Blade reads $page->section('hero').

Section inventory (what admin manages per page)

Home /





hero — background image, eyebrow, title (LATAFA), subtitle, CTA label/URL



categories_strip — title, which categories / auto all



featured_products — title, source (featured|latest), limit



lookbook — title, subtitle, 3 image slots (+ optional video URL)



SEO + Organization JSON-LD fields

Collection /collections/{slug} (category-driven + optional overrides)





Header uses Category name/description/image from Catalog



collection_defaults — empty-state copy, filter labels



Per-category SEO from Category resource

Product Detail — mostly Product fields; global accordion defaults in settings: Care blurb, Delivery/Return blurb templates

About /about





manifesto — eyebrow, H1, body



block_edit — image + title + body (50/50)



block_craft — surface band image + title + body



cta — title, body, button

Contact /contact





intro — title, body



channels — WhatsApp number/message, phone, email, hours (can sync from Site Settings)



form — success message

Size Guide /size-guide





intro



size_chart — JSON rows XS–XXL (editable table in Filament)



tailoring_guide — measure steps + unstitched yardage text

Policies /policies/{slug}





One Page per slug: delivery-returns, privacy, terms



Sections = TOC headings + rich text bodies (replace hardcoded policy Blade)

Auth screens — optional left image URL from settings

Implementation pattern:

{{-- home.blade.php --}}
@php $hero = $home->section('hero'); @endphp
<h1>{{ $hero['title'] ?? 'LATAFA' }}</h1>



Phase 4 — Customer auth (password + Google + Facebook)





Keep current phone/email password auth ([AuthController](app/Http/Controllers/AuthController.php)).



Add Socialite; social_accounts or users.google_id / users.facebook_id.



Routes: /auth/{provider}/redirect, /auth/{provider}/callback (google, facebook).



Login/Register UI: underline links + “Continue with Google/Facebook” buttons.



Account linking: if email matches existing user, attach provider.



Admin: Social login on/off toggles + Client ID/Secret via .env (Admin Marketing shows “configured?” status, not raw secrets in DB for security—secrets stay in .env).



Phase 5 — SEO system (admin-managed)

Data





seo_meta morph or page/product/category columns (already planned)



seo_scripts — head/body_start/body_end snippets (GA4, GTM, custom), enable per env



Dynamic sitemap.xml (products, categories, static pages) regenerated nightly or on publish



Dynamic robots.txt from admin textarea + sitemap URL



Canonical + OG + Twitter already in [x-seo.meta](resources/views/components/seo/meta.blade.php)—feed from DB



JSON-LD builders: Organization, WebSite, Product, BreadcrumbList, CollectionPage from live data

Admin SEO & Marketing menus





Per-entity SEO tab (product/category/page)



Global scripts manager



Sitemap preview + “Ping” note



Robots editor



Redirects table (from_path, to_path, code) for broken links after slug changes

Storefront head

[layouts/app.blade.php](resources/views/layouts/app.blade.php): inject enabled head scripts; body stacks for Pixel/noscript.



Phase 6 — Facebook / Meta ads connection (admin + guidelines)

What to connect (Laravel ↔ Meta)







Piece



Why



Admin field





Meta Pixel ID



Browser events for boost/optimization



pixel_id





Conversions API (CAPI) token + Pixel ID



Server events (Purchase, etc.) bypass adblock



capi_access_token, capi_test_code





Domain verification



Meta Events Manager



checklist doc in admin





Product Catalog feed



Dynamic ads / Advantage+ catalog



/feeds/facebook-catalog.csv generated from products





Facebook Login app



Customer Facebook auth (separate from Pixel)



Socialite .env





Domain + HTTPS + privacy policy URL



Required before boost



Site settings

Events to fire (Pixel + CAPI mirrored)





PageView (all)



ViewContent (PDP)



Search



AddToCart



InitiateCheckout



Purchase (order success—value BDT, currency, contents[])

Admin page Meta Pixel / Ads: status indicators, event test button (logs last CAPI response), catalog feed URL copy, setup checklist (verify domain, create Pixel, add payment method in Ads Manager, boost with Pixel audience).

Out of scope for v1: creating campaigns inside Laravel (use Meta Ads Manager); only connect measurement + catalog.



Phase 7 — Storefront wiring checklist





Replace hardcoded home/about/contact/policy/size-guide copy with CMS sections



Logo/announcement from Site Settings in navbar/footer



Cart respects stock; checkout uses ShippingZones + Coupon model



Order success + CAPI Purchase



SEO components read DB; scripts render



Sitemap route + robots route



Implementation order (build sequence)





Filament panel + admin user + Site Settings (logo/announcement)



Category/Product/Stock resources + media; wire storefront catalog



Order/Delivery/Customer/Contact/Coupon resources



Page sections CMS → Home, About, Contact, Size Guide, Policies



SEO meta/scripts/sitemap/robots/redirects



Socialite Google + Facebook



Meta Pixel + CAPI + catalog feed



Testing pass (below)



Testing plan (after implementation)

Automated (PHPUnit / Feature)





Product publish/hide from storefront



Stock decrement on order; cannot oversell



Coupon apply/reject



Checkout creates order + items



Order status transitions set timestamps



Contact message persists



SEO sitemap contains published product URLs



robots.txt returns admin content



Socialite callback creates/links user (mocked provider)



CAPI payload built for Purchase (HTTP fake)



Admin policies: non-admin cannot access /admin

Manual / Browser smoke





Admin CRUD category → appears on home strip



Upload product images → PDP gallery/hover



Edit home hero → storefront reflects without deploy



Edit about/contact sections



Place COD order → admin sees it → mark shipped → track-order timeline



Login password + Google button redirect



Pixel helper present in page source; Purchase on success page



Catalog feed downloads valid CSV



Mobile: checkout, cart drawer, admin tables responsive enough

SEO QA





Unique title/H1 per key template



Canonical absolute



Product JSON-LD validates (Rich Results mental check)



OG image absolute URL



Noindex drafts

Ads QA





Events Manager Test Events sees PageView/ViewContent/AddToCart/Purchase



CAPI event_id matches Pixel for deduplication



Explicit non-goals (keep admin minimal)





Multi-vendor marketplace



Full payment gateway capture (bkash/nagad APIs)—keep method recording + admin mark paid



In-app Meta campaign creator



Visual drag-drop page builder



Multi-language i18n (BN/EN) in v1—schema ready later



Success criteria





Non-developer can run catalog, stock, orders, delivery, customers from /admin



Home/About/Contact/Size Guide/Policies/logo/announcement editable without code



SEO + sitemap/robots/scripts manageable in admin



Customers can use password, Google, or Facebook login



Meta Pixel + CAPI + catalog feed ready for Facebook boost



Feature tests green + manual smoke checklist signed off

