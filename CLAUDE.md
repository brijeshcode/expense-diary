# expense-diary

Expense Diary: family and personal money manager. Laravel + Blade + Tailwind (Breeze), MySQL (dev) / SQLite in-memory (tests), Pest.

## Read first
- `docs/plan.md`: phases and progress (tick checkboxes as work is done).
- `docs/commands.md`: setup, dev, test commands.

## Rules
- Money is stored as integer paise (bigint). Never floats.
- Never trust a household id (or any scope id) from the client. Resolve via the authenticated user's membership and authorize with a Policy.
- Test-first for money, permissions and membership logic.
- One household per user in v1 (enforced in Actions and by a unique index on `household_user.user_id`).
- Flow: Route -> FormRequest/validate -> Controller (thin) -> Policy -> Action -> Blade view.
- Branches: `feature/<name>` or `fix/<name>` from `develop`; merge into `develop`. `main` = production only.
- Commits: `type(scope): summary`. No Co-Authored-By lines.
