# Expense Diary

A private expense tracker for you and your family: keep your own spending apart from the shared household budget.

## What it is

Most expense apps treat all money as one pile. Expense Diary gives every user a **personal space** and lets them join one **family space**. Each person sees their own transactions, and the family budget shows shared spending by member. A family expense can still deduct from the payer's personal account.

## Features

| Area | What you get |
|---|---|
| Personal and family spaces | Create a family group, join by invite code, regenerate the code, remove members, leave, delete when alone. One family per user. |
| Transactions | Expense, income and transfer. Accounts are optional. "Where did you spend?" suggestions from past entries. Quick categories for fast entry. |
| Categories | 109 defaults (91 expense, 18 income) with icons and colours. Custom icons (including an LPG cylinder) and custom colours. Separate personal and family tabs. |
| Accounts | Optional; switch them off in Settings and the accounts UI disappears. |
| Dashboards | Budget ring, spend trend (6M / 12M / 24M / All), top spend areas, alerts, member breakdown for the family. |
| Budgets | Monthly budget and per-category budgets. |
| Bills and EMI | Recurring bill and EMI reminders. |
| Goals | Savings goals with contributions. |
| Reports | Weekly, monthly, yearly, financial year, date range and all-time. Category drilldown, list filters, CSV export. |
| Import | CSV import from a Moneyview export: column mapping, category and account matching, safe to re-run (duplicates skipped). |
| Security | PIN lock on top of login, rate limits on auth, import, PIN and export, security headers (CSP, HSTS in production), authorization checks on every record. |
| PWA | Installable, with an offline page. |
| Dark mode | Light, dark or system, with an animated switch. |
| Data and backups | "Download my data" (ZIP of CSVs); `backup:run` database dumps. |
| Performance | Monthly totals older than 3 years are cached and invalidated automatically. |

## Tech stack

Laravel 13 (PHP 8.3+), Blade, Tailwind CSS, Alpine.js, Vite, Pest. MySQL for development and production; tests run on in-memory SQLite.

## Requirements

- PHP 8.3+ and Composer
- Node.js and npm
- MySQL (or SQLite by setting `DB_CONNECTION=sqlite`)
- `mysqldump` on the server if you use MySQL backups

## Local setup

```
composer install
npm install
cp .env.example .env && php artisan key:generate
mysql -uroot -e "create database money_manager"   # .env uses mysql; or set DB_CONNECTION=sqlite
php artisan migrate
npm run build
```

Run it:

```
composer run dev        # server + queue + vite
php artisan serve && npm run dev
vendor/bin/pint         # format
```

## Tests

SQLite in-memory; run `npm run build` once first for the Vite manifest.

```
vendor/bin/pest
vendor/bin/pest tests/Feature/HouseholdTest.php
```

## Useful commands

| Command | Purpose |
|---|---|
| `php artisan backup:run` | Gzipped dump in `storage/app/private/backups`, keeps the last 14 (`--keep=N`, `--connection=name`). Scheduled daily at 02:00. |
| `php artisan stats` | Users, households, transactions and imports, read from the DB. No tracking. |
| `php artisan categories:sync-defaults` | Idempotent sync of default category names, colours and icons. |
| `php artisan imports:prune` | Delete uploaded import files older than 24h. Scheduled daily. |
| `php artisan cache:clear` | Reset the cached monthly aggregates; they rebuild on the next report view. |

## Deployment notes

- Serve over HTTPS: the PWA install prompt and service worker need it.
- Add one cron entry for the scheduler: `* * * * * php /path/artisan schedule:run`.
- Set `APP_ENV=production` and `APP_DEBUG=false`.
- Deploy steps:

```
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan optimize     # re-run after every deploy
```

- MySQL backups need `mysqldump` (set `MYSQLDUMP_PATH` otherwise). Copy backups off the server periodically.
- `public/.htaccess` sets long cache headers on `/build/*`; add the same on nginx.

## Project structure

- `app/`: Laravel code (models, policies, actions, console commands, `SecurityHeaders` middleware)
- `resources/views/`: Blade views; `resources/css`, `resources/js`: Tailwind and Alpine
- `routes/`: web and auth routes, scheduler in `console.php`
- `tests/`: Pest feature and unit tests
- `docs/`: plan, commands, launch checklist, roadmap

## Money handling

All amounts are stored as integers in paise. Floats are never used for money.

## More

- Roadmap: [docs/roadmap.md](docs/roadmap.md)
- Plan: [docs/plan.md](docs/plan.md); commands: [docs/commands.md](docs/commands.md); launch audit: [docs/launch-checklist.md](docs/launch-checklist.md)

Built by Brijesh Chaturvedi. LinkedIn: LINKEDIN_URL <!-- TODO: lead to fill in -->

## License

MIT — see LICENSE.
