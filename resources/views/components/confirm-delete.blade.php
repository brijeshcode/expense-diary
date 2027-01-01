{{-- Trigger button + confirmation modal wrapping a form. Slot = trigger label; `fields` slot = extra inputs (e.g. password). --}}
@props(['action', 'method' => 'DELETE', 'thing', 'extra' => null, 'message' => null, 'confirmLabel' => 'Delete permanently', 'title' => null, 'open' => false, 'trigger' => 'danger'])
@php $permanent = $message === null; $id = 'cd-'.\Illuminate\Support\Str::random(6); @endphp
<div x-data="{ open: @js((bool) $open), busy: false, opener: null,
        show(e) { this.opener = e.currentTarget; this.open = true; this.busy = false; },
        close() { if (this.busy) return; this.open = false; this.$nextTick(() => this.opener?.focus()); },
        trap(e) { const f = [...this.$refs.panel.querySelectorAll('a,button,input:not([type=hidden]),select,textarea,[tabindex]:not([tabindex=\'-1\'])')].filter(x => !x.disabled);
            if (!f.length) return; const first = f[0], last = f[f.length - 1];
            if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
            else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); } } }"
     x-init="$watch('open', v => { document.body.classList.toggle('overflow-y-hidden', v); if (v) setTimeout(() => $refs.cancel.focus(), 50); }); if (open) { document.body.classList.add('overflow-y-hidden'); setTimeout(() => $refs.cancel.focus(), 50); }"
     @pageshow.window="busy = false" class="inline-block">
    @if ($trigger === 'danger')
        <x-danger-button type="button" @click="show($event)" aria-haspopup="dialog">{{ $slot }}</x-danger-button>
    @else
        <x-secondary-button type="button" @click="show($event)" aria-haspopup="dialog">{{ $slot }}</x-secondary-button>
    @endif

    <template x-teleport="body">
        <div x-show="open" x-cloak @keydown.escape.window="open && close()" @keydown.tab="trap($event)" class="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-4">
            <div x-show="open" @click="close()" class="fixed inset-0 bg-gray-900/60"
                 x-transition:enter="dlg-enter" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                 x-transition:leave="dlg-leave" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"></div>
            <div x-ref="panel" x-show="open" role="dialog" aria-modal="true" aria-labelledby="{{ $id }}-t" aria-describedby="{{ $id }}-d"
                 class="relative max-h-full w-full overflow-y-auto rounded-t-2xl bg-white p-5 shadow-xl sm:max-w-md sm:rounded-2xl sm:p-6"
                 x-transition:enter="dlg-enter" x-transition:enter-start="opacity-0 translate-y-6 sm:translate-y-0 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave="dlg-leave" x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100" x-transition:leave-end="opacity-0 translate-y-6 sm:translate-y-0 sm:scale-95">
                <form method="POST" action="{{ $action }}" @submit="busy = true">
                    @csrf
                    @if ($method !== 'POST') @method($method) @endif
                    <div class="flex gap-4">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-red-100 text-red-600" aria-hidden="true">
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4m0 4h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
                        </span>
                        <div class="min-w-0 flex-1">
                            <h2 id="{{ $id }}-t" class="text-lg font-semibold text-gray-900">{{ $title ?? 'Delete '.$thing.'?' }}</h2>
                            <div id="{{ $id }}-d" class="mt-1 space-y-1 text-sm text-gray-600">
                                <p>{{ $permanent ? 'This is permanent. '.$thing.' will be deleted and can\'t be recovered.' : $message }}</p>
                                @if ($extra) <p>{{ $extra }}</p> @endif
                            </div>
                        </div>
                    </div>
                    @isset($fields) <div class="mt-4">{{ $fields }}</div> @endisset
                    <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <x-secondary-button x-ref="cancel" class="w-full sm:w-auto" @click="close()">Cancel</x-secondary-button>
                        <x-danger-button class="w-full sm:w-auto" x-bind:disabled="busy">
                            <svg x-show="busy" x-cloak class="spinner h-4 w-4" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".3" stroke-width="3"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                            <span>{{ $confirmLabel }}</span>
                        </x-danger-button>
                    </div>
                </form>
            </div>
        </div>
    </template>
</div>
