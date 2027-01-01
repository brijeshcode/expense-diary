<nav x-data="{ open: false }" class="bg-white border-b border-gray-100">
    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}">
                        <span class="font-semibold text-gray-800">{{ config("app.name") }}</span>
                    </a>
                </div>

                <!-- Navigation Links -->
                <div class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard', 'transactions.index', 'dashboard.areas', 'budgets.*')">
                        {{ __("My Money") }}
                    </x-nav-link>
                    <x-nav-link :href="route('family.dashboard')" :active="request()->routeIs('household.*', 'transactions.family', 'family.dashboard') || (request()->routeIs('summary') && request('scope') === 'family')">
                        {{ __("Family") }}
                    </x-nav-link>
                    <x-nav-link :href="route('summary')" :active="request()->routeIs('summary') && request('scope') !== 'family'">{{ __('Summary') }}</x-nav-link>
                    <x-nav-link :href="route('categories.index')" :active="request()->routeIs('categories.*')">{{ __('Categories') }}</x-nav-link>
                </div>
            </div>

            <div class="flex items-center">
            <button type="button" onclick="setTheme(document.documentElement.classList.contains('dark') ? 'light' : 'dark', this)" aria-label="{{ __('Toggle theme') }}" class="inline-flex h-11 w-11 items-center justify-center rounded-lg text-gray-500 hover:text-gray-700 hover:bg-gray-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 transition duration-150 ease-in-out">
                    @svg('lucide-moon', 'h-5 w-5 dark:hidden')
                    @svg('lucide-sun', 'hidden h-5 w-5 dark:block')
                </button>
            <!-- Settings Dropdown -->
            <div class="hidden sm:flex sm:items-center sm:ms-2">
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 bg-white hover:text-gray-700 focus:outline-none transition ease-in-out duration-150">
                            <div>{{ Auth::user()->name }}</div>

                            <div class="ms-1">
                                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-nav-label>{{ __('Money') }}</x-nav-label>
                        @if (Auth::user()->accounts_enabled)<x-dropdown-link :href="route('accounts.index')">{{ __('Accounts') }}</x-dropdown-link>@endif
                        @if (Auth::user()->bills_enabled)<x-dropdown-link :href="route('bills.index')">{{ __('Bills') }}</x-dropdown-link>@endif
                        @if (Auth::user()->goals_enabled)<x-dropdown-link :href="route('goals.index')">{{ __('Goals') }}</x-dropdown-link>@endif
                        <x-dropdown-link :href="route('budgets.index')">{{ __('Budgets') }}</x-dropdown-link>
                        <div class="my-1 border-t border-gray-100"></div>
                        <x-nav-label>{{ __('App') }}</x-nav-label>
                        <x-dropdown-link :href="route('import.create')">{{ __('Import') }}</x-dropdown-link>
                        <x-dropdown-link :href="route('settings.show')">{{ __('Settings') }}</x-dropdown-link>
                        <x-dropdown-link :href="route('profile.edit')">{{ __('Profile') }}</x-dropdown-link>
                        <div class="my-1 border-t border-gray-100"></div>

                        <!-- Authentication -->
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault();
                                                this.closest('form').submit();">
                                {{ __('Log Out') }}
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Hamburger -->
            <div class="flex items-center sm:hidden">
                <button @click="open = ! open" :aria-expanded="open" aria-label="{{ __('Menu') }}" class="inline-flex h-11 w-11 items-center justify-center rounded-lg text-gray-500 hover:text-gray-700 hover:bg-gray-100 focus:outline-none focus:bg-gray-100 focus:text-gray-500 transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden">
        <div class="space-y-1 py-2">
            <x-responsive-nav-link class="!text-lg !font-semibold gap-3" :href="route('dashboard')" :active="request()->routeIs('dashboard', 'transactions.index', 'dashboard.areas', 'budgets.*')">@svg('lucide-wallet', 'h-5 w-5') {{ __('My Money') }}</x-responsive-nav-link>
            <x-responsive-nav-link class="!text-lg !font-semibold gap-3" :href="route('family.dashboard')" :active="request()->routeIs('household.*', 'transactions.family', 'family.dashboard') || (request()->routeIs('summary') && request('scope') === 'family')">@svg('lucide-users', 'h-5 w-5') {{ __('Family') }}</x-responsive-nav-link>
            <x-responsive-nav-link class="!text-lg !font-semibold gap-3" :href="route('summary')" :active="request()->routeIs('summary') && request('scope') !== 'family'">@svg('lucide-chart-pie', 'h-5 w-5') {{ __('Summary') }}</x-responsive-nav-link>
            <x-responsive-nav-link class="!text-lg !font-semibold gap-3" :href="route('categories.index')" :active="request()->routeIs('categories.*')">@svg('lucide-tags', 'h-5 w-5') {{ __('Categories') }}</x-responsive-nav-link>
        </div>

        <div class="border-t-2 border-gray-200 bg-gray-50 pb-2">
            <x-nav-label class="pt-3">{{ __('Money') }}</x-nav-label>
            @if (Auth::user()->accounts_enabled)<x-responsive-nav-link class="!text-sm gap-3" :href="route('accounts.index')" :active="request()->routeIs('accounts.*')">@svg('lucide-landmark', 'h-4 w-4') {{ __('Accounts') }}</x-responsive-nav-link>@endif
            @if (Auth::user()->bills_enabled)<x-responsive-nav-link class="!text-sm gap-3" :href="route('bills.index')" :active="request()->routeIs('bills.*')">@svg('lucide-receipt', 'h-4 w-4') {{ __('Bills') }}</x-responsive-nav-link>@endif
            @if (Auth::user()->goals_enabled)<x-responsive-nav-link class="!text-sm gap-3" :href="route('goals.index')" :active="request()->routeIs('goals.*')">@svg('lucide-target', 'h-4 w-4') {{ __('Goals') }}</x-responsive-nav-link>@endif
            <x-responsive-nav-link class="!text-sm gap-3" :href="route('budgets.index')" :active="request()->routeIs('budgets.*')">@svg('lucide-piggy-bank', 'h-4 w-4') {{ __('Budgets') }}</x-responsive-nav-link>
            <x-nav-label class="mt-2 border-t border-gray-200 pt-3">{{ __('App') }}</x-nav-label>
            <x-responsive-nav-link class="!text-sm gap-3" :href="route('import.create')" :active="request()->routeIs('import.*')">@svg('lucide-upload', 'h-4 w-4') {{ __('Import') }}</x-responsive-nav-link>
            <x-responsive-nav-link class="!text-sm gap-3" :href="route('settings.show')" :active="request()->routeIs('settings.*')">@svg('lucide-settings', 'h-4 w-4') {{ __('Settings') }}</x-responsive-nav-link>
            <x-responsive-nav-link class="!text-sm gap-3" :href="route('profile.edit')" :active="request()->routeIs('profile.*')">@svg('lucide-user', 'h-4 w-4') {{ __('Profile') }}</x-responsive-nav-link>
        </div>

        <div class="border-t-2 border-gray-200 pb-2 pt-3">
            <div class="px-4">
                <div class="font-medium text-base text-gray-800">{{ Auth::user()->name }}</div>
                <div class="font-medium text-sm text-gray-500">{{ Auth::user()->email }}</div>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="mt-2">
                @csrf
                <x-responsive-nav-link class="!text-sm gap-3" :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">@svg('lucide-log-out', 'h-4 w-4') {{ __('Log Out') }}</x-responsive-nav-link>
            </form>
        </div>
    </div>
</nav>
