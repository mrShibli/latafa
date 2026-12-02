Latafa master roadmap (re-plan, v2)

Every one of your 15 points is in this plan, and so are the problems I found myself while checking the existing code. Each section says what exists now, what will be built, and when it counts as done.

Where each of your points lives





Point 1, search working? - section 1.6 (answer: yes, verified live)



Point 2, admin pagination - section 1.1



Point 3, stock rules and stock management - sections 0.3 and 1.2



Point 4, admin mobile app UI and PWA - sections 3.2 and 3.3



Point 5, hero image crossfade - section 2.5



Point 6, storage management, Server or Cloudflare R2 - section 3.1



Point 7, stock alerts by email and WhatsApp - section 1.3



Point 8, activity log on/off and filters, staff management - sections 2.1 and 2.2



Point 9, two delivery partners, one delivery charge - section 1.4



Point 10 (first), admin features and button organisation, sitemap buttons - section 2.3



Point 10 (second), SEO management, SEO folder, SEO audit - sections 4.1 and 4.2



Point 11, the JSON in page sections - section 2.4



Point 12, content planning and what data I need - section 4.3



Point 13, inbox - section 1.5



Point 14, footer - section 2.6



"Find related problems yourself" - Phase 0 and the "Recommended additions" section

What I verified, and what I could not

Verified by reading the code, querying the database read-only, and opening the storefront in a browser:





/search?q=chiffon loads and returns 2 products (Moonlit Chiffon, Amber Veil).



The footer shows the Wholesale link twice in the Client Care column.



Database size today: 7 orders, 11 products, 7 users, 2 stock movements, 2 stock alerts, 3 inbox messages, 7 activity log rows.



Runtime config: mailer log, queue database, timezone UTC, default filesystem local, APP_URL=http://localhost:8000, no scheduled tasks, no custom commands.



Installed: Laravel 13.44, Filament 4.17, PHPUnit 12.5. No S3 or R2 package.

Not verified:





The admin panel on screen. It needs a login, so I have not seen the pagination layout or any mobile breakage with my own eyes. Section 1.1 and 3.2 start by reproducing them.



The test suite. Running it resets the latafa_testing database and writes files, so I did not run it in plan mode. It is the first step of Phase 0.



Courier APIs end to end. There are no credentials in this environment. Pathao consignments currently send only a free-text address with no city or zone id; whether Pathao accepts that needs a sandbox test (section 1.4).

Decisions already made

Nothing below is left open. Tell me if you want any of them changed.





Stock goes down when the order is placed. Confirm, quality check, shipped and delivered never change stock. Stock comes back automatically on a cancel before courier handover. After the parcel has shipped, stock comes back only when staff press Receive return and confirm the items are sellable. Reason: a courier "returned" status arrives before the parcel does, and returned goods are sometimes damaged.



Point 11 is about JSON. I read "রিজন" as "JSON", because the page editor in Content has a field labelled "Section content (JSON)". The first plan read it as caption generation for Facebook, which I believe was wrong. Section 2.4 is written for JSON.



One delivery charge means the customer pays one fee set by you (Dhaka / outside Dhaka), whichever courier you pick afterwards. The courier's own fee is tracked separately as your cost.



SMTP credentials go in .env, since you said you will hand them to me. The admin gets a "Send test email" button and editable sender name. R2 credentials go in the admin panel, as you asked.



Language URLs: English stays on the current URLs, Bangla moves to /bn/.... Today both languages share one URL and are switched by session, so search engines can only ever index one of them.



One new package: league/flysystem-aws-s3-v3, required for R2. No other dependency is added.



Stock stays per product, not per size. Sizes are for custom stitching from the same fabric, so one quantity per product is correct for now.



Two new top-level folders: seo/ and content-plan/, because you asked for an SEO folder with files in it.



Phase 0 - Safety net and urgent fixes

These are bugs in what already exists. They come first because Phases 1 to 4 build on top of them.

0.1 Baseline and cleanup





Run the full test suite and record the result before changing anything.



storage/app/public/catalogs holds 1,725 PDF files, 625 MB, for a shop with 11 products. [CatalogPdfService::buildFromImages](app/Services/CatalogPdfService.php) writes a new timestamped file on every product save and never deletes the previous one. The one-per-second timestamps suggest automated runs (tests or seeding) are doing most of it, since only 2 test files fake storage. To confirm when the suite runs.



Fix: one PDF per product, replaced on rebuild; tests use a fake disk; an Artisan command deletes PDFs no product points to (dry run first, then real).



