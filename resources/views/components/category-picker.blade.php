{{-- Needs `type`, `scope`, `categoryId` in the parent x-data. Shows only categories matching type + scope. --}}
@props(['categories', 'scope'])
@foreach ($categories as $category)
    <button type="button" @click="categoryId = '{{ $category->id }}'"
        x-show="type === '{{ $category->type->value }}' && scope === '{{ $scope }}'"
        class="flex flex-col items-center gap-1 rounded-lg p-1 text-center"
        :class="categoryId === '{{ $category->id }}' ? 'bg-indigo-50 ring-2 ring-indigo-500' : ''">
        <x-icon-badge :icon="$category->icon" :color="$category->color" />
        <span class="w-full truncate text-xs text-gray-700">{{ $category->name }}</span>
    </button>
@endforeach
