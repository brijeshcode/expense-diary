{{-- Needs `type`, `scope`, `categoryId`, `more`, `q` in the parent x-data. Shows only categories matching type + scope. --}}
@props(['categories', 'scope'])
@foreach ($categories as $category)
    <button type="button" @click="categoryId = '{{ $category->id }}'"
        x-show="type === '{{ $category->type->value }}' && scope === '{{ $scope }}' && (q ? @js(mb_strtolower($category->name)).includes(q.trim().toLowerCase()) : (more || {{ $category->is_quick ? 'true' : 'false' }}))"
        class="flex min-h-[44px] flex-col items-center gap-1 rounded-lg p-1 text-center transition active:scale-95"
        :class="categoryId === '{{ $category->id }}' ? 'pop bg-brand-50 ring-2 ring-brand-500' : ''">
        <x-icon-badge :icon="$category->icon" :color="$category->color" />
        <span class="w-full truncate text-xs text-gray-700">{{ $category->name }}</span>
    </button>
@endforeach
