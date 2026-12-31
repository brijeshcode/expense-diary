@php $isEdit = $goal->exists; @endphp
<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">{{ $isEdit ? __('Edit goal') : __('Add goal') }}</h2></x-slot>
    <div class="py-4 max-w-xl mx-auto sm:px-6 lg:px-8 space-y-4">
        <x-card>
            <form method="POST" action="{{ $isEdit ? route('goals.update', $goal) : route('goals.store') }}" class="space-y-4"
                x-data="{ icon: @js(old('icon', $goal->icon)), color: @js(old('color', $goal->color)) }">
                @csrf
                @if ($isEdit) @method('PUT') @endif
                <input type="hidden" name="scope" value="{{ $scope }}">
                <x-form-errors />

                <div class="flex items-center gap-3">
                    <span class="inline-flex h-12 w-12 items-center justify-center rounded-full text-white" :style="'background-color:' + color">
                        @foreach (config('money.icons') as $name)
                            <span x-show="icon === '{{ $name }}'">@svg('lucide-'.$name, 'h-6 w-6')</span>
                        @endforeach
                    </span>
                    <div class="flex-1">
                        <x-input-label for="name" value="Name" />
                        <x-text-input id="name" name="name" class="mt-1 block w-full" maxlength="120" :value="old('name', $goal->name)" required />
                    </div>
                </div>
                <div>
                    <x-input-label for="target_amount" value="Target (₹)" />
                    <x-text-input id="target_amount" name="target_amount" inputmode="decimal" class="mt-1 block w-full" :value="old('target_amount', $isEdit ? \App\Support\Money::toInput($goal->target_amount) : '')" required />
                </div>
                <div>
                    <x-input-label for="target_date" value="Target date (optional)" />
                    <x-text-input id="target_date" name="target_date" type="date" class="mt-1 block w-full" :value="old('target_date', $goal->target_date?->format('Y-m-d'))" />
                </div>
                <div><x-input-label value="Colour" class="mb-2" /><x-color-picker /></div>
                <div><x-input-label value="Icon" class="mb-2" /><x-icon-picker /></div>
                @if ($isEdit)
                    <input type="hidden" name="archived" value="0">
                    <label class="flex items-center gap-2 text-sm text-gray-700"><input type="checkbox" name="archived" value="1" class="rounded border-gray-300" @checked(old('archived', $goal->archived))> Archived</label>
                @endif
                <x-primary-button class="w-full justify-center py-3">Save</x-primary-button>
            </form>
        </x-card>
        @if ($isEdit)
            <x-action-button :action="route('goals.destroy', $goal)" method="DELETE" danger confirm="Delete this goal and its contributions?">Delete goal</x-action-button>
        @endif
    </div>
</x-app-layout>
