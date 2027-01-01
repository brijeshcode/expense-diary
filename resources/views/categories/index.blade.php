<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">{{ __('Categories') }}</h2></x-slot>

    <x-form-errors />

    <x-card x-data="{ type: 'expense', q: '' }">
        @if ($hasHousehold)
            <div class="mb-3 flex gap-1 rounded-lg bg-gray-100 p-1 text-sm font-medium">
                @foreach (['personal' => 'Personal', 'family' => 'Family'] as $key => $label)
                    <a href="{{ route('categories.index', ['scope' => $key]) }}" class="flex-1 rounded-md px-3 py-1.5 text-center {{ $scope === $key ? 'bg-white text-brand-700 shadow' : 'text-gray-600' }}">{{ $label }}</a>
                @endforeach
            </div>
        @endif

        <div class="mb-3 flex items-center gap-2">
            <div class="flex flex-1 gap-1 rounded-lg bg-gray-100 p-1 text-sm font-medium">
                @foreach (array_filter(['expense' => 'Expense', 'income' => 'Income'], fn ($k) => $k === 'expense' || auth()->user()->income_enabled, ARRAY_FILTER_USE_KEY) as $key => $label)
                    <button type="button" @click="type = '{{ $key }}'" :class="type === '{{ $key }}' ? 'bg-white text-brand-700 shadow' : 'text-gray-600'" class="flex-1 rounded-md px-3 py-1.5">{{ $label }}</button>
                @endforeach
            </div>
            <input type="search" x-model="q" placeholder="Search" aria-label="Search categories" class="w-32 rounded-md border-gray-300 px-2 py-1.5 text-sm sm:w-48">
        </div>

        <div class="grid grid-cols-4 gap-2 sm:grid-cols-6 lg:grid-cols-8">
            @foreach ($categories as $category)
                <div x-show="type === '{{ $category->type->value }}' && (!q.trim() || @js(mb_strtolower($category->name)).includes(q.trim().toLowerCase()))" class="relative">
                    <a href="{{ route('categories.edit', $category) }}" class="flex flex-col items-center gap-1 rounded-lg p-1 text-center hover:bg-gray-50">
                        <x-icon-badge :icon="$category->icon" :color="$category->color" />
                        <span class="w-full truncate text-xs text-gray-700">{{ $category->name }}</span>
                    </a>
                    <form method="POST" action="{{ route('categories.quick', $category) }}" class="absolute -right-0.5 -top-0.5">@csrf @method('PATCH')
                        <button class="rounded-full bg-white p-0.5 shadow {{ $category->is_quick ? 'text-amber-500' : 'text-gray-300' }}" title="{{ __('Show in quick categories') }}" aria-label="{{ __('Toggle quick') }}">
                            @svg('lucide-star', 'h-3.5 w-3.5'.($category->is_quick ? ' fill-current' : ''))
                        </button>
                    </form>
                </div>
            @endforeach
        </div>

        <a :href="@js(route('categories.create', ['scope' => $scope])) + '&type=' + type" class="mt-4 inline-block text-sm font-medium text-brand-600">+ Add category</a>
    </x-card>
</x-app-layout>
