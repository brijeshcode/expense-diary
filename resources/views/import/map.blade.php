@php
    $labels = ['date' => 'Date', 'amount' => 'Amount', 'debit' => 'Debit (expense)', 'credit' => 'Credit (income)', 'description' => 'Description', 'category' => 'Category', 'account' => 'Account', 'type' => 'Type', 'note' => 'Note'];
@endphp
<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">{{ __('Match columns') }}</h2></x-slot>

    <div class="py-6 max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-4">
        <x-form-errors />
        @if ($moneyview)
            <p class="rounded-md bg-green-50 px-3 py-2 text-sm text-green-800">Detected: Moneyview export. Columns are matched for you; review and continue.</p>
        @endif

        <x-card title="Preview">
            <div class="overflow-x-auto">
                <table class="min-w-full text-xs">
                    <thead><tr class="text-left text-gray-500">@foreach ($csv['headers'] as $h)<th class="whitespace-nowrap pr-4 pb-1">{{ $h }}</th>@endforeach</tr></thead>
                    <tbody>
                        @foreach ($preview as $row)
                            <tr class="border-t">@foreach ($csv['headers'] as $i => $h)<td class="whitespace-nowrap pr-4 py-1">{{ $row[$i] ?? '' }}</td>@endforeach</tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="mt-2 text-xs text-gray-500">{{ count($csv['rows']) }} rows found.</p>
        </x-card>

        <x-card>
            <form method="POST" action="{{ route('import.map.save', $id) }}" class="space-y-3">
                @csrf
                @foreach ($fields as $field)
                    <div class="grid grid-cols-3 items-center gap-3">
                        <x-input-label :for="'m-'.$field" :value="$labels[$field]" />
                        <x-select-input :id="'m-'.$field" :name="'mapping['.$field.']'" class="col-span-2">
                            <option value="">Not in file</option>
                            @foreach ($csv['headers'] as $i => $h)
                                <option value="{{ $i }}" @selected(($mapping[$field] ?? null) === $i)>{{ $h }}</option>
                            @endforeach
                        </x-select-input>
                    </div>
                @endforeach
                <div class="grid grid-cols-3 items-center gap-3">
                    <x-input-label for="format" value="Date format" />
                    <x-select-input id="format" name="format" class="col-span-2">
                        @foreach ($formats as $f)
                            <option value="{{ $f }}" @selected($format === $f)>{{ $f }} ({{ now()->format($f) }})</option>
                        @endforeach
                    </x-select-input>
                </div>
                <p class="text-xs text-gray-500">Use one Amount column, or Debit and Credit columns. Without a Type column, negative or "Dr" amounts and plain positive amounts are expenses; "Cr" is income.</p>
                <x-primary-button>Next: categories</x-primary-button>
            </form>
        </x-card>
    </div>
</x-app-layout>
