@php $isEdit = $category->exists; @endphp
<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">{{ $isEdit ? __('Edit category') : __('Add category') }}</h2></x-slot>

    <div class="py-6 max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-4">
        <x-card>
            <form method="POST" action="{{ $isEdit ? route('categories.update', $category) : route('categories.store') }}" class="space-y-4"
                x-data="{ type: @js(old('type', $category->type->value)), scope: @js(old('scope', $scope)), icon: @js(old('icon', $category->icon)), color: @js(old('color', $category->color)) }">
                @csrf
                @if ($isEdit) @method('PUT') @endif

                <div class="flex items-center gap-3">
                    <span class="inline-flex h-12 w-12 items-center justify-center rounded-full text-white" :style="'background-color:' + color">
                        @foreach (config('money.icons') as $name)
                            <span x-show="icon === '{{ $name }}'">@svg('lucide-'.$name, 'h-6 w-6')</span>
                        @endforeach
                    </span>
                    <div class="flex-1">
                        <x-input-label for="name" value="Name" />
                        <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name', $category->name)" required />
                    </div>
                </div>
                <x-input-error :messages="$errors->get('name')" />

                <x-segmented name="type" model="type" :options="['expense' => 'Expense', 'income' => 'Income']" />
                @unless ($isEdit)
                    @if ($hasHousehold)
                        <x-segmented name="scope" model="scope" :options="['personal' => 'Personal', 'family' => 'Family']" />
                    @else
                        <input type="hidden" name="scope" value="personal">
                    @endif
                    <x-input-error :messages="$errors->get('scope')" />
                @endunless

                <div><x-input-label value="Colour" class="mb-2" /><x-color-picker /></div>
                <div><x-input-label value="Icon" class="mb-2" /><x-icon-picker /></div>
                <x-input-error :messages="$errors->get('icon')" /><x-input-error :messages="$errors->get('color')" />

                <input type="hidden" name="is_quick" value="0">
                <label class="flex items-center gap-2 text-sm text-gray-700"><input type="checkbox" name="is_quick" value="1" class="rounded border-gray-300" @checked(old('is_quick', $category->exists ? $category->is_quick : true))> Show in quick categories</label>

                <x-primary-button>Save</x-primary-button>
            </form>
        </x-card>

        @if ($isEdit)
            <x-form-errors />
            <x-action-button :action="route('categories.destroy', $category)" method="DELETE" danger confirm="Delete this category?">Delete category</x-action-button>
        @endif
    </div>
</x-app-layout>
