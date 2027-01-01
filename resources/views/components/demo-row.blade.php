{{-- Sample transaction row for the welcome and auth pages. Same markup as x-transaction-row, no model. --}}
@props(['icon', 'color', 'title', 'sub', 'amount', 'type' => 'expense'])
<div class="flex items-center gap-3 px-4 py-3">
    <x-icon-badge :icon="$icon" :color="$color" />
    <div class="min-w-0 flex-1">
        <p class="truncate font-medium text-gray-900">{{ $title }}</p>
        <p class="truncate text-xs text-gray-500">{{ $sub }}</p>
    </div>
    <x-money :amount="$amount" :type="$type" />
</div>
