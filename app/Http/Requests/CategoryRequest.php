<?php

namespace App\Http\Requests;

use App\Enums\CategoryType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // permissions live in CategoryPolicy
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60'],
            'type' => ['required', Rule::enum(CategoryType::class)],
            'icon' => ['required', Rule::in(config('money.icons'))],
            'color' => ['required', Rule::in(config('money.colors'))],
            'is_quick' => ['sometimes', 'boolean'],
            'scope' => ['sometimes', Rule::in(['personal', 'family'])],
        ];
    }
}
