@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'min-h-[44px] rounded-lg border-gray-300 shadow-sm transition focus:border-brand-500 focus:ring-2 focus:ring-brand-500']) }}>
