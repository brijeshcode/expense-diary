@props(['href', 'label' => 'Add'])
<a href="{{ $href }}" aria-label="{{ $label }}" class="fixed bottom-6 right-6 z-40 flex h-14 w-14 items-center justify-center rounded-full bg-indigo-600 text-white shadow-lg hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
    @svg('lucide-plus', 'h-7 w-7')
</a>
