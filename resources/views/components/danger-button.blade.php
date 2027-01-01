<button {{ $attributes->merge(['type' => 'submit', 'class' => 'btn inline-flex min-h-[44px] items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 disabled:opacity-60 border border-transparent bg-red-600 text-white shadow-sm hover:bg-red-500 focus-visible:ring-red-500']) }}>
    {{ $slot }}
</button>
