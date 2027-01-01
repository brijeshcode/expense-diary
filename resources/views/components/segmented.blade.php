{{-- Alpine toggle. $model is a variable in the parent x-data; the hidden input submits it as $name. --}}
@props(['name', 'options', 'model', 'disabled' => []])
<div class="flex rounded-lg bg-gray-100 p-1">
    @foreach ($options as $value => $label)
        <button type="button" @disabled(in_array($value, $disabled, true)) @click="{{ $model }} = '{{ $value }}'"
            :class="{{ $model }} === '{{ $value }}' ? 'bg-white text-gray-900 shadow' : 'text-gray-500'"
            class="flex-1 rounded-md py-2 text-sm font-medium transition disabled:cursor-not-allowed disabled:opacity-40">{{ $label }}</button>
    @endforeach
    <input type="hidden" name="{{ $name }}" :value="{{ $model }}">
</div>
