@php($isOwner = auth()->user()->can('manage', $household))
<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">{{ $household->name }}</h2></x-slot>

    @if ($isOwner)
        <x-card title="Invite code">
            <p class="font-mono text-2xl tracking-widest">{{ $household->invite_code }}</p>
            <p class="text-sm text-gray-500 mb-3">Share this code so others can join.</p>
            <x-confirm-delete :action="route('household.regenerate-code', $household)" method="POST" trigger="secondary" thing="invite code" title="Regenerate invite code?" message="The old code will stop working. Anyone you shared it with will need the new one." confirm-label="Regenerate code">Regenerate code</x-confirm-delete>
        </x-card>
        <x-card title="Rename group">
            <form method="POST" action="{{ route('household.update', $household) }}" class="flex items-start gap-2">
                @csrf @method('PATCH')
                <div class="flex-1">
                    <x-text-input name="name" :value="old('name', $household->name)" maxlength="100" required class="block w-full" />
                    <x-input-error :messages="$errors->get('name')" class="mt-1" />
                </div>
                <x-primary-button>Save</x-primary-button>
            </form>
        </x-card>
    @endif

    <x-card title="Members">
        <ul class="divide-y">
            @foreach ($household->users as $member)
                <li class="flex items-center justify-between py-2">
                    <span>{{ $member->name }} <span class="text-xs text-gray-500">({{ $member->pivot->role }})</span></span>
                    @can('removeMember', [$household, $member])
                        <x-confirm-delete :action="route('household.members.remove', [$household, $member])" :thing="$member->name" :title="'Remove '.$member->name.'?'" :message="$member->name.' will lose access to the family group and its shared data. Their transactions stay in the group.'" confirm-label="Remove member">Remove</x-confirm-delete>
                    @endcan
                </li>
            @endforeach
        </ul>
    </x-card>

    @can('leave', $household)
        <x-confirm-delete :action="route('household.leave', $household)" method="POST" thing="family group" title="Leave this family group?" message="You will lose access to the family group and its shared data. You can rejoin only with a new invite code." confirm-label="Leave group">Leave group</x-confirm-delete>
    @endcan
    @can('delete', $household)
        <x-confirm-delete :action="route('household.destroy', $household)" :thing="'Family group '.$household->name" extra="All family transactions, categories, budgets, bills and goals will be deleted for every member.">Delete group</x-confirm-delete>
    @endcan
</x-app-layout>