[storage/app/public/.gitignore](storage/app/public/.gitignore) un-ignores catalogs/, so those 625 MB would be committed by a plain git add. Remove that exception.

0.2 Privacy and security





Customer phone numbers leak. [OrderController::success](app/Http/Controllers/OrderController.php) redirects any visitor without the session token to /track-order?number=...&phone=<the customer's phone>. Order numbers are sequential (LTF-1049, LTF-1050...), so anyone can walk through them, collect phone numbers, and then open each order's details. Fix: redirect to the tracking form with the number only.



Courier webhooks are open. [PathaoWebhookController](app/Http/Controllers/Webhooks/PathaoWebhookController.php) and [SteadfastWebhookController](app/Http/Controllers/Webhooks/SteadfastWebhookController.php) accept every request when no webhook secret is saved, so anyone can mark an order delivered or returned. Fix: reject when no secret is configured, stop accepting the secret in the URL, and match each courier's documented signature method (to be checked against their current docs).



No rate limiting on storefront login, register, contact, wholesale, stock alert, track order, cart or checkout. Add throttles to all of them and a honeypot field on the three public forms.



Every active coupon code is printed into the checkout page ([CheckoutController::show](app/Http/Controllers/CheckoutController.php) sends them to the browser, and the page shows "Try CODE for a discount"). Add a "Show on checkout" switch per coupon; only those are sent. Private codes stay private.



Meta CAPI token is stored unencrypted in settings, while courier secrets are encrypted. Encrypt it the same way.



No password reset for customers. Add forgot-password by email (needs SMTP from 0.4).



Before go-live: APP_DEBUG=false, real APP_URL, HTTPS.

0.3 Stock and order accuracy

Current behaviour, verified in code:





Checkout checks stock before the transaction and without locking the row, so two customers can buy the last piece. [Product::adjustStock](app/Models/Product.php) then clamps at zero, which hides the oversell and records a movement that does not match the real change.



The same product in two cart lines (unstitched plus stitched) is checked line by line, so the combined quantity can exceed stock.



Stock is not restored when: an order is cancelled from the Edit Order form; a courier webhook or refresh sets returned; Steadfast reports cancelled; an order is deleted.



Stock can be restored twice: cancel an order, then approve a return on it.



Orders created in admin and line items added, edited or deleted in admin ([OrderItemsRelationManager](app/Filament/Resources/Orders/RelationManagers/OrderItemsRelationManager.php)) never touch stock or the order total.



Typing a new quantity in the product form changes stock with no movement record. The separate "In stock" switch can contradict the quantity.



[Order::generateNumber](app/Models/Order.php) uses max(id) + 1048; two simultaneous checkouts get the same number and the second customer sees an error page.



Coupon used_count is not returned on cancel and can pass max_uses under load.

Build:





One InventoryService that every stock change goes through: deductForOrder, releaseForOrder, receiveReturn, stockIn, adjust, setCountedQuantity. Each runs in a transaction with a row lock and refuses a sale that would go below zero.



orders.stock_deducted_at and orders.stock_released_at so a deduction or release can happen only once per order.



Wire it into checkout, admin order create, admin line items, every cancel path, both webhooks, the status refresh, and return approval.



Orders cannot be deleted while their stock is deducted. Cancel first.



"In stock" becomes derived from quantity for tracked products; the product form quantity field writes a movement.



Order numbers come from a locked counter.

flowchart LR
  placed[OrderPlaced] -->|minus| stock[StockQty]
  flow["Confirm, QC, Shipped, Delivered"] -.->|"no change"| stock
  cancel[CancelBeforeHandover] -->|"plus, automatic, once"| stock
  shippedBack[ReturnedAfterShipping] --> receive[StaffReceivesReturn]
  receive -->|"plus if sellable"| stock
  receive -->|"damaged: logged, no plus"| damage[DamageRecord]

0.4 Environment





Timezone is UTC. Bangladesh is UTC+6, so "Today revenue" and every daily report roll over at 6 AM. Set Asia/Dhaka now, while there are only 7 demo orders; changing it later shifts how stored times read.



No email is delivered in this environment (mailer is log). Configure SMTP with your credentials and add a test-send button.



Emails are sent inside the page request. Move them to the queue, run a queue worker, and register the scheduler (later phases schedule courier sync, sitemap, low-stock digest and log pruning on it).



Dashboard revenue in [StatsOverview](app/Filament/Widgets/StatsOverview.php) counts cancelled and returned orders. Exclude them.

Done when: the suite passes; new tests cover the phone leak, webhook rejection, concurrent checkout, and single restore; the catalog folder holds one PDF per product.



Phase 1 - Daily operations

