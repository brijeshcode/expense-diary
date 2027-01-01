@props(['href', 'label' => 'Add', 'wide' => false])
{{-- Fixed to the viewport bottom but aligned to the same container width as the page (see App\View\Components\AppLayout). --}}
<div class="pointer-events-none fixed inset-x-0 bottom-6 z-40">
    <div class="{{ $wide ? 'max-w-5xl' : 'max-w-2xl' }} mx-auto flex justify-end px-6 lg:px-8">
        <a href="{{ $href }}" aria-label="{{ $label }}" class="btn pointer-events-auto flex h-14 w-14 items-center justify-center rounded-full bg-brand-600 text-white shadow-lg hover:bg-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
            @svg('lucide-plus', 'h-7 w-7')
        </a>
    </div>
</div>
