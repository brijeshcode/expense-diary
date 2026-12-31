@props(['month', 'route', 'params' => []])
<div class="flex items-center justify-between bg-white px-2 py-2 sm:rounded-lg shadow-sm">
    <a href="{{ route($route, $params + ['month' => $month->copy()->subMonth()->format('Y-m')]) }}" class="p-2 rounded-full hover:bg-gray-100" aria-label="Previous month">@svg('lucide-chevron-left', 'h-5 w-5')</a>
    <span class="font-semibold text-gray-900">{{ $month->format('F Y') }}</span>
    <a href="{{ route($route, $params + ['month' => $month->copy()->addMonth()->format('Y-m')]) }}" class="p-2 rounded-full hover:bg-gray-100" aria-label="Next month">@svg('lucide-chevron-right', 'h-5 w-5')</a>
</div>
