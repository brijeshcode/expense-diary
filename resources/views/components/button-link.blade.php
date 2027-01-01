@props(['variant' => 'primary'])
@php
    $look = $variant === 'primary'
        ? 'border-transparent bg-brand-600 text-white hover:bg-brand-700'
        : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50';
@endphp
<a {{ $attributes->merge(['class' => "btn inline-flex min-h-[44px] items-center justify-center gap-2 rounded-lg border px-5 py-2 text-sm font-semibold shadow-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 $look"]) }}>{{ $slot }}</a>