1.1 Admin table pagination (your point 2)

Now: no table disables pagination; all of them use Filament's default of 10 per page. No admin list has more than 11 rows today, and Filament only draws next/previous and page numbers when there is more than one page. That is the most likely reason you cannot find them, but I have not seen your screen, so this starts with reproducing it.

Build:





Seed 60+ demo orders, products and customers locally so every list has several pages.



One global table setting for all 16 admin lists: 20 per page by default, choices 10 / 20 / 50 / 100, previous and next buttons, page numbers, and first/last links.



Layout through the admin theme: "Showing 1-20 of 143" on the left edge of the table footer, the per-page selector and page buttons together on the right edge. Nothing floating in the middle.



On phones: one row with previous, page x of y, next.



Per-page choice is remembered per user. Sessions that already stored "10" are reset once.

Done when: Orders, Products, Customers, Stock movements, Inbox and Activity log each page correctly with 60+ rows at desktop and phone width.

1.2 Stock management (your point 3)

Now: one quantity per product, a movements list with 2 rows, and an "Adjust stock" action hidden in the product row menu. No overview, no value, no reports. cost_bdt already exists on products, so value at cost is possible.

Build - a new Inventory section in the admin menu:





Stock overview page





Top figures: products in stock, low stock, out of stock, not tracked; total units on hand; stock value at cost; stock value at selling price; expected margin. Products with no cost price are counted and listed so the value figure is trustworthy.



Product table: photo, name, SKU, category, quantity, low-stock level, status badge, value, sold in the last 30 days, days of stock left, last movement date.



Filters: status, category, fabric, "no cost price". Search by name or SKU. CSV export.



A plain-language box showing the stock rules from section 0.3, so staff know which status changes stock.



Actions, each asking for a reason and writing a movement:





Stock in (quantity, unit cost, supplier or note)



Adjust (plus or minus)



Mark damaged or lost



Set counted quantity (stock take; the difference is recorded)



Bulk stock in for several products at once



Movement log (the existing page, upgraded): quantity before and after, type, reason, order link, staff member; filters by date range, type, product, staff, order; CSV export. Movements cannot be edited or deleted; a mistake is fixed with a correcting movement.



Per-product history on the product page.



Receive return on returned orders: per item choose sellable (stock comes back) or damaged (logged only). Replaces today's "Approve return", which always restores the whole order.



Reports page: units in, sold, returned and adjusted per period; best sellers; slow movers with no sale in 60 days; out-of-stock list; low-stock list.



Low-stock digest: a daily email to the store address plus a badge on the Inventory menu.

Schema: stock_movements gains balance_after, unit_cost_bdt, reference, and indexes. Movement types become a PHP enum.

Done when: the overview totals equal the sum of the movement log for seeded data, and every action above has a test.

1.3 Stock alerts by email and WhatsApp (your point 7)

Now, verified:





Customers can ask for a restock alert on an out-of-stock product page.



When stock returns, [Product::adjustStock](app/Models/Product.php) marks every waiting alert as "notified" without sending anything. Those customers are silently dropped.



[StockAlertController](app/Http/Controllers/StockAlertController.php) matches on product plus email, so every customer who leaves only a phone number overwrites the previous phone-only customer for that product. Only the last one survives.



The admin page is a read-only list.

Build:





Mode switch in settings: Automatic or Manual, as you asked.





Automatic: the moment a product comes back in stock, every waiting customer with an email gets the email. Customers with only a phone number move to "Ready to notify" for you to message.



Manual: nothing is sent until staff press the button.



Templates editable in admin (Settings, Stock alerts): email subject, email body, WhatsApp message, each in Bangla and English, with a live preview. Placeholders: {{customer_name}}, {{product_name}}, {{product_url}}, {{price}}, {{brand_name}}.



Stock alerts page becomes the work queue, with three tabs: Waiting (product still out), Ready to notify (product back), Done. Grouped by product.





Send email - generates the message from the template and sends it to the customer's inbox.



Open WhatsApp - opens WhatsApp on that number with the generated message already typed. You only press send. This works on phone and desktop and is faster than copy and paste.



Copy number and Copy message - for when you prefer to paste manually.



Mark done - the "done" button you asked for. Records who and when.



Bulk: send email to all selected; mark all selected done.



Filters: has email, has phone, product, date.



Filters in the lists you named:





Customers list: "Waiting for restock", "Has email", "Has phone / WhatsApp", plus a column showing how many alerts are waiting.



Orders list: "Customer has a waiting stock alert" (matched by phone or email).



Both link straight into the queue. Guest customers have no account, so the queue is the complete list; the Customers filter only covers registered users.



