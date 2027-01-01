# Commands

## Setup
```
composer install
npm install
cp .env.example .env && php artisan key:generate
mysql -uroot -e "create database money_manager"   # .env uses mysql; or set DB_CONNECTION=sqlite
php artisan migrate
npm run build
```

## Dev
```
composer run dev        # server + queue + vite
php artisan serve && npm run dev
vendor/bin/pint         # format
```

## Test (SQLite in-memory, needs `npm run build` once for Vite manifest)
```
vendor/bin/pest
vendor/bin/pest tests/Feature/HouseholdTest.php
```

## Import
```
php artisan imports:prune   # delete uploaded import files older than 24h (scheduled daily)
```

## PWA
Install prompt, service worker and PIN lock's background check need HTTPS in production (localhost works for testing). Icons are plain PNGs in `public/icons/`.

## Category defaults sync
- `php artisan categories:sync-defaults`: idempotent. Renames/merges "Gas" into "Gas Cylinder", applies default expense colours/icons (overwrites), moves cylinder/LPG-like spends (by description/note) into "Gas Cylinder" per holder. Prints counts.

## Report cache
- Monthly aggregates older than 3 years are cached in the default cache store (file) under `agg:{user|household}:{id}:v{n}:{Y-m}`. Edits, deletes and imports of old rows bump `agg-ver:...` automatically.
- `php artisan cache:clear` resets them (they rebuild on the next report view).

## Backups and stats
```
php artisan backup:run      # gzipped dump in storage/app/private/backups, keeps last 14 (scheduled daily 02:00; --keep=N, --connection=name)
php artisan stats           # users, households, transactions (30d), imports; no tracking, read from the DB
```
The host needs one cron entry for the scheduler: `* * * * * php /path/artisan schedule:run`. MySQL backups need `mysqldump` on the server (set `MYSQLDUMP_PATH` otherwise). Copy backups off the server periodically.

## Deploy checklist
```
APP_ENV=production APP_DEBUG=false (never true in production)
composer install --no-dev --optimize-autoloader
npm ci && npm run build          # hashed assets in public/build
php artisan migrate --force
php artisan optimize             # config, route, view, event cache (re-run after every deploy)
```
`public/.htaccess` sets 1-year immutable cache on `/build/*`; on nginx add the same `Cache-Control` for `/build/`. Security headers (CSP, X-Frame-Options, HSTS in production) come from `App\Http\Middleware\SecurityHeaders`.
