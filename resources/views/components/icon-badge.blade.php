@props(['icon', 'color', 'size' => 'md'])
@php
    $box = ['sm' => 'h-8 w-8', 'md' => 'h-10 w-10', 'lg' => 'h-12 w-12'][$size];
    $glyph = ['sm' => 'h-4 w-4', 'md' => 'h-5 w-5', 'lg' => 'h-6 w-6'][$size];
@endphp
<span {{ $attributes->merge(['class' => "inline-flex shrink-0 items-center justify-center rounded-full text-white $box"]) }} style="background-color: {{ $color }}">
    <x-glyph :name="$icon" :class="$glyph" />
</span>
