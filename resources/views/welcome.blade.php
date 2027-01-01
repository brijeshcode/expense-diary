<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-type="software" data-radius="soft" data-buttons="solid" data-motion="on">
    <head>
        @include('layouts.head')

        <title>{{ config('app.name') }}: family and personal money, kept apart</title>
        <meta name="description" content="A free expense tracker and budget app for families in India. Keep your own spending apart from the household budget. Bills, EMIs, goals, reports and a PIN lock.">
        <meta name="page-type" content="software">
        <meta name="site-kind" content="software">
        <meta property="og:title" content="{{ config('app.name') }}: family and personal money, kept apart">
        <meta property="og:description" content="A free expense tracker and budget app for families in India, with a separate personal list and a shared family budget.">
        <meta property="og:type" content="website">
        <meta property="og:url" content="{{ url('/') }}">
        <meta name="twitter:card" content="summary">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-white font-sans text-gray-900 antialiased">
        <a href="#main" class="sr-only rounded-lg bg-white px-4 py-2 font-medium text-brand-700 focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:ring-2 focus:ring-brand-500">Skip to content</a>

        <main id="main" class="animate-none">
            {{-- 1. Hero --}}
            <section class="flex min-h-svh flex-col bg-white" data-enter>
                <header class="enter mx-auto flex w-full max-w-6xl items-center justify-between px-6 py-5" style="--i: 0">
                    <a href="/" class="rounded-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2"><x-wordmark /></a>
                    <div class="flex items-center gap-1">
                        <button type="button" onclick="setTheme(document.documentElement.classList.contains('dark') ? 'light' : 'dark', this)" aria-label="Toggle theme" class="btn inline-flex h-11 w-11 items-center justify-center rounded-lg text-gray-500 hover:bg-gray-100 hover:text-gray-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                            @svg('lucide-moon', 'h-5 w-5 dark:hidden')
                            @svg('lucide-sun', 'hidden h-5 w-5 dark:block')
                        </button>
                        <a href="{{ route('login') }}" class="inline-flex min-h-[44px] items-center rounded-lg px-3 text-sm font-semibold text-gray-700 transition hover:text-brand-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">Log in</a>
                    </div>
                </header>

                <div class="mx-auto grid w-full max-w-6xl flex-1 items-start gap-10 px-6 pb-12 lg:grid-cols-2 lg:pt-12 lg:gap-16">
                    <div class="min-w-0">
                        <h1 class="enter text-4xl font-semibold leading-[1.05] tracking-tight sm:text-6xl" style="--i: 1">Family and personal money, kept apart.</h1>
                        <p class="enter mt-5 max-w-lg text-lg text-gray-600" style="--i: 2">A free expense tracker and budget app for families in India. Your spending stays in your own list. The household budget lives in a shared one.</p>
                        <div class="enter mt-8 flex flex-col gap-3 sm:flex-row" style="--i: 3">
                            <x-button-link href="{{ route('register') }}">Create your account</x-button-link>
                            <x-button-link href="{{ route('login') }}" variant="secondary">Log in</x-button-link>
                        </div>
                        <p class="enter mt-6 text-sm font-medium text-gray-600" style="--i: 4"><span class="font-semibold text-brand-700">91 categories</span> ready to use, in rupees, from the first login.</p>
                    </div>
                    <div class="enter mx-auto w-full min-w-0 max-w-md" style="--i: 3"><x-demo-ring /></div>
                </div>
            </section>

            {{-- 2. Product --}}
            <section class="flex min-h-svh items-center bg-gray-100 py-12" aria-labelledby="h-product">
                <div class="mx-auto w-full max-w-6xl px-6">
                    <h2 id="h-product" class="text-3xl font-semibold tracking-tight sm:text-4xl">Your month on one screen.</h2>
                    <p class="mt-3 max-w-2xl text-gray-600">The ring shows what is left of the budget. Spend areas, the last six months and the latest transactions sit beside it.</p>
                    <div class="mt-8 overflow-hidden rounded-2xl bg-gray-100 shadow-xl ring-1 ring-gray-200">
                        <div class="flex items-center gap-1.5 border-b border-gray-200 bg-white px-4 py-3" aria-hidden="true">
                            <span class="h-2.5 w-2.5 rounded-full bg-gray-300"></span><span class="h-2.5 w-2.5 rounded-full bg-gray-300"></span><span class="h-2.5 w-2.5 rounded-full bg-gray-300"></span>
                            <span class="ms-3 text-xs font-medium text-gray-500">My Money</span>
                        </div>
                        <div class="p-3 sm:p-5"><x-demo-dashboard /></div>
                    </div>
                </div>
            </section>

            {{-- 3. Personal and family --}}
            <section class="flex min-h-svh items-center bg-white py-12" aria-labelledby="h-split">
                <div class="mx-auto w-full max-w-6xl px-6">
                    <h2 id="h-split" class="text-3xl font-semibold tracking-tight sm:text-4xl">Two lists, one login.</h2>
                    <p class="mt-3 max-w-2xl text-gray-600">Mark every transaction Personal or Family. Personal ones are only yours. Family ones show who added them, so nobody asks.</p>
                    <div class="mt-8 grid gap-4 md:grid-cols-2 lg:gap-6">
                        <x-card title="My Money" class="lift min-w-0 !shadow-none ring-1 ring-gray-200 sm:!rounded-2xl">
                            <div class="-mx-4 divide-y sm:-mx-6">
                                <x-demo-row icon="dumbbell" color="#2dcca7" title="Gym fee" sub="Gym" :amount="150000" />
                                <x-demo-row icon="coffee" color="#c0604a" title="Coffee with Neha" sub="Coffee" :amount="24000" />
                                <x-demo-row icon="library-big" color="#d4a017" title="Two paperbacks" sub="Books" :amount="49900" />
                                <x-demo-row icon="bus" color="#4a90e2" title="Metro card top-up" sub="Bus Fare" :amount="50000" />
                            </div>
                        </x-card>
                        <x-card title="Family budget" class="lift min-w-0 !shadow-none ring-1 ring-gray-200 sm:!rounded-2xl">
                            <div class="-mx-4 divide-y sm:-mx-6">
                                <x-demo-row icon="house" color="#3c9ad8" title="Rent" sub="Rent · added by Rohan" :amount="2200000" />
                                <x-demo-row icon="shopping-cart" color="#7cb342" title="Monthly grocery" sub="Grocery · added by Asha" :amount="342000" />
                                <x-demo-row icon="graduation-cap" color="#e0a100" title="School fees" sub="Education · added by Asha" :amount="1850000" />
                                <x-demo-row icon="zap" color="#e0662a" title="Electricity bill" sub="Bills/Utilities · added by Rohan" :amount="218000" />
                            </div>
                        </x-card>
                    </div>
                </div>
            </section>

            {{-- 4. Reports --}}
            <section class="flex min-h-svh items-center bg-gray-100 py-12" aria-labelledby="h-reports">
                <div class="mx-auto w-full max-w-6xl px-6">
                    <h2 id="h-reports" class="text-3xl font-semibold tracking-tight sm:text-4xl">Reports for any stretch of time.</h2>
                    <p class="mt-3 max-w-2xl text-gray-600">Weekly, monthly, yearly, financial year or all time. Bars show the trend. Spend areas show where the money went.</p>
                    <div class="mt-8 grid gap-4 lg:grid-cols-2 lg:gap-6">
                        <x-card title="Spend trend" class="lift min-w-0 !shadow-none ring-1 ring-gray-200 sm:!rounded-2xl">
                            <x-month-bars :series="[
                                ['label' => 'Jul', 'total' => 2890000, 'href' => null], ['label' => 'Aug', 'total' => 3180000, 'href' => null],
                                ['label' => 'Sep', 'total' => 3410000, 'href' => null], ['label' => 'Oct', 'total' => 2960000, 'href' => null],
                                ['label' => 'Nov', 'total' => 3650000, 'href' => null], ['label' => 'Dec', 'total' => 3380000, 'href' => null],
                                ['label' => 'Jan', 'total' => 3124000, 'href' => null],
                            ]" />
                        </x-card>
                        <x-card title="Top Spend Areas" class="lift min-w-0 !shadow-none ring-1 ring-gray-200 sm:!rounded-2xl">
                            <div class="flex items-center gap-5">
                                <x-donut :slices="[
                                    ['bp' => 3521, 'color' => '#3c9ad8'], ['bp' => 2055, 'color' => '#7cb342'], ['bp' => 1018, 'color' => '#ffb300'],
                                    ['bp' => 915, 'color' => '#ff9800'], ['bp' => 1722, 'color' => '#9ca3af'],
                                ]">
                                    <x-money :amount="3124000" class="text-sm" />
                                    <span class="text-xs text-gray-500">spent</span>
                                </x-donut>
                                <ul class="min-w-0 flex-1 space-y-2 text-sm">
                                    @foreach ([['Rent', '#3c9ad8', '35%'], ['Grocery', '#7cb342', '21%'], ['Bills/Utilities', '#ffb300', '10%'], ['Food & Drinks', '#ff9800', '9%']] as [$n, $c, $p])
                                        <li class="flex items-center gap-2"><span class="h-3 w-3 shrink-0 rounded-full" style="background-color: {{ $c }}"></span><span class="min-w-0 flex-1 truncate text-gray-700">{{ $n }}</span><span class="tabular-nums text-gray-500">{{ $p }}</span></li>
                                    @endforeach
                                </ul>
                            </div>
                        </x-card>
                    </div>
                </div>
            </section>

            {{-- 5. Security and install --}}
            <section class="flex min-h-svh items-center bg-white py-12" aria-labelledby="h-secure">
                <div class="mx-auto w-full max-w-6xl px-6">
                    <h2 id="h-secure" class="text-3xl font-semibold tracking-tight sm:text-4xl">Locked, installable, easy on the eyes.</h2>
                    <div class="mt-8 grid gap-4 md:grid-cols-3 lg:gap-6">
                        <x-card class="lift min-w-0 !shadow-none ring-1 ring-gray-200 sm:!rounded-2xl">
                            <h3 class="text-lg font-medium text-gray-900">PIN lock</h3>
                            <p class="mt-1 text-sm text-gray-600">Set a 4-digit PIN. The app locks when you leave it for a while.</p>
                            <div class="mt-4 rounded-xl bg-gray-900 p-5 text-white" aria-hidden="true">
                                <div class="mb-4 flex justify-center gap-3">
                                    <span class="h-3 w-3 rounded-full border-2 border-white bg-white"></span><span class="h-3 w-3 rounded-full border-2 border-white bg-white"></span>
                                    <span class="h-3 w-3 rounded-full border-2 border-white"></span><span class="h-3 w-3 rounded-full border-2 border-white"></span>
                                </div>
                                <div class="mx-auto grid max-w-[11rem] grid-cols-3 gap-2">
                                    @foreach ([1, 2, 3, 4, 5, 6, 7, 8, 9] as $n)
                                        <span class="flex h-11 items-center justify-center rounded-full bg-white/10 text-lg font-medium">{{ $n }}</span>
                                    @endforeach
                                    <span></span><span class="flex h-11 items-center justify-center rounded-full bg-white/10 text-lg font-medium">0</span><span class="flex h-11 items-center justify-center text-white/70">@svg('lucide-delete', 'h-5 w-5')</span>
                                </div>
                            </div>
                        </x-card>
                        <x-card class="lift min-w-0 !shadow-none ring-1 ring-gray-200 sm:!rounded-2xl">
                            <h3 class="text-lg font-medium text-gray-900">Install it</h3>
                            <p class="mt-1 text-sm text-gray-600">Add it to your home screen. It opens full screen, like any app.</p>
                            <div class="mt-4 rounded-xl bg-gray-100 p-5" aria-hidden="true">
                                <div class="mx-auto grid max-w-[12rem] grid-cols-4 gap-x-3 gap-y-4">
                                    @foreach (range(1, 7) as $i)<span class="aspect-square rounded-xl bg-gray-300"></span>@endforeach
                                    <span class="flex flex-col items-center gap-1"><x-application-logo class="aspect-square w-full" /></span>
                                    @foreach (range(1, 4) as $i)<span class="aspect-square rounded-xl bg-gray-300"></span>@endforeach
                                </div>
                                <p class="mt-4 text-center text-xs font-medium text-gray-600">Add to Home screen</p>
                            </div>
                        </x-card>
                        <x-card class="lift min-w-0 !shadow-none ring-1 ring-gray-200 sm:!rounded-2xl">
                            <h3 class="text-lg font-medium text-gray-900">Dark mode</h3>
                            <p class="mt-1 text-sm text-gray-600">Follows your phone, or switch it yourself in one tap.</p>
                            <div class="mt-4 space-y-3" aria-hidden="true">
                                <div class="rounded-xl bg-gray-100 p-2"><div class="rounded-lg bg-white"><x-demo-row icon="shopping-cart" color="#7cb342" title="Weekly vegetables" sub="Grocery" :amount="124000" /></div></div>
                                <div class="dark rounded-xl p-2" style="background: var(--bg)"><div class="rounded-lg bg-white"><x-demo-row icon="shopping-cart" color="#7cb342" title="Weekly vegetables" sub="Grocery" :amount="124000" /></div></div>
                            </div>
                        </x-card>
                    </div>
                </div>
            </section>

            {{-- 6. Close and footer --}}
            <section class="flex min-h-svh flex-col bg-brand-900 text-white">
                <div class="mx-auto flex w-full max-w-6xl flex-1 flex-col justify-center px-6 py-16">
                    <h2 class="max-w-3xl text-4xl font-semibold leading-[1.05] tracking-tight sm:text-6xl">Start with your own budget.</h2>
                    <p class="mt-5 max-w-xl text-lg text-white/80">Free to use. Add your family when you are ready, and bring your history with a Moneyview CSV.</p>
                    <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                        <a href="{{ route('register') }}" class="btn inline-flex min-h-[44px] items-center justify-center rounded-lg bg-[#ffffff] px-5 py-2 text-sm font-semibold text-brand-900 shadow-sm hover:bg-brand-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-brand-900">Create your account</a>
                        <a href="{{ route('login') }}" class="btn inline-flex min-h-[44px] items-center justify-center rounded-lg border border-white/40 px-5 py-2 text-sm font-semibold text-white hover:bg-white/10 focus:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-brand-900">Log in</a>
                    </div>
                </div>
                <footer class="border-t border-white/15">
                    <div class="mx-auto flex w-full max-w-6xl flex-col gap-3 px-6 py-6 text-sm text-white/80 sm:flex-row sm:items-center sm:justify-between">
                        <span class="inline-flex items-center gap-2.5 font-semibold text-white"><x-application-logo class="h-7 w-7" aria-hidden="true" />{{ config('app.name') }}</span>
                        <nav class="-ms-3 flex gap-2" aria-label="Footer">
                            <a href="{{ route('login') }}" class="inline-flex min-h-[44px] items-center rounded-lg px-3 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-white">Log in</a>
                            <a href="{{ route('register') }}" class="inline-flex min-h-[44px] items-center rounded-lg px-3 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-white">Create your account</a>
                        </nav>
                    </div>
                </footer>
            </section>
        </main>
    </body>
</html>
