@if ($errors->any())
    <div class="rounded-md bg-red-50 p-3 text-sm text-red-700">
        @foreach ($errors->all() as $message)
            <p>{{ $message }}</p>
        @endforeach
    </div>
@endif
