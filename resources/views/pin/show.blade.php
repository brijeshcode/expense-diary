<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('layouts.head')
        <title>{{ __('Enter your PIN') }} - {{ config('app.name') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <style>
            .pin { --p-key: #eef0f2; --p-key-down: #d9dde2; --p-ring: #6b7280; --p-text: #111827; --p-sub: #4b5563; color: var(--p-text); touch-action: manipulation; -webkit-user-select: none; user-select: none; -webkit-tap-highlight-color: transparent; }
            .dark .pin { --p-key: var(--card); --p-key-down: var(--hover); --p-ring: var(--faint); --p-text: var(--text); --p-sub: var(--muted); }
            .pin-key { height: 4rem; width: 4rem; margin-inline: auto; border-radius: 9999px; background: transparent; border: 1px solid var(--p-key-down); font-size: 1.5rem; font-weight: 400; font-variant-numeric: tabular-nums; touch-action: manipulation; transition: transform 90ms, background-color 90ms; }
            .pin-key:active:not(:disabled) { transform: scale(.94); background: #0f7a55; border-color: #0f7a55; color: #fff; }
            .pin-key:disabled { opacity: .5; }
            .pin-key:focus-visible, .pin-link:focus-visible { outline: 2px solid #34d399; outline-offset: 3px; }
            .pin-dot { display: flex; height: 1.125rem; width: 1.125rem; align-items: center; justify-content: center; border-radius: 9999px; border: 2px solid var(--p-ring); transition: background-color 120ms, border-color 120ms; }
            .pin-dot.on { background: #0f7a55; border-color: #0f7a55; animation: dot-pop 120ms var(--ease-pop); }
            .dark .pin-dot.on { background: #10a06f; border-color: #10a06f; }
            .pin-dot.cur { border-color: var(--p-text); box-shadow: 0 0 0 3px rgb(52 211 153 / .3); }
            .pin-dot.bad { background: #dc2626; border-color: #dc2626; }
            .pin-dot svg { height: .7rem; width: .7rem; color: #fff; }
            @keyframes dot-pop { 50% { transform: scale(1.35); } }
            @media (prefers-reduced-motion: reduce) { .pin-dot.on, .pin-key { animation: none; transition: none; } .pin-key:active { transform: none !important; } }
        </style>
    </head>
    <body class="bg-gray-100 font-sans antialiased">
        <main x-data="pinPad(@js($errors->has('pin')))" @keydown.window="key($event)"
            class="pin mx-auto flex min-h-screen w-full max-w-sm flex-col items-center justify-center px-6 py-8">
            <x-wordmark />
            <h1 class="mt-8 text-2xl font-semibold">{{ __('Enter your PIN') }}</h1>
            <p class="mt-1 text-sm" style="color: var(--p-sub)">{{ __('Welcome back, :name', ['name' => Str::before(auth()->user()->name, ' ')]) }}</p>
            <p class="mt-3 h-5 text-sm font-medium text-red-500" role="alert">{{ $errors->first('pin') }}</p>

            <div class="my-6 flex gap-4" :class="shaking && 'shake'" role="group" aria-live="polite">
                @foreach (range(0, 3) as $i)
                    <span class="pin-dot" :class="{ on: digits.length > {{ $i }} && !bad, bad: digits.length > {{ $i }} && bad, cur: digits.length === {{ $i }} && !busy }">
                        <template x-if="busy"><svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M4 10.5l4 4 8-9"/></svg></template>
                    </span>
                @endforeach
                <span class="sr-only" x-text="digits.length + ' {{ __('of 4 digits entered') }}'"></span>
            </div>

            <form x-ref="form" onsubmit="try { sessionStorage.setItem('pin_unlocked', '1'); sessionStorage.setItem('pin_seen', Date.now()) } catch (e) {}" method="POST" action="{{ route('pin.unlock') }}">
                @csrf
                <input type="hidden" name="pin" :value="digits">
            </form>

            <div class="grid w-full max-w-[16rem] grid-cols-3 gap-x-6 gap-y-4">
                @foreach ([1, 2, 3, 4, 5, 6, 7, 8, 9] as $n)
                    <button type="button" @click="add('{{ $n }}')" :disabled="busy" aria-label="{{ $n }}" class="pin-key">{{ $n }}</button>
                @endforeach
                <span></span>
                <button type="button" @click="add('0')" :disabled="busy" aria-label="0" class="pin-key">0</button>
                <button type="button" @click="back()" @pointerdown="hold()" @pointerup="release()" @pointerleave="release()" @pointercancel="release()" @contextmenu.prevent :disabled="busy" aria-label="{{ __('Backspace') }}" class="pin-key flex items-center justify-center" style="border-color: transparent">
                    @svg('lucide-delete', 'h-6 w-6')
                </button>
            </div>

            <form method="POST" action="{{ route('pin.forgot') }}" class="mt-8">
                @csrf
                <button class="pin-link rounded-lg px-4 py-2 text-sm font-medium text-brand-700 hover:underline">{{ __('Forgot PIN?') }}</button>
            </form>
            <form method="POST" action="{{ route('logout') }}" class="mt-1">
                @csrf
                <button class="pin-link rounded px-3 py-2 text-sm underline" style="color: var(--p-sub)">{{ __('Log out') }}</button>
            </form>
        </main>
        <script>
            document.addEventListener('alpine:init', () => {
                const buzz = (p) => { try { navigator.vibrate && navigator.vibrate(p); } catch (e) {} };
                Alpine.data('pinPad', (failed) => ({
                    digits: '', shaking: failed, bad: failed, busy: false, timer: null, held: false,
                    init() { if (failed) { buzz([40, 40, 40]); setTimeout(() => this.shaking = false, 400); } },
                    add(d) {
                        if (this.busy || this.digits.length >= 4) return;
                        buzz(10); this.bad = false; this.digits += d;
                        if (this.digits.length === 4) { this.busy = true; setTimeout(() => this.$refs.form.requestSubmit(), 160); }
                    },
                    back() { if (this.held) { this.held = false; return; } if (!this.busy) { buzz(10); this.bad = false; this.digits = this.digits.slice(0, -1); } },
                    hold() { this.held = false; this.timer = setTimeout(() => { this.held = true; this.digits = ''; this.bad = false; buzz(20); }, 600); },
                    release() { clearTimeout(this.timer); },
                    key(e) {
                        if (e.ctrlKey || e.metaKey || e.altKey) return;
                        if (/^\d$/.test(e.key)) this.add(e.key);
                        else if (e.key === 'Backspace') { this.held = false; this.back(); }
                        else if (e.key === 'Enter' && !e.target.closest('button') && this.digits.length === 4 && !this.busy) { this.busy = true; this.$refs.form.requestSubmit(); }
                    },
                }));
            });
        </script>
    </body>
</html>
