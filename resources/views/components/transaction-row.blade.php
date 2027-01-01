@props(['transaction', 'showCreator' => false])
@php
    $t = $transaction;
    $isTransfer = $t->type->value === 'transfer';
    $showAccount = $t->creator->accounts_enabled;
    $title = $isTransfer ? 'Transfer' : ($t->description ?: $t->category->name);
    $subtitle = $isTransfer
        ? ($showAccount ? $t->account->name.' → '.$t->toAccount->name : 'Between accounts')
        : $t->category->name.($showAccount ? ' · '.($t->account?->name ?? 'No account') : '').($showCreator ? ' · added by '.$t->creator->name : '');
    $canEdit = auth()->user()->can('manage', $t);
@endphp
@if ($canEdit)<a href="{{ route('transactions.edit', $t) }}" class="flex items-center gap-3 px-4 py-3 hover:bg-gray-50">@else<div class="flex items-center gap-3 px-4 py-3">@endif
    @if ($isTransfer)
        <x-icon-badge icon="arrow-left-right" color="#6b7280" />
    @else
        <x-icon-badge :icon="$t->category->icon" :color="$t->category->color" />
    @endif
    <div class="min-w-0 flex-1">
        <p class="truncate font-medium text-gray-900">{{ $title }}@if ($t->note) <span class="font-normal text-gray-500">· {{ $t->note }}</span>@endif</p>
        <p class="truncate text-xs text-gray-500">{{ $subtitle }}</p>
    </div>
    <x-money :amount="$t->amount" :type="$isTransfer ? null : $t->type->value" />
@if ($canEdit)</a>@else</div>@endif
