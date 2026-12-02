# Run SEO audit (AI-ready)

Follow these steps in order. Prefer the Artisan command for the automated half, then finish the manual checks.

## Automated

```bash
php artisan seo:audit --write
```

Or in admin: **Marketing & SEO → SEO → Run SEO audit**.

Open the newest file in `seo/reports/`.

## Manual checks (AI or human)

1. Open `/`, `/bn/`, a product EN URL, and the matching `/bn/products/...` URL.
2. View source: confirm canonical, hreflang en/bn/x-default, one H1, og:locale.
3. Open `/search?q=test` and `/track-order` — confirm `noindex`.
4. Open `/sitemap.xml` — confirm recent generation and `/bn` entries.
5. Open `/robots.txt` — confirm Sitemap absolute URL and Disallow private paths.
6. Open `/feeds/facebook-catalog.csv` — confirm `image_link` values are absolute and load.
7. Spot-check 3 product pages for JSON-LD Product + BreadcrumbList.
8. Compare report warnings against `02-technical-checklist.md` and tick items.

## Output

Append a short summary to the report:

- What failed
- What to fix first
- Owner (dev / content / marketing)
