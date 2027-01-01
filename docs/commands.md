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
