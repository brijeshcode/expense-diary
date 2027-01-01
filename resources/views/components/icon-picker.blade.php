{{-- Needs `icon` (and `color` for the preview) in the parent x-data. --}}
<div x-data="{ q: '' }" class="space-y-2">
    <input type="search" x-model="q" placeholder="{{ __('Search icons') }}" aria-label="{{ __('Search icons') }}"
        class="w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
    <div class="max-h-64 space-y-3 overflow-y-auto rounded-md border border-gray-200 p-2">
        @foreach (config('money.icon_groups') as $group => $names)
            <div x-show="!q.trim() || @js($names).some(n => (n + ' {{ strtolower($group) }}').includes(q.trim().toLowerCase()))">
                <div class="mb-1 text-xs font-medium uppercase tracking-wide text-gray-400">{{ __($group) }}</div>
                <div class="grid grid-cols-6 gap-2 sm:grid-cols-10">
                    @foreach ($names as $name)
                        <button type="button" @click="icon = '{{ $name }}'" title="{{ $name }}"
                            x-show="!q || '{{ $name }} {{ strtolower($group) }}'.includes(q.trim().toLowerCase())"
                            :class="icon === '{{ $name }}' ? 'text-white ring-2 ring-offset-1 ring-gray-900' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'"
                            :style="icon === '{{ $name }}' ? 'background-color:' + color : ''"
                            class="flex h-10 w-10 items-center justify-center rounded-full">
                            <x-glyph :name="$name" class="h-5 w-5" />
                        </button>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
    <input type="hidden" name="icon" :value="icon">
</div>
