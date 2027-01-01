{{-- Needs `type`, `scope`, `categoryId`, `open`, `more`, `q` in the parent x-data. Shows only categories matching type + scope. `selected` renders the collapsed chosen-category row instead of grid tiles. --}}
@props(['categories', 'scope', 'selected' => false])
@foreach ($categories as $category)
    @if ($selected)
        <button type="button" @click="open = true" x-show="categoryId === '{{ $category->id }}'"
            class="flex w-full min-h-[44px] items-center gap-3 rounded-lg p-2 text-left" style="background-color: {{ $category->color }}22">
            <x-icon-badge :icon="$category->icon" :color="$category->color" />
            <span class="flex-1 truncate font-medium text-gray-900">{{ $category->name }}</span>
            <span class="text-xs text-gray-500">Change</span>
        </button>
    @else
    <button type="button" @click="categoryId = '{{ $category->id }}'; open = false"
        x-show="type === '{{ $category->type->value }}' && scope === '{{ $scope }}' && (q ? @js(mb_strtolower($category->name)).includes(q.trim().toLowerCase()) : (more || {{ $category->is_quick ? 'true' : 'false' }}))"
        class="flex min-h-[44px] flex-col items-center gap-1 rounded-lg p-1 text-center transition active:scale-95"
        :class="categoryId === '{{ $category->id }}' ? 'pop bg-brand-50 ring-2 ring-brand-500' : ''">
        <x-icon-badge :icon="$category->icon" :color="$category->color" />
        <span class="w-full truncate text-xs text-gray-700">{{ $category->name }}</span>
    </button>
    @endif
@endforeach
