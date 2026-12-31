<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">{{ __('Categories') }}</h2></x-slot>

    <div class="py-6 max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-4">
        <x-form-errors />

        @foreach (['Personal' => [$personal, 'personal'], 'Family' => [$family, 'family']] as $title => [$list, $scope])
            @continue($list === null)
            <x-card :title="$title">
                @foreach (['expense' => 'Expense', 'income' => 'Income'] as $type => $label)
                    <p class="mt-2 text-xs font-semibold uppercase tracking-wide text-gray-500">{{ $label }}</p>
                    <ul class="divide-y">
                        @foreach ($list->where('type.value', $type) as $category)
                            <li class="flex items-center gap-3 py-2">
                                <x-icon-badge :icon="$category->icon" :color="$category->color" size="sm" />
                                <a href="{{ route('categories.edit', $category) }}" class="flex-1 text-gray-900">{{ $category->name }}</a>
                                <form method="POST" action="{{ route('categories.quick', $category) }}">@csrf @method('PATCH')
                                    <button class="rounded-full px-2 py-0.5 text-xs {{ $category->is_quick ? 'bg-indigo-100 text-indigo-700' : 'bg-gray-100 text-gray-500' }}" title="Show in the quick grid">Quick {{ $category->is_quick ? 'on' : 'off' }}</button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                @endforeach
                <a href="{{ route('categories.create', ['scope' => $scope]) }}" class="mt-3 inline-block text-sm font-medium text-indigo-600">+ Add {{ strtolower($title) }} category</a>
            </x-card>
        @endforeach
    </div>
</x-app-layout>
