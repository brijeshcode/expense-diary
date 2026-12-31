@props(['amount', 'type' => null])
@php
    $tone = match ($type) {
        'expense' => 'text-red-600',
        'income' => 'text-green-600',
        default => $amount < 0 ? 'text-red-600' : 'text-gray-900',
    };
@endphp
<span {{ $attributes->merge(['class' => "tabular-nums font-semibold $tone"]) }}>{{ \App\Support\Money::format($amount) }}</span>