Staff can add an alert for a customer by hand (for requests by phone call).



Every email has an unsubscribe link.

Schema: stock_alerts gains user_id, status, email_sent_at, whatsapp_done_at, handled_by, and a unique rule on product plus phone.

flowchart TD
  signup[CustomerAsksForAlert] --> waiting[Waiting]
  waiting -->|"product back in stock"| ready[ReadyToNotify]
  ready -->|"has email"| email[SendEmail]
  ready -->|"has phone"| whatsapp[OpenWhatsAppWithMessage]
  email --> done[Done]
  whatsapp -->|"staff presses Mark done"| done

Limits to know: WhatsApp sending stays manual, as you specified; the link only works if that number is on WhatsApp. Automatic mode needs SMTP and the queue worker from Phase 0.

Done when: tests cover both modes, the phone-only bug, template rendering, and Mark done.

1.4 Delivery: two couriers, one charge (your point 9)

Now: Pathao and Steadfast both exist with assign, tracking, webhooks and a balance read-out ([CourierManager](app/Services/Courier/CourierManager.php), [ManageDeliveryGateways](app/Filament/Pages/ManageDeliveryGateways.php)). The customer's delivery fee is two numbers under Settings, Checkout, unrelated to the courier. Balances appear as one long line of text.

Build:





Both couriers enabled together, each with a clear status card: connected or not, wallet balance, parcels in transit, COD still to be paid to you, last sync time. A warning when a wallet runs low.



Assign courier dialog: choose Pathao or Steadfast per order, default preselected, with each courier's balance visible.



Customer delivery charge moves onto the Delivery page: Dhaka fee, outside-Dhaka fee, and an optional free-delivery threshold. One place, clearly labelled "what the customer pays".



Delivery cost report: per order, what the customer paid against what the courier charged, with totals per courier per month.



COD settlement: mark delivered COD orders as "money received from courier" with date and reference; a list of delivered-but-unsettled orders per courier.



Scheduled status sync every 30 minutes for shipped orders, as a backstop when a webhook is missed.



Bulk assign courier and bulk print packing slips from the Orders list (the bulk menu is empty today).



Buttons regrouped (see 2.3).



Sandbox test of one real consignment per courier before go-live, including the Pathao address question noted above.

Done when: a sandbox consignment succeeds on both couriers, and status changes arrive by webhook and by the scheduled sync.

1.5 Inbox (your point 13)

Now, verified: the contact form and the wholesale form both save to the Inbox. Staff can open a message and change its status. That is all: no reply, no notification when a message arrives, opening a message does not mark it read, wholesale is told apart only by a text prefix, and the message is shown as greyed-out form fields.

Build:





A proper message view: the message, sender, linked order when the order number matches, linked customer when the phone or email matches, and the earlier messages from the same sender.



Opening a new message marks it Open automatically.



Reply: if the sender left an email, write and send the reply from the admin (kept in the thread). If they left a phone number, Open WhatsApp with the reply typed, plus Copy.



Internal notes, assigned staff member, Close and Reopen.



Message type (Contact or Wholesale) as a real field with a filter and tabs.



New-message notification: bell in the admin, unread count on the Inbox menu, and an email to the store address.



The contact field is validated as an email or a Bangladesh mobile number.



Honeypot and rate limit from Phase 0.



Dashboard "New inbox" opens the filtered list.

Done when: a storefront message can be received, opened, replied to and closed, with tests for each step.

1.6 Search (your point 1)

Answer: yes, it works. Verified live: /search?q=chiffon returns 2 products.

Weaknesses found in [SearchController](app/Http/Controllers/SearchController.php):





Only English name, fabric, subtitle and description are searched. Bangla text, SKU, category and tags are not.



No pagination; every match loads at once.



Filters are ignored unless a search word is typed.



The "Unstitched" filter returns products that are not stitched-available instead of products that are unstitched-available.



% and _ in the search box act as wildcards.



Search result pages can be indexed by Google.



The only test checks that the page loads.

Build: fix all of the above, 24 results per page, results ordered by relevance, noindex on result pages, and tests that assert the right products come back.



Phase 2 - Admin structure and content editing

2.1 Activity log (your point 8)

Now: a custom log that records about 15 hand-picked actions, always on, with a list that has no filters and shows raw JSON.

Build:





Whole feature on or off from settings.



Per staff member on or off from the staff form.



Only a super admin can change either switch, and the switch change itself is always recorded, so nobody can quietly turn logging off for themselves.



