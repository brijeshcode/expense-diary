{{-- Needs `icon` (and `color` for the preview) in the parent x-data. --}}
<div class="grid grid-cols-6 gap-2 sm:grid-cols-10">
    @foreach (config('money.icons') as $name)
        <button type="button" @click="icon = '{{ $name }}'" title="{{ $name }}"
            :class="icon === '{{ $name }}' ? 'text-white ring-2 ring-offset-1 ring-gray-900' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'"
            :style="icon === '{{ $name }}' ? 'background-color:' + color : ''"
            class="flex h-10 w-10 items-center justify-center rounded-full">
            @svg('lucide-'.$name, 'h-5 w-5')
        </button>
    @endforeach
    <input type="hidden" name="icon" :value="icon">
</div>
