{{-- Submit button: disables itself and shows a spinner once its form submits. --}}
<x-primary-button x-data="{ busy: false }" x-init="$el.form?.addEventListener('submit', () => busy = true)" @pageshow.window="busy = false" x-bind:disabled="busy" {{ $attributes }}>
    <svg x-show="busy" x-cloak class="spinner h-4 w-4" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".3" stroke-width="3"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
    <span>{{ $slot }}</span>
</x-primary-button>