Automatic coverage instead of hand-picked calls: create, update and delete on products, orders, order items, stock, categories, collections, coupons, pages, settings, staff, redirects and delivery settings; plus login, logout and failed login. Each row stores who, what, which record, old and new values (secrets masked), IP address and device.



Viewer for super admin: all logs, with filters for staff member, feature (orders, stock, products, settings...), action, date range and time range. Readable description per row, a detail panel showing before and after, CSV export.



Per-user view: an Activity tab on each staff member's page.



An order timeline on the order page built from the same data.



Retention setting (default 180 days) with a scheduled clean-up.

Schema: activity_logs gains module, event, description, ip_address, user_agent and indexes; users gains activity_log_enabled.

2.2 Staff and admin management (your point 8)

Now: [StaffResource](app/Filament/Resources/Staff/StaffResource.php) has name, email, password and one of three roles. No way to disable someone, no password rules, and nothing stops a super admin deleting themselves or the last super admin.

Build:





Active / inactive switch (inactive staff cannot log in; their history stays).



Last login time and login count in the list; filters by role and status.



Password minimum strength and confirmation; staff can change their own password and profile.



Cannot delete or demote yourself; cannot remove the last super admin.



Two-factor login for staff using Filament's built-in support (exact options to be confirmed against the 4.17 docs before coding).



A clear description of what each role can do, shown on the form.



The three roles stay. New pages are assigned: Inventory to super admin and content editor, view-only for order manager; Stock alerts and Inbox to super admin and order manager; Storage, Activity log and Staff to super admin only.



Customers list gets filters and CSV export (today it has none).

2.3 Admin organisation and buttons (your first point 10)

Now: Sitemap Tools shows seven buttons in a row. Delivery Gateways shows four. An order row shows up to seven buttons plus a "More" menu of six. Settings is one page with five tabs and around fifty fields. The dashboard is twelve numbers with no links.

One rule for every page: one main button, related actions grouped under a labelled dropdown, destructive actions in their own group with a confirmation.





Sitemap Tools: Save options (main); Regenerate dropdown (All, Products, Categories, Collections); View sitemap; Reset robots.txt under More.



Delivery: Save (main); Test connection dropdown (Pathao, Steadfast); Refresh balances.



Orders list and order page: Edit; one "next step" button that changes with the order (Confirm, then Mark QC, then Assign courier); a More menu grouped as Payment, Fulfilment, Documents, Notifications, Returns.



Products list: Edit; More (Duplicate, Stock in, Adjust stock, View on site).



Navigation regrouped:





Sales - Orders, Coupons



Catalog - Products, Categories, Collections, Fabrics, Tags, Size charts



Inventory - Stock overview, Movements, Stock alerts, Reports



Customers - Customers, Inbox



Content - Pages, Footer and menus



Marketing and SEO - SEO, Sitemap, Redirects, Meta Pixel



Delivery - Couriers, Delivery charges



System - Staff, Activity log, Storage, Email, General settings



Settings split into separate pages matching that menu.



Dashboard in four blocks, every number clickable: Today (revenue, orders), To do (to confirm, to pack, to ship, new messages, alerts ready), Stock (low, out, value), Customers.



Remove dead code found on the way: unused stock movement create and edit pages, unused contact message create page, unused activity log edit page.

2.4 Page sections without writing JSON (your point 11)

Now: in Content, Pages, each section is a text box where you must type JSON by hand ([PageForm](app/Filament/Resources/Pages/Schemas/PageForm.php)). There is no list of which sections exist or which fields they accept. A section key the site does not know is silently ignored. If the JSON has one typo, saving replaces the section with nothing - the old content is lost.

Sections the site actually reads today: Home (hero, lookbook), About (manifesto, block_edit, block_craft, cta), FAQ (items), Contact (intro), Wholesale (intro), Policies (body).

Your questions, answered:





How do I know the format and what each one changes? A reference document plus an "Insert example" button on every section.



Is there a way without JSON? Yes, and it becomes the default: normal form fields.



If I give the format and my wishes to an AI, can it write the JSON? Yes. The reference includes a ready prompt. You paste the result and the system checks it before saving.



If I write JSON by hand, will it work? Yes, if it passes the check. If not, it tells you which line is wrong and saves nothing.

Build:





A section catalogue in code: for every page and section, its fields, labels, and an example.



The page editor shows real fields per section: text in English and Bangla, image upload, link picker, repeating rows for FAQ items and policy clauses.



An "Advanced: JSON" panel per section for those who want it, with Insert example, Validate, and a clear error instead of data loss.



Export a page's sections as JSON and import them back, so content can be prepared outside (by you or by an AI) and loaded in.



