{{-- Prev/next arrows around a Period title. $params are extra query values kept on the links. --}}
@props(['period', 'route', 'params' => []])
@php
    $prev = $period->shift(-1);
    $next = $period->shift(1);
@endphp
<div class="flex items-center justify-between bg-white px-2 py-2 sm:rounded-lg shadow-sm">
    @if ($prev)<a href="{{ route($route, $params + $prev->query()) }}" class="p-2 rounded-full hover:bg-gray-100" aria-label="Previous">@svg('lucide-chevron-left', 'h-5 w-5')</a>@else<span class="p-2 h-9 w-9"></span>@endif
    <span class="font-semibold text-gray-900">{{ $period->title() }}</span>
    @if ($next)<a href="{{ route($route, $params + $next->query()) }}" class="p-2 rounded-full hover:bg-gray-100" aria-label="Next">@svg('lucide-chevron-right', 'h-5 w-5')</a>@else<span class="p-2 h-9 w-9"></span>@endif
</div>
