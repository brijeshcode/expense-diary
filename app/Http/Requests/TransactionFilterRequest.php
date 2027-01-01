<?php

namespace App\Http\Requests;

use App\Support\Period;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;

// Query-string filters for the transaction list and CSV export. Scope ids are checked against the user's scope in ListTransactions.
class TransactionFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => ['nullable', 'in:income,expense,transfer'],
            'categories' => ['nullable', 'array', 'max:100'],
            'categories.*' => ['integer'],
            'account' => ['nullable', 'integer'],
            'member' => ['nullable', 'integer'],
            'q' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    public function filters(): array
    {
        return array_filter(Arr::except($this->validated(), ['from', 'to']), fn ($v) => $v !== null && $v !== [] && $v !== '');
    }

    public function period(): Period
    {
        // No period given = everything.
        $given = array_intersect_key($this->query(), array_flip(['view', 'period', 'month', 'from', 'to']));

        return $given ? Period::fromQuery($this->query()) : Period::all();
    }
}