Five reusable blocks that can be added to About, Contact, Wholesale and new pages without code: text, image with text, banner, FAQ list, call to action. New pages get a public URL at /pages/{slug}.



content-plan/SECTIONS-REFERENCE.md: every page, every section, every field, what it changes on the site, and example JSON.



content-plan/AI-SECTION-PROMPT.md: the prompt to give an AI together with your wishes.

Limit to know: a completely new layout that is not one of the five blocks still needs a code change. The blocks cover the common cases.

2.5 Hero image crossfade (your point 5)

Now: one image, set by typing a path into JSON. The page marks it for a parallax effect that was never written.

Build:





Hero section fields (from 2.4): upload one or several images, drag to reorder, alt text per image, optional separate phone images.



One image: shown still, exactly as today.



Two or more: a switch "Crossfade between images" appears. When on, the current image slowly fades out while the next fades in. Opacity only - no sliding left, right, up or down. No arrows, no dots.



Settings: seconds per image (default 6) and fade length (default 1.2 seconds).



The first image loads with priority; the others load after the page is ready, so the page does not get slower. Changing pauses when the tab is hidden. Visitors who turned off animations in their device see the first image only.



The unused parallax marker is removed.

2.6 Footer and menus (your point 14)

Now, verified: the footer shows Wholesale twice - once from the saved menu and once hard-coded after it ([footer.blade.php](resources/views/components/footer.blade.php)). The policy links, the tagline and wholesale@latafa.com are hard-coded. Phone and WhatsApp are saved in settings but never shown in the footer. Menu items marked "header" are saved but the navbar never reads them. Menu labels have no Bangla.

Build - a "Footer and menus" page in Content:





Footer columns as a list you can add, rename, reorder and hide. Each column has a title and links, both in English and Bangla. A link is either a page picked from a list or a typed URL.



A contact block with a switch per line: phone, WhatsApp, email, wholesale email, opening hours, social links.



Tagline and copyright text in both languages.



Header menu wired to the navbar.



Seeded to match today's footer minus the duplicate, so nothing changes on the site until you edit it.



Phase 3 - Storage, mobile app UI and PWA

3.1 Storage management: Server or Cloudflare R2 (your point 6)

Now: every upload goes to the server's public disk; product uploads have that disk hard-coded. There is no R2 configuration and the package that R2 needs is not installed.

Your requirement: pick Server or Cloudflare R2 in the admin. After switching to R2, new uploads go to R2 while older files stay on the server and keep working. Switching back sends new uploads to the server again, and the files already on R2 keep working.

How it works: every uploaded file is recorded with the place it was saved. When the site needs a file's address, it looks up that record. A file with no record is an old file, so it is on the server. This avoids asking R2 "does this exist?" on every page view.

flowchart LR
  upload[NewUpload] --> active{ActiveStorage}
  active -->|Server| serverDisk[ServerDisk]
  active -->|R2| r2Disk[CloudflareR2]
  upload --> record[FileRecord]
  page[PageNeedsImage] --> lookup{FileRecord}
  lookup -->|"says R2"| r2Disk
  lookup -->|"says Server, or no record"| serverDisk

Build:





Install league/flysystem-aws-s3-v3; add an r2 disk and a combined media disk that writes to the active storage and reads from wherever the record says.



A stored_files table: path, disk, size, type, uploaded by, date.



All upload fields (products, categories, collections, pages, brand, SEO, hero) and the catalog PDF builder use the media disk. Nothing hard-codes public any more.



Storage page (System, Storage):





Active storage: Server or Cloudflare R2.



When R2 is selected, all inputs appear: Account ID, Access Key ID, Secret Access Key, Bucket name, Endpoint URL (filled from the Account ID), Public URL (your r2.dev address or custom domain), optional folder prefix. Secrets are encrypted and never shown again after saving.



Test connection button: uploads a small file, reads it back, opens its public URL, deletes it, and reports each step. R2 cannot be made active until the test passes.



Usage: number of files and total size per storage; recent uploads.



Deleting a product image deletes the file from the storage it is actually on.



The catalog PDF builder downloads R2 images to a temporary file first, because it currently needs a local path.

Points to confirm during the test, not assumed here: R2 does not use per-file public/private flags the way S3 does, so the disk must not send them; and the right endpoint style for the bucket.

Testing, as you asked: automated tests with a fake R2 for: upload on Server; switch to R2 and upload; old Server file still opens; switch back and upload; R2 file still opens; delete on each; failed connection test blocks activation. Then a manual run against your real bucket.

3.2 Admin as a mobile app on phone and tablet (your point 4)

