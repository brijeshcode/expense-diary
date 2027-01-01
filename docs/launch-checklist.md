# Expense Diary launch checklist

Branch `chore/launch-audit`. Tests run on SQLite in-memory.

## 1. Performance
- Checked: `Model::preventLazyLoading()` on outside production; full suite passes, so no lazy-load N+1 was found. Added `QueryCountTest` with upper bounds per page (dashboard 28, family dashboard 40, summary 16, transactions 22, others under 10) and a test that transaction rows add no queries.
- Indexes: FK columns, `(created_by, scope, date)`, `(household_id, date)`, `(category_id, date)`, `import_hash` already exist. None missing found.
- Assets: Vite output is content-hashed (`public/build/assets/app-<hash>.css|js`, 47 KB css + 55 KB js). `public/.htaccess` now sends 1-year immutable cache for `/build/*`, 1 week for png/ico, no-cache for `sw.js`. Icons are 4-6 KB.
- Deploy docs: `php artisan optimize` added to `docs/commands.md`.
- Remaining: dashboard and accounts list run one balance query per account (bounded by account count; roadmap item 10). Verify the `.htaccess` header rules on the host after first deploy (needs Apache 2.4.10+ with mod_headers; add equivalent rules on nginx).

## 2. Security
- `composer audit`: no advisories. `npm audit --omit=dev`: 0 vulnerabilities.
- `SecurityHeaders` middleware (web group): X-Frame-Options DENY, nosniff, Referrer-Policy strict-origin-when-cross-origin, minimal Permissions-Policy, CSP, HSTS in production only, `X-Robots-Tag: noindex` for logged-in users. CSP decision: Alpine's standard build needs `'unsafe-eval'` (and inline `x-data` expressions are used across views), so the CSP build is not used; `script-src 'self' 'unsafe-inline' 'unsafe-eval'`, `object-src 'none'`, `frame-ancestors 'none'`, `form-action 'self'`. CSP is skipped in `local` so Vite HMR works. Revisit with the Alpine CSP build + nonces if XSS risk grows.
- Session cookie: `secure` defaults to true when `APP_ENV=production`; httponly and SameSite=lax were already the defaults. `.env.example` lists production values (`APP_DEBUG=false`).
- Rate limits: login (existing, 5 tries), register 10/min, forgot/reset password 5/min, import upload and run 20/min, suggestions 120/min, PIN unlock 30/min (existing, plus 5 attempts per session), PIN forgot 5/min, data export 5/min.
- Authorization: `AuthorizationSweepTest` walks every named GET route with a model parameter and asserts an outsider gets 403/404; also checks a household member cannot open another member's personal records. No IDOR found. Mutating routes are covered by the existing per-feature tests.
- Mass assignment: every model has an explicit `$fillable`; `User` fillable is name, email, password only.
- CSV formula injection: export escapes description, note, category, account and member names (now also category/account/creator, which were missed before). Same helper is used by the data export.
- Import files: stored on the private `local` disk (`storage/app/private/imports/{user}`), deleted after import and pruned after 24h (daily schedule and on each upload).
- Fixed: `Money::toInput` produced `-1.-50` for negative amounts (credit card opening balance); now `-1.50`, with a unit test.
- Remaining: none blocking. Ensure the host runs the scheduler cron, serves over HTTPS, and `.env` is outside the web root.

## 3. SEO
- `layouts/seo.blade.php` partial (description, canonical, Open Graph, Twitter card) included by the welcome view; `@stack('meta')` and a `noindex` meta for authenticated users in `layouts/head`. `robots.txt` (allow `/`, `/login`, `/register`, disallow the rest, sitemap link) and `sitemap.xml` are served by routes so they use the real `APP_URL`. Real `favicon.ico` (was a 0-byte file) and `<link rel="icon">`.
- Remaining: the design branch should keep the `@include('layouts.seo')` line when it replaces the welcome view, and add it to `layouts/guest` for login/register if those should be indexable.

## 4. Broken links
- `CrawlTest` logs in a user with a household and sample data, follows every same-origin link from 15 entry pages to depth 2 (276 pages in the test run) and asserts no status of 400 or above. Passes.

## 5. Content
- Removed the "Laravel" fallbacks (`config/app.php` default name, `layouts/app` title), replaced the Laravel README, replaced the empty favicon. Page titles are still the app name on every page.
- Remaining: `welcome.blade.php` still has the Laravel starter markup (logo block) until the design branch replaces it; `layouts/guest` title fallback likewise.

## 6. Mobile
- No fixed pixel widths or overflow-prone widths found in views (only percentage progress bars and `w-full` inputs).
- Fixed small tap targets: month-bars range selector (py-1 to py-2) and the summary period accordions (py-1 to py-2.5).
- Remaining (minor, under 44px): category list search input and type toggle (py-1.5), transaction form category search (`py-1 text-xs`). Acceptable for secondary controls.

## 7. Forms
- Every POST/PUT/PATCH/DELETE form has `@csrf`; the GET filter forms do not need it. All forms show validation errors and repopulate with `old()`. Amount inputs use `inputmode="decimal"`.
- Added missing `maxlength` matching validation and DB columns: account name 100, category name 60, family name 100, invite code 20, profile name/email 255.
- Validation messages are Laravel defaults ("The name field is required"); custom friendly text is a nice-to-have.
- For the auth views (owned by the design branch): login email `autocomplete="username"`, login password `current-password`, register name `name`, email `username`, passwords `new-password` (both fields), reset-password the same, `maxlength="255"` on name/email, `inputmode="email"`, and a visible "show password" toggle is optional.

## 8. Backups
- `php artisan backup:run`: mysqldump through Laravel `Process` (password via `MYSQL_PWD`, `--single-transaction`) or a SQLite file copy, gzipped to `storage/app/private/backups/expense-diary-YYYYMMDD.sql.gz`, keeps the last 14 (`--keep`), scheduled daily 02:00. Tests mock Process and cover retention and failure.
- Settings, Data: "Download my data" returns `expense-diary-export-<date>.zip` with transactions, categories, budgets, bills, goals and accounts CSVs, plus `family-*.csv` when the user is in a household. Tests cover scoping (no stranger data, no other member's personal data).
- Remaining: backups live on the same server; copy them off-site (roadmap item 12). Needs `mysqldump` on the host and the scheduler cron.

## 9. Analytics
- No third-party trackers. `php artisan stats` prints users, new users (30d), households, transactions (all and 30d), imported transactions and PIN users. Plausible or similar can be added later (roadmap item 11).

## 10. Roadmap
- See `docs/roadmap.md`.
