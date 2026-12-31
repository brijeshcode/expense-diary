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
