{{-- Needs `color` in the parent x-data. --}}
<div class="flex flex-wrap gap-3">
    @foreach (config('money.colors') as $hex)
        <button type="button" @click="color = '{{ $hex }}'" aria-label="{{ $hex }}"
            :class="color === '{{ $hex }}' ? 'ring-2 ring-offset-2 ring-gray-900' : ''"
            class="h-8 w-8 rounded-full" style="background-color: {{ $hex }}"></button>
    @endforeach
    <input type="hidden" name="color" :value="color">
</div>
