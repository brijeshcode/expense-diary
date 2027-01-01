# Plan

## Phase 1: setup, auth, family groups
- [x] Laravel + Breeze (Blade) + Tailwind
- [x] households + household_user tables (one household per user)
- [x] Create household, join by invite code, regenerate code, remove member, leave, delete when alone
- [x] Policies + feature tests
- [x] Mobile-first layout, nav: My Money / Family

## Phase 2: accounts, categories, transactions
- [x] Personal accounts (amounts in integer paise)
- [x] Categories with icon + colour picker (Lucide icons)
- [x] Personal and family transactions; a family expense deducts the payer's personal account

## Phase 3: dashboards and budgets
- [x] Dashboards
- [x] Budgets

## Phase 4: bills, EMI, goals
- [x] Bill/EMI reminders
- [x] Goals

## Phase 5: reports
- [x] Reports: Summary page (weekly/monthly/yearly bars, period picker, FY), range drilldown, list filters + pagination, CSV export

## Phase 6: import
- [x] CSV import from Moneyview export (format-tolerant: /import, column mapping, category/account matching, idempotent via import_hash)

## Extras
- [x] More category colours (36) and grouped, searchable icon picker (~196 Lucide icons)
- [x] PIN lock (settings, `/pin` lock screen, timeout, rate limit) on top of login
- [x] PWA: manifest, icons, service worker (static only), offline page, install button
- [x] Accounts opt-out (Settings toggle; hides accounts UI, ignores account on save, no transfers/import accounts)
- [x] Bar range selector 6M/12M/24M/All (`?bars=`), horizontal scroll; all-time summary + category drilldown (yearly bars, averages, paginated)
- [x] `MonthlyTotals` aggregation service; months older than 3 years cached per holder with version-bump invalidation; `(category_id, date)` index
