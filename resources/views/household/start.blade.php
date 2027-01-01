<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">{{ __('Family') }}</h2></x-slot>

    <x-card title="Create a family group">
        <form method="POST" action="{{ route('household.store') }}" class="space-y-3">
            @csrf
            <x-text-input name="name" maxlength="100" class="block w-full" placeholder="Family name" :value="old('name')" required />
            <x-input-error :messages="$errors->get('name')" />
            <x-primary-button>Create</x-primary-button>
        </form>
    </x-card>

    <x-card title="Join with an invite code">
        <form method="POST" action="{{ route('household.join') }}" class="space-y-3">
            @csrf
            <x-text-input name="invite_code" maxlength="20" autocomplete="off" class="block w-full uppercase" placeholder="ABCD1234" :value="old('invite_code')" required />
            <x-input-error :messages="$errors->get('invite_code')" />
            <x-primary-button>Join</x-primary-button>
        </form>
    </x-card>
</x-app-layout>
