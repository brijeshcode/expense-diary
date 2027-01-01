<?php

namespace App\Actions\Transaction;

use App\Enums\TransactionType;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Period;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class ListTransactions
{
    public const PER_PAGE = 50;

    /**
     * Page of transactions for "My Money" (personal) or "Family" in $period, newest first, with income/expense totals
     * for the whole filtered set. The household comes from the user's membership.
     *
     * @param  array{type?: string, categories?: array, account?: int, member?: int, q?: string}  $filters
     * @return array{transactions: LengthAwarePaginator, income: int, expense: int}
     */
    public function handle(User $user, string $scope, Period $period, array $filters = []): array
    {
        $query = $this->query($user, $scope, $period, $filters);
        $totals = (clone $query)->selectRaw('type, sum(amount) as total')->groupBy('type')->pluck('total', 'type');

        return [
            'transactions' => $query->with(['category', 'account', 'toAccount', 'creator'])
                ->orderByDesc('date')->orderByDesc('id')->paginate(self::PER_PAGE)->withQueryString(),
            'income' => (int) ($totals[TransactionType::Income->value] ?? 0),
            'expense' => (int) ($totals[TransactionType::Expense->value] ?? 0),
        ];
    }

    /** Scoped, unordered query; ids that are not in the user's scope are ignored. Shared with the CSV export. */
    public function query(User $user, string $scope, Period $period, array $filters = []): Builder
    {
        $query = Transaction::query()->inScope($user, $scope)->inPeriod($period);
        $holder = $user->holderFor($scope);

        $types = array_column(TransactionType::cases(), 'value');
        if (! $user->accounts_enabled) {
            $types = array_diff($types, [TransactionType::Transfer->value]);
        }
        if (in_array($filters['type'] ?? null, $types, true)) {
            $query->where('type', $filters['type']);
        }
        if ($holder && $categories = $holder->categories()->whereIn('id', (array) ($filters['categories'] ?? []))->pluck('id')->all()) {
            $query->whereIn('category_id', $categories);
        }
        if ($user->accounts_enabled && $account = $user->accounts()->whereKey($filters['account'] ?? 0)->value('id')) {
            $query->where(fn ($q) => $q->where('account_id', $account)->orWhere('to_account_id', $account));
        }
        if ($scope === 'family' && $holder && $member = $holder->users()->whereKey($filters['member'] ?? 0)->value('users.id')) {
            $query->where('created_by', $member);
        }
        if (($search = trim((string) ($filters['q'] ?? ''))) !== '') {
            $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';
            $query->where(fn ($q) => $q->whereRaw("description like ? escape '!'", [$like])->orWhereRaw("note like ? escape '!'", [$like]));
        }

        return $query;
    }
}