Now: stock Filament with one brand colour. No custom theme. Wide tables scroll sideways on a phone and action buttons wrap.

This phase comes after Phases 1 and 2 on purpose: those add and rearrange pages, and styling them once is cheaper than styling them twice.

Build:





A custom admin theme.



Bottom tab bar on phone and tablet: Home, Orders, Stock, Inbox, More. "More" opens the full menu as a sheet. The desktop keeps the sidebar.



Tables become cards on phones: each order, product or message is a card with its key facts and one main action. Filament's own mobile table layout is used where 4.17 provides it (to be confirmed in the docs), with custom card layouts for Orders, Products, Stock, Inbox and Customers.



Filters open as a bottom sheet. Dialogs open full screen. The Save bar stays fixed at the bottom of forms.



Touch targets at least 44 px, larger inputs, numeric keyboards for number fields, safe areas respected on phones with a notch.



App-style page changes without a full reload.



Every admin page checked at 360, 390, 768 and 1024 px wide for overflow, extra spacing, cut-off text and broken buttons: all 16 lists, every create and edit form, the dashboard, stock overview, stock alerts, inbox, delivery, storage, settings pages, SEO, sitemap, activity log, login. A screenshot per page per width is kept as the checklist.

What to expect: installed from the home screen it opens full screen with no browser bar and behaves like an app. It still needs an internet connection, and I will not claim it is impossible to tell from a native app.

3.3 Admin PWA (your point 4)

Now: no manifest, no service worker, no icons.

Build:





Web app manifest for the admin: name, short name, icons (192, 512, maskable, Apple touch), brand colour, standalone display, starting at /admin, with shortcuts to Orders and Stock.



Service worker limited to the admin. It stores only design files, fonts and icons, and shows a friendly offline page. It never stores admin pages or data, so staff never see stale orders or stock.



An "Install app" item in the user menu on Android and desktop Chrome. On iPhone and iPad, a short instruction sheet (Share, then Add to Home Screen), because iOS has no install prompt.



An "update available" notice when a new version is deployed.

Requirements: PWAs only work over HTTPS. The live site needs HTTPS, and local testing needs latafa.test secured.



Phase 4 - SEO and content

4.1 SEO management and fixes (your second point 10)

Now: good foundations - meta tags, canonical, Open Graph, product and breadcrumb structured data, sitemap with chunks, robots.txt, redirects, verification codes, a Facebook catalog feed, and per-product, per-category and per-page SEO fields.

Problems found:





English and Bangla share one URL, switched by session ([SetLocale](app/Http/Middleware/SetLocale.php)). No hreflang. Search engines can index only one language.



og:locale is always en_BD.



Search results and the order tracking page have no noindex.



The Facebook feed builds image links with url($product->primary_image) ([SeoController](app/Http/Controllers/SeoController.php)), which is wrong for uploaded images.



Product structured data reports availability from the "In stock" switch, not from real stock.



The sitemap is regenerated only when someone presses a button.



The hero is a CSS background, which search engines and speed tests treat poorly (fixed in 2.5).

Build:





Language URLs: English on today's URLs, Bangla under /bn/, hreflang pairs on every page, old ?lang= links redirected, both languages in the sitemap.



SEO hub page (Marketing and SEO): global title and description patterns, organisation details for structured data (logo, phone, social links), default share image, verification codes, robots.txt editor, and an SEO health list - products, categories and pages missing a title, description, image alt text or share image, each with a direct edit link.



Bulk edit of meta title and description from the product list.



noindex on search results, tracking, account, cart and checkout.



Feed image links fixed; availability taken from real stock everywhere.



Sitemap regenerated nightly and whenever a product, category or page is published; image entries added.



A log of "page not found" URLs with a one-click "create redirect".

4.2 The seo/ folder and the SEO audit (your second point 10)

New folder seo/ containing:





README.md - what each file is and how to use them.



01-strategy.md - target customers, search intent, and the keyword groups for Latafa (lawn, chiffon, festive, unstitched, custom stitched, Bangladesh).



02-technical-checklist.md - indexing, sitemap, robots, canonical, hreflang, structured data, speed, mobile, HTTPS.



03-on-page-rules.md - rules for titles, descriptions, headings, image alt text, URLs and internal links, in English and Bangla.



04-keyword-map.md - which page targets which keywords.



05-recommendations.md - what to do next, in priority order, including things outside the code (Google Search Console, Google Business Profile, Meta catalog, backlinks).



RUN-SEO-AUDIT.md - the audit procedure, written so an AI can follow it step by step.



reports/ - one dated report per audit.

