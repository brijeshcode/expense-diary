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
                        <x-dropdown-link :href="route('bills.index')">{{ __('Bills') }}</x-dropdown-link>
                        <x-dropdown-link :href="route('goals.index')">{{ __('Goals') }}</x-dropdown-link>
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
        <div class="pt-2 pb-3 space-y-1">
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard', 'transactions.index', 'dashboard.areas', 'budgets.*')">
                {{ __('My Money') }}
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('family.dashboard')" :active="request()->routeIs('household.*', 'transactions.family', 'family.dashboard') || (request()->routeIs('summary') && request('scope') === 'family')">
                {{ __('Family') }}
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('summary')" :active="request()->routeIs('summary') && request('scope') !== 'family'">{{ __('Summary') }}</x-responsive-nav-link>
            <x-responsive-nav-link :href="route('categories.index')" :active="request()->routeIs('categories.*')">{{ __('Categories') }}</x-responsive-nav-link>
        </div>

        <!-- Responsive Settings Options -->
        <div class="pt-4 pb-1 border-t border-gray-200">
            <div class="px-4">
                <div class="font-medium text-base text-gray-800">{{ Auth::user()->name }}</div>
                <div class="font-medium text-sm text-gray-500">{{ Auth::user()->email }}</div>
            </div>

            <div class="mt-3 space-y-1">
                <x-nav-label>{{ __('Money') }}</x-nav-label>
                @if (Auth::user()->accounts_enabled)<x-responsive-nav-link :href="route('accounts.index')" :active="request()->routeIs('accounts.*')">{{ __('Accounts') }}</x-responsive-nav-link>@endif
                <x-responsive-nav-link :href="route('bills.index')" :active="request()->routeIs('bills.*')">{{ __('Bills') }}</x-responsive-nav-link>
                <x-responsive-nav-link :href="route('goals.index')" :active="request()->routeIs('goals.*')">{{ __('Goals') }}</x-responsive-nav-link>
                <x-responsive-nav-link :href="route('budgets.index')" :active="request()->routeIs('budgets.*')">{{ __('Budgets') }}</x-responsive-nav-link>
                <x-nav-label>{{ __('App') }}</x-nav-label>
                <x-responsive-nav-link :href="route('import.create')" :active="request()->routeIs('import.*')">{{ __('Import') }}</x-responsive-nav-link>
                <x-responsive-nav-link :href="route('settings.show')" :active="request()->routeIs('settings.*')">{{ __('Settings') }}</x-responsive-nav-link>
                <x-responsive-nav-link :href="route('profile.edit')" :active="request()->routeIs('profile.*')">{{ __('Profile') }}</x-responsive-nav-link>

                <!-- Authentication -->
                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <x-responsive-nav-link :href="route('logout')"
                            onclick="event.preventDefault();
                                        this.closest('form').submit();">
                        {{ __('Log Out') }}
                    </x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>
