@props(['action', 'method' => 'POST', 'confirm' => null, 'danger' => false])
<form method="POST" action="{{ $action }}" @if ($confirm) onsubmit="return confirm(@js($confirm))" @endif>
    @csrf
    @if ($method !== 'POST') @method($method) @endif
    @if ($danger)
        <x-danger-button>{{ $slot }}</x-danger-button>
    @else
        <x-secondary-button type="submit">{{ $slot }}</x-secondary-button>
    @endif
</form>
