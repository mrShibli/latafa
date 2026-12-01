# Project: LATAFA (Luxury Pakistani Ethnic Wear & Pret E-Commerce)
**Tech Stack:** Laravel (Latest Version), Blade Templates, Tailwind CSS, Alpine.js, Lenis (Smooth Scroll), Vanilla JS.
**Core Aesthetic:** Quiet Luxury, Editorial, Warm Minimalist, High-Fashion Pakistani Atelier (Inspired by Mushq, Nureh, and Sabyasachi web aesthetics).

---

## 1. Anti-Patterns (STRICTLY AVOID)
To maintain a luxury editorial feel, the AI MUST NOT generate:
- Heavy drop shadows (`shadow-lg`, `shadow-xl`), thick borders, or boxy card layouts.
- Bright neon colors, harsh pure white (`#FFFFFF`), or cheap e-commerce badges (e.g., red "HOT", "50% OFF" starbursts).
- Cluttered grids with excessive text, star ratings on product cards, or aggressive popups.
- Janky transitions or default browser scrollbars.

---

## 2. Color System & Visual "Thickness" (Tactile Warmth)
Use a warm, organic paper-like palette that gives visual depth and "thickness" without heavy borders:
- **Primary Canvas (Background):** `#FAF8F5` (Warm Alabaster / Off-White)
- **Secondary Surface (Cards/Drawers/Modals):** `#F2EDE4` (Raw Silk / Warm Linen)
- **Subtle Divider / Hairline Border:** `1px solid rgba(28, 27, 26, 0.08)` (Ultra-thin tactile hairline)
- **Primary Ink (Headings & Main Text):** `#1C1B1A` (Deep Charcoal)
- **Muted Ink (Subtitles, Fabric info, Meta):** `#6E6A66` (Warm Taupe Gray)
- **Luxury Accent (Hover states, Active links):** `#8C6D46` (Muted Antique Gold)
- **Primary CTA Button:** Solid `#1C1B1A` background with `#FAF8F5` text, `0px` or `2px` border-radius (sharp editorial edges), transitioning smoothly to `#8C6D46` on hover.

---

## 3. Typography & Hierarchy
Load Google Fonts in `layouts/app.blade.php`:
- **Display & Headings:** `'Cormorant Garamond'` (Weights: 400, 500, 600; Italic 400). Use tight letter-spacing (`-0.02em`) for large hero titles and wide uppercase tracking (`0.15em`) for small section eyebrows.
- **Body, UI & Pricing:** `'Plus Jakarta Sans'` (Weights: 300, 400, 500). Clean, legible, modern luxury sans-serif.

---

## 4. Smooth Scrolling & Micro-Interactions ("The Luxury Vibe")
- **Smooth Scroll:** Integrate **Lenis** (`@studio-freight/lenis`) via Vite for inertial, butter-smooth vertical scrolling across all pages.
- **Image Reveal & Hover:** 
  - All product images must use a `2:3` aspect ratio (`aspect-[2/3]`) with `overflow-hidden` and `bg-[#F2EDE4]` placeholder skeleton.
  - On product card hover: Smoothly crossfade (`opacity-0` to `opacity-100`, `duration-700 ease-out`) from the primary model front-shot to the secondary detail/dupatta shot, accompanied by a subtle `scale-[1.03]` zoom (`duration-1000`).
- **Slide-Over Cart Drawer:** Built with Alpine.js (`x-show`, `x-transition`), featuring a backdrop blur (`backdrop-blur-sm bg-black/20`) and smooth slide-in from the right.

---

## 5. Laravel Blade Architecture (Clean & Modular)
Set up a fresh Laravel installation using Blade Components (`resources/views/components/`):
1. `layouts/app.blade.php`: Master layout with SEO meta stack, JSON-LD schema slot, Lenis initialization, and Alpine.js.
2. `components/navbar.blade.php`: 
   - Top Announcement Bar (`h-8`, `#1C1B1A` bg, `#FAF8F5` text, `text-xs tracking-widest uppercase`).
   - Sticky Navigation (`h-20`, transitions from transparent over hero to `bg-[#FAF8F5]/90 backdrop-blur-md` with a bottom hairline border on scroll). Centered `LATAFA` serif wordmark.
3. `components/product-card.blade.php`:
   - Zero borders, zero shadows.
   - 2:3 Portrait image with dual-image hover swap.
   - Minimal metadata below: Product Title (Serif, `text-lg`), Fabric Subtitle (`text-xs text-[#6E6A66]`), and Price (`BDT X,XXX`, `font-medium`).
   - Subtle "Quick View" or "+ Add" text underline reveal on hover.
4. `pages/home.blade.php`:
   - Full-viewport (`h-[90vh]`) Editorial Hero Banner with subtle parallax and centered minimal typography.
   - Curated Category Strip (Unstitched Lawn, Chiffon Luxe, Ready-to-Wear, Festive Edit).
   - 4-Column Desktop / 2-Column Mobile Product Grid with generous whitespace (`gap-x-6 gap-y-12`).
   - Vertical Video Lookbook / Fabric Motion section (muted auto-playing vertical clips showing fabric drape).
5. `pages/collection.blade.php`:
   - Clean editorial header with category description.
   - Minimalist Slide-out Filter Drawer (Filter by Price Tier: `1,500–3,000`, `3,000–6,000`, `6,000+`; Fabric; Stitching Status) instead of a bulky left sidebar.
6. `pages/product-detail.blade.php`:
   - Left (60% width): Vertical stacked high-res editorial gallery (click to open full-screen lightbox zoom).
   - Right (40% width, `sticky top-28`): Title, Price, Fabric tags, **Unstitched vs. Custom Stitched** toggle selector (Alpine.js reactive pricing), Size selector, Full-width solid CTA button, and clean `1px` hairline Accordions for *Fabric & Measurement Details*, *Care Instructions*, and *Delivery & Return Policy*.

---

## 6. Technical SEO & Performance Blueprint (Laravel Native)
Every Blade view must strictly enforce technical SEO best practices:
- **Semantic HTML5:** Proper `<header>`, `<nav>`, `<main>`, `<article>`, `<section>`, `<footer>`, and single `<h1>` per page.
- **Dynamic Meta & OpenGraph Stack:** Use `@stack('meta')` in `app.blade.php` to dynamically inject `<title>`, `<meta name="description">`, `<link rel="canonical">`, OpenGraph (`og:title`, `og:image`, `og:price:amount`), and Twitter cards from controllers/views.
- **JSON-LD Structured Data:**
  - Homepage: `Organization` & `WebSite` schema.
  - Collection Page: `CollectionPage` & `BreadcrumbList` schema.
  - Product Detail Page: Complete `Product` schema (including `offers`, `priceCurrency: "BDT"`, `availability`, `brand: "Latafa"`, and `sku`).
- **Image Optimization:** Mandatory `loading="lazy"`, explicit `width` and `height` attributes (to prevent CLS), descriptive `alt` tags, and WebP format support.
- **Clean URLs:** Slug-based routing (`/collections/{category:slug}`, `/products/{product:slug}`).

---

## 7. Execution Instructions for Cursor AI
When generating code for this project:
1. Start by configuring `tailwind.config.js` with the exact color tokens and font families defined above.
2. Install and configure `lenis` in `resources/js/app.js` for smooth scrolling.
3. Build reusable, modular Blade components (`<x-product-card />`, `<x-accordion />`, `<x-cart-drawer />`) with Alpine.js interactivity.
4. Keep CSS classes clean, prioritize generous padding/margins (`py-20`, `py-28`), and ensure mobile responsiveness feels like a native luxury iOS app.