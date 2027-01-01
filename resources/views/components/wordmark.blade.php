<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5 font-semibold text-gray-900']) }}>
    <x-application-logo class="h-8 w-8" aria-hidden="true" />
    <span>{{ config('app.name') }}</span>
</span>
