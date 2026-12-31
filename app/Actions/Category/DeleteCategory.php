<?php

namespace App\Actions\Category;

use App\Models\Category;
use Illuminate\Validation\ValidationException;

class DeleteCategory
{
    public function handle(Category $category): void
    {
        if ($category->transactions()->exists()) {
            throw ValidationException::withMessages(['category' => 'This category is in use and cannot be deleted.']);
        }

        $category->delete();
    }
}
