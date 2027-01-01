<div>
    <x-input-label for="pin" :value="$label" />
    <x-text-input id="pin" name="pin" type="password" inputmode="numeric" maxlength="4" pattern="[0-9]{4}" autocomplete="off" class="mt-1 block w-full" />
    <x-input-error :messages="$errors->get('pin')" class="mt-1" />
</div>
<div>
    <x-input-label for="pin_confirmation" :value="__('Confirm PIN')" />
    <x-text-input id="pin_confirmation" name="pin_confirmation" type="password" inputmode="numeric" maxlength="4" pattern="[0-9]{4}" autocomplete="off" class="mt-1 block w-full" />
</div>
<div>
    <x-input-label for="timeout" :value="__('Lock after')" />
    <select id="timeout" name="timeout" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
        @foreach ($timeouts as $min => $tl)
            <option value="{{ $min }}" @selected(old('timeout', auth()->user()->pin_timeout_minutes) == $min)>{{ __($tl) }}</option>
        @endforeach
    </select>
</div>
