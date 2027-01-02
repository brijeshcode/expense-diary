<?php

namespace App\Http\Requests;

use App\Enums\TransactionScope;
use App\Enums\TransactionType;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // permissions live in TransactionPolicy; ownership checks in SaveTransaction
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(TransactionType::class)],
            'scope' => ['required', Rule::enum(TransactionScope::class)],
            'amount' => ['required', 'string', function ($attr, $value, $fail) {
                if (! Money::tryParse($value)) {
                    $fail('Enter an amount greater than zero, e.g. 250.75');
                }
            }],
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:tomorrow'], // shortcut: server is UTC, so allow one day of slack; the form caps to the browser's local today
            'account_id' => ['nullable', 'integer'],
            'to_account_id' => ['nullable', 'integer'],
            'category_id' => ['nullable', 'integer'],
            'description' => ['nullable', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** Validated data with amount in paise. */
    public function transactionData(): array
    {
        $data = $this->validated();
        $data['amount'] = Money::parse($data['amount']);

        return $data;
    }
}
