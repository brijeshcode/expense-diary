{{-- Spent vs budget ring. $bp = filled share in basis points (0-10000). pathLength=10000 keeps all numbers integers. --}}
@props(['bp', 'over' => false, 'hasBudget' => true])
<svg viewBox="0 0 120 120" class="h-40 w-40 shrink-0 -rotate-90" role="img" aria-label="Budget used">
    <circle cx="60" cy="60" r="50" fill="none" class="stroke-track" stroke="#e5e7eb" stroke-width="12" />
    @if ($hasBudget && $bp > 0)
        <circle class="ring-draw" cx="60" cy="60" r="50" fill="none" stroke="{{ $over ? '#dc2626' : '#0f7a55' }}" stroke-width="12" stroke-linecap="round"
            pathLength="10000" stroke-dasharray="{{ $bp }} 10000" />
    @endif
</svg>
