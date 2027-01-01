{{-- Daily spending heatmap, one block of week columns per month. $days = ['Y-m-d' => paise], $heat = '12m' or a year, $years = tab years, $listRoute = transactions route.
     Hover/tap a day loads that day's rows from the transactions list fragment. --}}
@props(['days', 'heat', 'years', 'listRoute'])
@php
    [$from, $to] = \App\Actions\Dashboard\DailySpend::bounds($heat);
    $max = max(1, max($days ?: [0]));
    $shades = ['bg-gray-200', 'bg-brand-200', 'bg-brand-400', 'bg-brand-600', 'bg-brand-800'];
    $level = fn ($v) => $v > 0 ? min(4, (int) ceil($v * 4 / $max)) : 0;
    $months = [];
    for ($m = $from->startOfMonth(); $m->lte($to); $m = $m->addMonth()) {
        $first = $m->max($from);
        $last = $m->endOfMonth()->startOfDay()->min($to);
        $start = $first->startOfWeek();
        $months[] = ['label' => $m->format($m->month === 1 || $m->eq($from->startOfMonth()) ? "M 'y" : 'M'), 'first' => $first, 'last' => $last, 'start' => $start, 'weeks' => (int) ceil(($start->diffInDays($last) + 1) / 7)];
    }
    $weekdays = ['Mon' => '#f1f5f9', 'Tue' => '#f97316', 'Wed' => '#eab308', 'Thu' => '#22c55e', 'Fri' => '#3b82f6', 'Sat' => '#a855f7', 'Sun' => '#ef4444'];
@endphp
<style>
    @foreach (array_values($weekdays) as $i => $c).wd-on [data-wd="{{ $i + 1 }}"]:not([data-lv="0"]) { background: {{ $c }}; }
    @endforeach
    .wd-on [data-wd][data-lv="1"] { opacity: .35; } .wd-on [data-wd][data-lv="2"] { opacity: .55; } .wd-on [data-wd][data-lv="3"] { opacity: .8; }
    html:not(.dark) .wd-on [data-wd="1"]:not([data-lv="0"]) { background: #64748b; }
</style>
<div :class="wd && 'wd-on'" x-data="{ info: '', href: '', rows: '', cache: {}, key: null,
    wd: (() => { try { return localStorage.getItem('heat-weekdays') === '1' } catch (e) { return false } })(),
    toggleWd() { this.wd = ! this.wd; try { localStorage.setItem('heat-weekdays', this.wd ? '1' : '0') } catch (e) {} },
    async show(key, info, href) {
        this.key = key; this.info = info; this.href = href;
        if (! (key in this.cache)) {
            this.rows = '';
            const r = await fetch(href + '&fragment=1&after=' + key.slice(0, 7), { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            this.cache[key] = r.ok ? await r.text() : '';
        }
        if (this.key === key) this.rows = this.cache[key];
    } }">
    <div class="mb-3 flex items-center justify-between gap-2">
        <div class="flex items-center gap-3"><h3 class="text-lg font-medium text-gray-900">Daily spending</h3>
            <label class="flex items-center gap-1.5 text-xs text-gray-500"><input type="checkbox" class="rounded border-gray-300 text-brand-600" :checked="wd" @change="toggleWd()"> Colour by weekday</label></div>
        <div class="flex max-w-[60%] overflow-x-auto rounded-lg bg-gray-100 p-0.5 text-[11px] font-medium" style="scrollbar-width: none">
            @foreach (['12m' => 'Last 12 months'] + array_combine($years, $years) as $value => $label)
                <a href="{{ request()->fullUrlWithQuery(['heat' => $value === '12m' ? null : $value]) }}" @class(['shrink-0 whitespace-nowrap rounded-md px-3 py-2 transition', 'bg-white text-gray-900 shadow' => (string) $value === $heat, 'text-gray-500' => (string) $value !== $heat])>{{ $label }}</a>
            @endforeach
        </div>
    </div>
    <div class="overflow-x-auto pb-1" style="scrollbar-width: thin" x-init="$nextTick(() => $el.scrollLeft = {{ $heat === '12m' ? '$el.scrollWidth' : 0 }})">
        <div class="flex min-w-[720px] gap-2 text-[10px] text-gray-500">
            <div class="flex shrink-0 flex-col pr-1"><span class="h-4"></span><div class="grid flex-1 grid-rows-7 gap-[3px]">
                @foreach (['Mon', '', 'Wed', '', 'Fri', '', ''] as $label)<span class="flex items-center">{{ $label }}</span>@endforeach</div>
            </div>
            @foreach ($months as $month)
                <div class="min-w-0" style="flex: {{ $month['weeks'] }} 1 0">
                    <p class="h-4 truncate">{{ $month['label'] }}</p>
                    <div class="grid grid-flow-col gap-[3px]" style="grid-template-rows: repeat(7, minmax(0, 1fr)); grid-template-columns: repeat({{ $month['weeks'] }}, minmax(0, 1fr))">
                        @for ($i = 0; $i < $month['weeks'] * 7; $i++)
                            @php $day = $month['start']->addDays($i); $key = $day->toDateString(); @endphp
                            @if ($day->lt($month['first']) || $day->gt($month['last']))
                                <span class="aspect-square w-full"></span>
                            @else
                                @php $total = $days[$key] ?? 0; @endphp
                                <button type="button" data-wd="{{ $day->dayOfWeekIso }}" data-lv="{{ $level($total) }}" aria-label="{{ $day->format('D, j M Y') }}" class="aspect-square w-full rounded-[2px] {{ $shades[$level($total)] }} {{ $total ? 'hover:ring-2 hover:ring-brand-500' : '' }}"
                                    @if ($total) @click="show(@js($key), @js($day->format('D, j M Y').' · '.\App\Support\Money::whole($total)), @js(route($listRoute, ['from' => $key, 'to' => $key])))" @mouseenter="$el.click()" @endif></button>
                            @endif
                        @endfor
                    </div>
                </div>
            @endforeach
        </div>
    </div>
    <div class="mt-2 flex items-center justify-between text-xs text-gray-500">
        <p class="min-h-[1rem]" x-show="info" x-cloak><span class="font-medium text-gray-900" x-text="info"></span> <a :href="href" class="font-medium text-brand-600">View</a></p>
        <p x-show="!info" class="min-h-[1rem]">Tap or hover a day to see its transactions</p>
        <div x-show="wd" x-cloak class="flex flex-wrap items-center gap-2">@foreach (array_keys($weekdays) as $name)<span class="flex items-center gap-1"><span class="h-3 w-3 rounded-[2px]" data-wd="{{ $loop->iteration }}" data-lv="4"></span>{{ $name }}</span>@endforeach</div>
        <div x-show="! wd" class="flex items-center gap-1">Less @foreach ($shades as $s)<span class="h-3 w-3 rounded-[2px] {{ $s }}"></span>@endforeach More</div>
    </div>
    <div x-show="info" x-cloak class="mt-3 overflow-hidden rounded-lg border border-gray-100 [&_.day-head]:hidden">
        <p x-show="! rows" class="px-4 py-3 text-sm text-gray-500">Loading…</p>
        <div x-html="rows"></div>
    </div>
</div>
