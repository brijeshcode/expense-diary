<select {{ $attributes->merge(['class' => 'block w-full min-h-[44px] border-gray-300 focus:border-brand-500 focus:ring-brand-500 rounded-lg shadow-sm']) }}>
    {{ $slot }}
</select>
