# Latafa SEO kit

This folder is the working set for search SEO — strategy, checklists, and audit reports.

| File | Purpose |
| --- | --- |
| `01-strategy.md` | Audience, intent, and keyword groups |
| `02-technical-checklist.md` | Indexing, sitemap, canonical, hreflang, structured data, speed |
| `03-on-page-rules.md` | Titles, descriptions, headings, alt text, URLs |
| `04-keyword-map.md` | Which page targets which keywords |
| `05-recommendations.md` | Prioritised next actions (including off-site) |
| `RUN-SEO-AUDIT.md` | Step-by-step audit an AI or human can follow |
| `reports/` | Dated output from `php artisan seo:audit --write` |

## How to run an audit

1. **Admin:** Marketing & SEO → SEO → **Run SEO audit**
2. **CLI:** `php artisan seo:audit --write`
3. **AI:** open `RUN-SEO-AUDIT.md` and ask the agent to follow it

Reports land in `seo/reports/`.
