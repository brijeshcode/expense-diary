@php($isOwner = auth()->user()->can('manage', $household))
<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">{{ $household->name }}</h2></x-slot>

    <div class="py-6 max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-4">
        @if ($isOwner)
            <x-card title="Invite code">
                <p class="font-mono text-2xl tracking-widest">{{ $household->invite_code }}</p>
                <p class="text-sm text-gray-500 mb-3">Share this code so others can join.</p>
                <x-action-button :action="route('household.regenerate-code', $household)">Regenerate code</x-action-button>
            </x-card>
        @endif

        <x-card title="Members">
            <ul class="divide-y">
                @foreach ($household->users as $member)
                    <li class="flex items-center justify-between py-2">
                        <span>{{ $member->name }} <span class="text-xs text-gray-500">({{ $member->pivot->role }})</span></span>
                        @can('removeMember', [$household, $member])
                            <x-action-button :action="route('household.members.remove', [$household, $member])" method="DELETE" danger :confirm="'Remove '.$member->name.'?'">Remove</x-action-button>
                        @endcan
                    </li>
                @endforeach
            </ul>
        </x-card>

        @can('leave', $household)
            <x-action-button :action="route('household.leave', $household)" danger confirm="Leave this family group?">Leave group</x-action-button>
        @endcan
        @can('delete', $household)
            <x-action-button :action="route('household.destroy', $household)" method="DELETE" danger confirm="Delete this family group?">Delete group</x-action-button>
        @endcan
    </div>
</x-app-layout>
