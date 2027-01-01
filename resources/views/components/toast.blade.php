{{-- Flash message: slides in from the top, leaves after 4s. Keys like "profile-updated" (no space) are handled by their own forms. --}}
@if (session('status') && ! preg_match('/^[a-z-]+$/', session('status')))
    <div x-data="{ show: false }" x-init="$nextTick(() => show = true); setTimeout(() => show = false, 4000)" x-show="show" x-cloak role="status"
        x-transition:enter="toast-enter" x-transition:enter-start="opacity-0 -translate-y-3" x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition duration-200 ease-in" x-transition:leave-start="opacity-100 translate-y-0" x-transition:leave-end="opacity-0 -translate-y-3"
        class="fixed inset-x-0 top-3 z-50 mx-auto w-fit max-w-[92vw] rounded-lg bg-brand-700 px-4 py-2.5 text-sm font-medium text-white shadow-lg">
        {{ session('status') }}
    </div>
@endif
