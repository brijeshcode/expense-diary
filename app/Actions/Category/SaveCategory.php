<?php

namespace App\Actions\Category;

use App\Models\Category;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class SaveCategory
{
    /**
     * Create (scope: personal|family) or update. The owner is never taken from the client:
     * personal = the user, family = the user's own household.
     */
    public function handle(User $user, array $data, ?Category $category = null): Category
    {
        $fields = ['name' => $data['name'], 'type' => $data['type'], 'icon' => $data['icon'], 'color' => $data['color']];

        if ($category) {
            $category->update($fields + (isset($data['is_quick']) ? ['is_quick' => (bool) $data['is_quick']] : []));

            return $category;
        }

        if (($data['scope'] ?? 'personal') === 'family') {
            $household = $user->household()
                ?? throw ValidationException::withMessages(['scope' => 'Join a family group first.']);

            return Category::create($fields + ['household_id' => $household->id, 'is_quick' => (bool) ($data['is_quick'] ?? true)]);
        }

        return Category::create($fields + ['user_id' => $user->id, 'is_quick' => (bool) ($data['is_quick'] ?? true)]);
    }
}
