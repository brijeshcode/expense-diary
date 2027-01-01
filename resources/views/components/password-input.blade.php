{{-- Password field with a show/hide toggle. Pass id, name, autocomplete like x-text-input. --}}
<div x-data="{ show: false }" class="relative">
    <x-text-input x-bind:type="show ? 'text' : 'password'" type="password" {{ $attributes->merge(['class' => 'block w-full pe-12']) }} />
    <button type="button" @click="show = ! show" :aria-label="show ? '{{ __('Hide password') }}' : '{{ __('Show password') }}'" :aria-pressed="show"
        class="absolute inset-y-0 end-0 flex w-11 items-center justify-center rounded-e-lg text-gray-500 transition hover:text-gray-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
        <span x-show="! show">@svg('lucide-eye', 'h-5 w-5')</span>
        <span x-show="show" x-cloak>@svg('lucide-eye-off', 'h-5 w-5')</span>
    </button>
</div>
