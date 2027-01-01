<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('layouts.head')
        <title>{{ __('Enter your PIN') }} - {{ config('app.name') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <style>@keyframes shake{0%,100%{transform:translateX(0)}20%,60%{transform:translateX(-10px)}40%,80%{transform:translateX(10px)}}.shake{animation:shake .4s}</style>
    </head>
    <body class="bg-gray-900 font-sans text-white antialiased">
        <main x-data="pinPad(@js($errors->has('pin')))" @keydown.window="key($event.key)"
            class="mx-auto flex min-h-screen w-full max-w-sm flex-col items-center justify-center px-6 py-8">
            <h1 class="text-xl font-semibold">{{ __('Enter your PIN') }}</h1>
            <p class="mt-1 h-5 text-sm text-red-400">{{ $errors->first('pin') }}</p>

            <div class="my-8 flex gap-4" :class="shaking && 'shake'" aria-live="polite">
                @foreach (range(0, 3) as $i)
                    <span class="h-4 w-4 rounded-full border-2 border-white transition" :class="digits.length > {{ $i }} ? 'bg-white' : ''"></span>
                @endforeach
            </div>

            <form x-ref="form" method="POST" action="{{ route('pin.unlock') }}">
                @csrf
                <input type="hidden" name="pin" :value="digits">
            </form>

            <div class="grid w-full grid-cols-3 gap-4">
                @foreach ([1, 2, 3, 4, 5, 6, 7, 8, 9] as $n)
                    <button type="button" @click="add('{{ $n }}')" class="mx-auto h-20 w-20 rounded-full bg-white/10 text-3xl font-medium active:bg-white/25">{{ $n }}</button>
                @endforeach
                <span></span>
                <button type="button" @click="add('0')" class="mx-auto h-20 w-20 rounded-full bg-white/10 text-3xl font-medium active:bg-white/25">0</button>
                <button type="button" @click="back()" aria-label="{{ __('Backspace') }}" class="mx-auto flex h-20 w-20 items-center justify-center rounded-full active:bg-white/25">
                    @svg('lucide-delete', 'h-8 w-8')
                </button>
            </div>

            <form method="POST" action="{{ route('pin.forgot') }}" class="mt-8">
                @csrf
                <button class="text-sm text-gray-400 underline hover:text-white">{{ __('Forgot PIN?') }}</button>
            </form>
        </main>
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('pinPad', (failed) => ({
                    digits: '', shaking: failed,
                    init() { if (failed) setTimeout(() => this.shaking = false, 500); },
                    add(d) { if (this.digits.length < 4) { this.digits += d; if (this.digits.length === 4) this.$nextTick(() => this.$refs.form.submit()); } },
                    back() { this.digits = this.digits.slice(0, -1); },
                    key(k) { if (/^\d$/.test(k)) this.add(k); else if (k === 'Backspace') this.back(); },
                }));
            });
        </script>
    </body>
</html>
