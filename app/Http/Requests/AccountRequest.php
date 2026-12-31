<?php

namespace App\Http\Requests;

use App\Enums\AccountType;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // permissions live in AccountPolicy
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::enum(AccountType::class)],
            'opening_balance' => ['required', 'string', function ($attr, $value, $fail) {
                if (Money::tryParse(ltrim($value, '-')) === null) {
                    $fail('Enter a valid amount, e.g. 1500.50');
                }
            }],
            'icon' => ['required', Rule::in(config('money.icons'))],
            'color' => ['required', Rule::in(config('money.colors'))],
            'archived' => ['sometimes', 'boolean'],
        ];
    }

    /** Validated data with opening_balance converted to paise (a leading "-" is allowed, e.g. credit card dues). */
    public function accountData(): array
    {
        $data = $this->validated();
        $raw = trim($data['opening_balance']);
        $paise = Money::parse(ltrim($raw, '-'));
        $data['opening_balance'] = str_starts_with($raw, '-') ? -$paise : $paise;
        $data['archived'] = $this->boolean('archived');

        return $data;
    }
}
