{{-- Donut of category shares. $slices = [['bp' => int, 'color' => '#hex'], ...]. Centre content is the slot. --}}
@props(['slices'])
@php $offset = 0; @endphp
<div class="relative h-40 w-40 shrink-0">
    <svg viewBox="0 0 120 120" class="h-full w-full -rotate-90" role="img" aria-label="Spend by category">
        <circle cx="60" cy="60" r="50" fill="none" class="stroke-track" stroke="#e5e7eb" stroke-width="16" />
        @foreach ($slices as $s)
            <circle class="ring-draw" cx="60" cy="60" r="50" fill="none" stroke="{{ $s['color'] }}" stroke-width="16" pathLength="10000"
                stroke-dasharray="{{ $s['bp'] }} 10000" stroke-dashoffset="-{{ $offset }}" />
            @php $offset += $s['bp']; @endphp
        @endforeach
    </svg>
    <div class="absolute inset-0 flex flex-col items-center justify-center text-center">{{ $slot }}</div>
</div>
