{{-- Needs `color` in the parent x-data. Any #RRGGBB is valid; a colour outside the palette shows as a selected swatch before the + button. --}}
<div class="flex flex-wrap items-center gap-3" x-data="{ palette: @js(config('money.colors')) }">
    @foreach (config('money.colors') as $hex)
        <button type="button" @click="color = '{{ $hex }}'" aria-label="{{ $hex }}"
            :class="color === '{{ $hex }}' ? 'ring-2 ring-offset-2 ring-gray-900' : ''"
            class="h-8 w-8 rounded-full" style="background-color: {{ $hex }}"></button>
    @endforeach
    <span x-show="!palette.includes(color)" x-cloak :style="'background-color:' + color" aria-label="{{ __('Custom colour') }}"
        class="h-8 w-8 rounded-full ring-2 ring-offset-2 ring-gray-900"></span>
    <label aria-label="{{ __('Custom colour') }}" title="{{ __('Custom colour') }}"
        class="relative flex h-8 w-8 cursor-pointer items-center justify-center overflow-hidden rounded-full border border-dashed border-gray-400 text-gray-500">
        @svg('lucide-plus', 'h-4 w-4')
        <input type="color" :value="color" @input="color = $event.target.value" class="absolute inset-0 h-full w-full cursor-pointer opacity-0">
    </label>
    <input type="hidden" name="color" :value="color">
</div>
