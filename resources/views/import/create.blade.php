<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">{{ __('Import transactions') }}</h2></x-slot>

    <div class="py-6 max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-4">
        <x-form-errors />

        <x-card>
            <form method="POST" action="{{ route('import.upload') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <x-input-label for="file" value="CSV or tab-separated file (max 10 MB)" />
                    <input id="file" name="file" type="file" accept=".csv,.tsv,.txt,text/csv" required class="mt-1 block w-full text-sm text-gray-700" />
                    <p class="mt-1 text-xs text-gray-500">Export from your previous money app. Commas, semicolons or tabs all work. Moneyview exports are recognised automatically. Re-importing the same file skips rows already imported.</p>
                </div>
                @if ($household)
                    <div>
                        <x-input-label for="scope" value="Import into" />
                        <x-select-input id="scope" name="scope" class="mt-1">
                            <option value="personal">My money</option>
                            <option value="family">{{ $household->name }} (family)</option>
                        </x-select-input>
                    </div>
                @else
                    <input type="hidden" name="scope" value="personal">
                @endif
                <x-primary-button>Upload</x-primary-button>
            </form>
        </x-card>
    </div>
</x-app-layout>
