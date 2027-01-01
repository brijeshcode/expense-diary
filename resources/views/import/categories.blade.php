<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">{{ __('Categories and accounts') }}</h2></x-slot>

    <div class="py-6 max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-4">
        <x-form-errors />

        <p class="px-4 sm:px-0 text-sm text-gray-600">
            {{ $total - $invalid }} of {{ $total }} rows are valid. @if ($invalid) {{ $invalid }} will be skipped and listed afterwards. @endif
            Importing into {{ $scope === 'family' ? 'family' : 'personal' }} money.
        </p>

        <form method="POST" action="{{ route('import.run', $id) }}" class="space-y-4">
            @csrf
            <x-card title="Categories">
                <ul class="divide-y">
                    @foreach ($categories as $i => $c)
                        <li class="grid grid-cols-2 items-center gap-3 py-2">
                            <div class="min-w-0">
                                <p class="truncate font-medium text-gray-900">{{ $c['name'] }}</p>
                                <p class="text-xs text-gray-500">{{ ucfirst($c['type']) }} · {{ $c['count'] }} rows</p>
                            </div>
                            <x-select-input :name="'categories['.$i.']'">
                                <option value="new" @selected($c['match'] === null)>Create new category</option>
                                @foreach ($existingCategories->where('type', $c['type']) as $e)
                                    <option value="{{ $e->id }}" @selected($c['match'] === $e->id)>{{ $e->name }}</option>
                                @endforeach
                            </x-select-input>
                        </li>
                    @endforeach
                </ul>
            </x-card>

            @if ($accounts)
                <x-card title="Accounts">
                    <ul class="divide-y">
                        @foreach ($accounts as $i => $a)
                            <li class="grid grid-cols-2 items-center gap-3 py-2">
                                <div class="min-w-0">
                                    <p class="truncate font-medium text-gray-900">{{ $a['name'] }}</p>
                                    <p class="text-xs text-gray-500">{{ $a['count'] }} rows</p>
                                </div>
                                <x-select-input :name="'accounts['.$i.']'">
                                    <option value="none" @selected($a['default'] === 'none')>No account</option>
                                    <option value="create" @selected($a['default'] === 'create')>Create account "{{ $a['name'] }}"</option>
                                    @foreach ($ownAccounts as $own)
                                        <option value="{{ $own->id }}" @selected($a['match'] === $own->id)>{{ $own->name }}</option>
                                    @endforeach
                                </x-select-input>
                            </li>
                        @endforeach
                    </ul>
                </x-card>
            @endif

            <div class="flex gap-3 px-4 sm:px-0">
                <x-primary-button>Import {{ $total - $invalid }} rows</x-primary-button>
                <a href="{{ route('import.map', $id) }}" class="self-center text-sm text-gray-600">Back</a>
            </div>
        </form>
    </div>
</x-app-layout>
