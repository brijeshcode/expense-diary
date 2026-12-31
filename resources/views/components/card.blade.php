@props(['title' => null])
<section {{ $attributes->merge(['class' => 'bg-white p-4 sm:p-6 shadow-sm sm:rounded-lg']) }}>
    @if ($title)
        <h3 class="text-lg font-medium text-gray-900 mb-3">{{ $title }}</h3>
    @endif
    {{ $slot }}
</section>
