{{-- Daily spending heatmap. $days = ['Y-m-d' => paise], $heat = '12m' or a year, $years = tab years, $listRoute = transactions route. --}}
@props(['days', 'heat', 'years', 'listRoute'])
@php
    [$from, $to] = \App\Actions\Dashboard\DailySpend::bounds($heat);
    $start = $from->startOfWeek();
    $weeks = (int) ceil(($start->diffInDays($to) + 1) / 7);
    $max = max(1, max($days ?: [0]));
    $shades = ['bg-gray-200', 'bg-brand-200', 'bg-brand-400', 'bg-brand-600', 'bg-brand-800'];
    $level = fn ($v) => $v > 0 ? min(4, (int) ceil($v * 4 / $max)) : 0;
    $cell = 15; // 12px square + 3px gap
    $months = []; $prev = null;
    for ($w = 0; $w < $weeks; $w++) {
        $m = $start->addWeeks($w)->max($from)->format('M');
        if ($m !== $prev) { $months[$w] = $m; $prev = $m; }
    }
@endphp
<div x-data="{ info: '', href: '' }">
    <div class="mb-2 flex items-center justify-between gap-2">
        <h3 class="text-lg font-medium text-gray-900">Daily spending</h3>
        <div class="flex max-w-[60%] overflow-x-auto rounded-lg bg-gray-100 p-0.5 text-[11px] font-medium" style="scrollbar-width: none">
            @foreach (['12m' => 'Last 12 months'] + array_combine($years, $years) as $value => $label)
                <a href="{{ request()->fullUrlWithQuery(['heat' => $value === '12m' ? null : $value]) }}" @class(['shrink-0 whitespace-nowrap rounded-md px-3 py-2 transition', 'bg-white text-gray-900 shadow' => (string) $value === $heat, 'text-gray-500' => (string) $value !== $heat])>{{ $label }}</a>
            @endforeach
        </div>
    </div>
    <div class="overflow-x-auto pb-1" style="scrollbar-width: thin" x-init="$nextTick(() => $el.scrollLeft = {{ $heat === '12m' ? '$el.scrollWidth' : 0 }})">
        <div class="flex w-max gap-[3px] text-[10px] text-gray-500">
            <div class="mr-1 grid grid-rows-[15px_repeat(7,12px)] gap-[3px] leading-[12px]">
                <span></span>
                @foreach (['Mon', '', 'Wed', '', 'Fri', '', ''] as $label)<span>{{ $label }}</span>@endforeach
            </div>
            @for ($w = 0; $w < $weeks; $w++)
                <div class="grid grid-rows-[15px_repeat(7,12px)] gap-[3px]">
                    <span class="relative h-[15px] w-3"><span class="absolute left-0 whitespace-nowrap">{{ $months[$w] ?? '' }}</span></span>
                    @for ($d = 0; $d < 7; $d++)
                        @php $day = $start->addDays($w * 7 + $d); $key = $day->toDateString(); @endphp
                        @if ($day->lt($from) || $day->gt($to))
                            <span class="h-3 w-3"></span>
                        @else
                            @php $total = $days[$key] ?? 0; @endphp
                            <button type="button" aria-label="{{ $day->format('D, j M Y') }}" class="h-3 w-3 rounded-[2px] {{ $shades[$level($total)] }}"
                                @if ($total) @click="info = @js($day->format('D, j M Y').' · '.\App\Support\Money::whole($total)); href = @js(route($listRoute, ['from' => $key, 'to' => $key]))" @mouseenter="info = @js($day->format('D, j M Y').' · '.\App\Support\Money::whole($total)); href = @js(route($listRoute, ['from' => $key, 'to' => $key]))" @endif></button>
                        @endif
                    @endfor
                </div>
            @endfor
        </div>
    </div>
    <div class="mt-2 flex items-center justify-between text-xs text-gray-500">
        <p class="min-h-[1rem]" x-show="info" x-cloak><span x-text="info"></span> <a :href="href" class="font-medium text-brand-600">View</a></p>
        <p x-show="!info" class="min-h-[1rem]">Tap a day to see its spend</p>
        <div class="flex items-center gap-1">Less @foreach ($shades as $s)<span class="h-3 w-3 rounded-[2px] {{ $s }}"></span>@endforeach More</div>
    </div>
</div>
