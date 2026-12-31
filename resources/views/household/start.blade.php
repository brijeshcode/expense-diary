<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">{{ __('Family') }}</h2></x-slot>

    <div class="py-6 max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-4">
        <x-card title="Create a family group">
            <form method="POST" action="{{ route('household.store') }}" class="space-y-3">
                @csrf
                <x-text-input name="name" class="block w-full" placeholder="Family name" :value="old('name')" required />
                <x-input-error :messages="$errors->get('name')" />
                <x-primary-button>Create</x-primary-button>
            </form>
        </x-card>

        <x-card title="Join with an invite code">
            <form method="POST" action="{{ route('household.join') }}" class="space-y-3">
                @csrf
                <x-text-input name="invite_code" class="block w-full uppercase" placeholder="ABCD1234" :value="old('invite_code')" required />
                <x-input-error :messages="$errors->get('invite_code')" />
                <x-primary-button>Join</x-primary-button>
            </form>
        </x-card>
    </div>
</x-app-layout>
