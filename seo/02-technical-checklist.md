# Technical SEO checklist

- [ ] HTTPS on live domain; `APP_URL` matches the public host
- [ ] `/robots.txt` allows public catalog; disallows `/account`, `/checkout`, `/login`, `/admin`
- [ ] `/sitemap.xml` regenerates nightly and after publish events
- [ ] Sitemap includes English and `/bn` URLs
- [ ] Canonical on every public page
- [ ] `hreflang` pairs on every public page
- [ ] Search, track-order, account, checkout are `noindex`
- [ ] Product JSON-LD uses real stock availability
- [ ] Facebook catalog feed image URLs are absolute and resolve
- [ ] Redirects for retired URLs; 404 hit log reviewed monthly
- [ ] Core images compressed; hero loads with priority
- [ ] Mobile viewport and tap targets OK on storefront and admin PWA
