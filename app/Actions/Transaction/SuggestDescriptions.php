<?php

namespace App\Actions\Transaction;

use App\Models\Transaction;
use App\Models\User;

class SuggestDescriptions
{
    /**
     * Up to 5 distinct past descriptions matching $q with their most recent category.
     * Personal = the user's own personal transactions; family = the user's household only.
     *
     * @return list<array{description:string,category_id:int,category_name:string}>
     */
    public function handle(User $user, string $scope, string $type, string $q): array
    {
        $q = trim($q);
        if ($q === '') {
            return [];
        }
        $query = Transaction::query()->where('type', $type)->whereNotNull('description')->whereNotNull('category_id');
        if ($scope === 'family') {
            $household = $user->household();
            if (! $household) {
                return [];
            }
            $query->familyOf($household);
        } else {
            $query->personalOf($user);
        }

        $like = '%'.addcslashes($q, '\%_').'%';

        return $query->where('description', 'like', $like)->with('category')
            ->orderByDesc('date')->orderByDesc('id')->limit(100)->get()
            ->unique(fn ($t) => mb_strtolower($t->description))->take(5)
            ->map(fn ($t) => ['description' => $t->description, 'category_id' => $t->category_id, 'category_name' => $t->category->name])
            ->values()->all();
    }
}
