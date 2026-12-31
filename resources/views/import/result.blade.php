<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">{{ __('Import finished') }}</h2></x-slot>

    <div class="py-6 max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-4">
        <x-card>
            <p class="text-2xl font-semibold text-gray-900">{{ $result['imported'] }} imported</p>
            <p class="text-sm text-gray-600">{{ count($result['skipped']) }} skipped</p>
            @if ($result['created'])
                <p class="mt-3 text-sm text-gray-700">New categories: {{ implode(', ', $result['created']) }}</p>
            @endif
        </x-card>

        @if ($result['skipped'])
            <x-card title="Skipped rows">
                <ul class="divide-y text-sm">
                    @foreach (array_slice($result['skipped'], 0, 200) as $s)
                        <li class="flex gap-3 py-1.5"><span class="w-16 shrink-0 text-gray-500">Row {{ $s['row'] }}</span><span>{{ $s['reason'] }}</span></li>
                    @endforeach
                </ul>
                @if (count($result['skipped']) > 200)
                    <p class="mt-2 text-xs text-gray-500">Showing the first 200. Download the full list.</p>
                @endif
                <a href="{{ route('import.skipped') }}" class="mt-3 inline-block text-sm font-medium text-indigo-600">Download skipped rows (CSV)</a>
            </x-card>
        @endif

        <a href="{{ route('dashboard') }}"><x-primary-button type="button">Done</x-primary-button></a>
    </div>
</x-app-layout>