How the audit runs - three ways, all producing the same report:





In the admin: a Run SEO audit button on the SEO hub. Results on screen, downloadable.



In the terminal: php artisan seo:audit, which writes seo/reports/<date>-audit.md.



With an AI: open RUN-SEO-AUDIT.md in Cursor and say "run this". A Markdown file cannot run itself when clicked; the admin button is the one-click option.

What the audit checks: every public page for title, description, one H1, canonical, hreflang, share image, structured data and alt text; duplicate titles and descriptions; broken internal links and images; sitemap freshness and coverage; robots.txt rules; pages wrongly indexable or wrongly blocked; feed validity; redirect chains; page weight and largest image per page. Each item is pass, warn or fail, with the fix.

The first audit is run and committed as part of this phase.

4.3 Content planning (your point 12)

New folder content-plan/ containing:





BRIEF-QUESTIONNAIRE.md - the questions below, for you to fill in.



PAGE-INVENTORY.md - every storefront page and every piece of text on it (home, collections, product, about, contact, FAQ, wholesale, size guide, policies, checkout, emails, WhatsApp messages), with its current wording and where it is edited.



VOICE-AND-TONE.md - written from your answers.



CONTENT-CALENDAR.md - launch and seasonal plan.



SECTIONS-REFERENCE.md and AI-SECTION-PROMPT.md from section 2.4.

What I need from you to plan and write the content well:





Brand: the story behind Latafa, what makes it different, three words for how it should sound, brands you admire and brands you do not want to resemble.



Vision: where the business should be in one and three years; retail, wholesale or both.



Customer: age range, cities, budget, occasions they buy for, what they worry about before ordering online.



Products: the categories and fabrics you will really stock, price ranges, stitched or unstitched, what is exclusive.



Language: how much Bangla and how much English, and whether Bangla should be formal or conversational.



Policies, the real ones: delivery times and charges, return and exchange rules, COD rules, stitching lead time.



Photos: what exists already, the style, and whether models are shown.



Calendar: Eid, Puja, Pohela Boishakh, wedding season, your launch dates and planned sales.



Channels: Facebook, Instagram, WhatsApp, and how often you want to post.



Proof: reviews, customer photos, press, numbers you are happy to publish.



Words to use and words to avoid.

Content writing starts only after the questionnaire is answered; this phase delivers the plan and the structure.



Recommended additions

Things a shop backend of this kind needs that were not in your 15 points. The first group is already inside the phases above; the second is proposed for after this plan.

Included above:





Stock in with cost price, stock take, damage records (1.2)



Receiving returns item by item (1.2)



COD settlement with couriers and delivery cost report (1.4)



Bulk order actions (1.4)



Customer password reset (0.2)



Two-factor login for staff (2.2)



Low-stock digest for you (1.2)



Not-found log with one-click redirects (4.1)

Proposed next, not in this plan:





SMS for order updates. Checkout requires a phone but email is optional, so most customers will never see the order emails. This is the biggest gap in customer communication and needs you to choose an SMS provider.



Sales and profit reports by day, product and category.



Fake-order protection for COD: duplicate-order warning, phone block list for guests.



Automatic daily backup of the database and uploads.



Real online payment for bKash, Nagad and cards (today they are instructions only).



Product reviews, abandoned-cart reminders, new-order push notifications in the admin app.



Stock per size, if you start selling ready-made sizes from stock.



A tool to copy old server files to R2.

Not included





Multiple warehouses.



Sending WhatsApp messages automatically through the WhatsApp Business API.



A built-in AI that writes content inside the admin.

Checks at the end of every phase





Tests for each new behaviour and its main failure cases, following the project's testing rules; the affected tests and the admin smoke test pass.



Pint run on changed PHP files.



[AdminPanelSmokeTest](tests/Feature/AdminPanelSmokeTest.php) extended to every new admin page.



A manual pass in the browser on desktop and phone width, with screenshots.



A short note of what changed and anything that did not work.

What I need from you





SMTP details (host, port, username, password, sender address) - needed for Phase 0.



An admin login for the local site, or screenshots of the pagination problem - needed for 1.1.



Pathao and Steadfast sandbox or live credentials - needed for 1.4.



Cloudflare R2: Account ID, bucket name, access key, secret key, public URL - needed for 3.1.



The live domain with HTTPS, and a square logo of at least 512 px for the app icon - needed for 3.3.



Answers to the content questionnaire - needed for 4.3.



A yes or a correction on the three decisions most likely to need your say: point 11 means JSON; Bangla moves to /bn/; returned parcels are restocked only after staff receive them.

