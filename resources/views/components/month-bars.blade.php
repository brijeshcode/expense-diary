{{-- Plain HTML bars. $series = [['label' => str, 'total' => paise, 'href' => url|null], ...]; 'active' => true marks the highlighted bar (default: the last).
     $range = the current ?bars= value (6|12|24|all) to show the range selector, null to hide it. Many bars scroll sideways, starting at the latest. --}}
@props(['series', 'range' => null, 'budget' => null])
@php
    $max = max(1, collect($series)->max('total'), (int) $budget);
    $active = collect($series)->search(fn ($p) => $p['active'] ?? false);
    $last = $active === false ? count($series) - 1 : $active;
    $scroll = count($series) > 7;
@endphp
<div>
    @if ($range)
        <div class="mb-2 flex justify-end">
            <div class="flex rounded-lg bg-gray-100 p-0.5 text-[11px] font-medium">
                @foreach (['6' => '6M', '12' => '12M', '24' => '24M', 'all' => 'All'] as $value => $label)
                    <a href="{{ request()->fullUrlWithQuery(['bars' => $value]) }}" @class(['rounded-md px-3 py-2 transition', 'bg-white text-gray-900 shadow' => $range === $value, 'text-gray-500' => $range !== $value])>{{ $label }}</a>
                @endforeach
            </div>
        </div>
    @endif
    <div class="{{ $scroll ? 'overflow-x-auto pb-1' : '' }}" style="scrollbar-width: thin" x-data x-init="$nextTick(() => { const a = $el.querySelector('[data-active]'); $el.scrollLeft = a ? a.offsetLeft - ($el.clientWidth - a.offsetWidth) / 2 : $el.scrollWidth })">
        <div class="relative flex h-40 items-end {{ $scroll ? 'w-max gap-1' : 'gap-2' }}">
            @if ($budget)
                {{-- ponytail: 19px ≈ month label + gap under the bars; adjust if the label size changes. --}}
                <div class="pointer-events-none absolute inset-x-0 border-t-2 border-dashed border-red-400" style="bottom: calc(19px + {{ intdiv($budget * 70, $max) }}%)">
                    <span class="absolute -top-2.5 left-0 z-10 rounded bg-white px-1 text-[10px] leading-4 text-red-500">Budget {{ \App\Support\Money::whole($budget) }}</span>
                </div>
            @endif
            @foreach ($series as $i => $point)
                @php $href = $point['href'] ?? null; @endphp
                <{{ $href ? 'a' : 'div' }} @if ($href) href="{{ $href }}" @endif @if ($i === $last) data-active @endif class="flex h-full flex-col items-center justify-end gap-1 {{ $scroll ? 'w-10 shrink-0' : 'min-w-0 flex-1' }}">
                    <span class="text-[10px] tabular-nums text-gray-500">{{ $point['total'] ? \App\Support\Money::whole($point['total']) : '' }}</span>
                    <div style="--i: {{ $i }}; height: {{ max(1, intdiv($point['total'] * 70, $max)) }}%" class="bar-grow w-full rounded-t {{ $i === $last ? 'bg-brand-600' : 'bg-brand-200' }}"></div>
                    <span class="whitespace-nowrap {{ $scroll ? 'text-[9px]' : 'text-[10px]' }} {{ $i === $last ? 'font-semibold text-gray-900' : 'text-gray-500' }}">{{ $point['label'] }}</span>
                </{{ $href ? 'a' : 'div' }}>
            @endforeach
        </div>
    </div>
</div>
