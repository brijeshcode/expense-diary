{{-- Plain HTML bars. $series = [['label' => str, 'total' => paise, 'href' => url|null], ...]; the last one is highlighted. --}}
@props(['series'])
@php
    $max = max(1, collect($series)->max('total'));
    $last = count($series) - 1;
@endphp
<div class="flex h-40 items-end gap-2">
    @foreach ($series as $i => $point)
        @php $href = $point['href'] ?? null; @endphp
        <{{ $href ? 'a' : 'div' }} @if ($href) href="{{ $href }}" @endif class="flex h-full min-w-0 flex-1 flex-col items-center justify-end gap-1">
            <span class="text-[10px] tabular-nums text-gray-500">{{ $point['total'] ? \App\Support\Money::whole($point['total']) : '' }}</span>
            <div class="w-full rounded-t {{ $i === $last ? 'bg-indigo-600' : 'bg-indigo-200' }}" style="height: {{ max(1, intdiv($point['total'] * 70, $max)) }}%"></div>
            <span class="whitespace-nowrap text-[10px] {{ $i === $last ? 'font-semibold text-gray-900' : 'text-gray-500' }}">{{ $point['label'] }}</span>
        </{{ $href ? 'a' : 'div' }}>
    @endforeach
</div>
