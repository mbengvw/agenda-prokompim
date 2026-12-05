<nav x-data="{ open: false }" class="bg-primary-600 shadow-sm">
    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex w-full justify-between sm:w-auto sm:justify-start">
                <!-- Hamburger -->
                <div class="-ms-2 flex items-center sm:hidden">
                    <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-primary-100 hover:text-white hover:bg-primary-700 focus:outline-none focus:bg-primary-700 focus:text-white transition duration-150 ease-in-out">
                        <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                            <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                            <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}" class="flex flex-col justify-center items-start">
                        <span class="text-2xl font-extrabold tracking-widest bg-gradient-to-r from-teal-300 via-green-300 to-yellow-300 bg-clip-text text-transparent drop-shadow-sm">SIPANDA</span>
                        <span class="text-[0.55rem] text-primary-100 font-bold tracking-wider mt-1.5 uppercase leading-none">Sistem Informasi Agenda Pimpinan Daerah</span>
                    </a>
                </div>

                <!-- Navigation Links -->
                <div class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" class="text-primary-50 hover:text-white hover:border-secondary-400 focus:text-white focus:border-secondary-400 {{ request()->routeIs('dashboard') ? 'border-secondary-400 text-white font-bold' : 'border-transparent' }}">
                        {{ __('Dashboard') }}
                    </x-nav-link>
                    
                    <x-nav-link :href="route('activities.index')" :active="request()->routeIs('activities.*')" class="text-primary-50 hover:text-white hover:border-secondary-400 focus:text-white focus:border-secondary-400 {{ request()->routeIs('activities.*') ? 'border-secondary-400 text-white font-bold' : 'border-transparent' }}">
                        {{ __('Agenda') }}
                    </x-nav-link>

                    <!-- Master Data Dropdown -->
                    <div class="hidden sm:flex sm:items-center sm:ms-2">
                        @php
                            $isMasterDataActive = request()->routeIs('leaders.*', 'locations.*', 'organizations.*', 'protocol-officers.*', 'dress-codes.*', 'users.*', 'sessions.*', 'roles.*', 'permissions.*');
                            $masterDataClasses = $isMasterDataActive
                                ? 'inline-flex items-center px-1 pt-1 border-b-2 border-secondary-400 text-sm font-medium leading-5 text-white focus:outline-none transition duration-150 ease-in-out font-bold'
                                : 'inline-flex items-center px-1 pt-1 border-b-2 border-transparent text-sm font-medium leading-5 text-primary-50 hover:text-white hover:border-secondary-400 focus:outline-none focus:text-white focus:border-secondary-400 transition duration-150 ease-in-out';
                        @endphp
                        <x-dropdown align="left" width="48">
                            <x-slot name="trigger">
                                <button class="{{ $masterDataClasses }} h-16">
                                    <div>{{ __('Master Data') }}</div>
                                    <div class="ms-1">
                                        <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                        </svg>
                                    </div>
                                </button>
                            </x-slot>

                            <x-slot name="content">
                                <x-dropdown-link :href="route('leaders.index')" class="{{ request()->routeIs('leaders.*') ? 'font-bold bg-gray-100' : '' }}">
                                    {{ __('Pimpinan') }}
                                </x-dropdown-link>
                                <x-dropdown-link :href="route('locations.index')" class="{{ request()->routeIs('locations.*') ? 'font-bold bg-gray-100' : '' }}">
                                    {{ __('Lokasi') }}
                                </x-dropdown-link>
                                <x-dropdown-link :href="route('organizations.index')" class="{{ request()->routeIs('organizations.*') ? 'font-bold bg-gray-100' : '' }}">
                                    {{ __('Organisasi') }}
                                </x-dropdown-link>
                                <x-dropdown-link :href="route('protocol-officers.index')" class="{{ request()->routeIs('protocol-officers.*') ? 'font-bold bg-gray-100' : '' }}">
                                    {{ __('Petugas Protokol') }}
                                </x-dropdown-link>
                                <x-dropdown-link :href="route('dress-codes.index')" class="{{ request()->routeIs('dress-codes.*') ? 'font-bold bg-gray-100' : '' }}">
                                    {{ __('Pakaian') }}
                                </x-dropdown-link>
                                @role('admin')
                                <div class="border-t border-gray-100 my-1"></div>
                                <x-dropdown-link :href="route('users.index')" class="{{ request()->routeIs('users.*') ? 'font-bold bg-gray-100' : '' }}">
                                    {{ __('Pengguna') }}
                                </x-dropdown-link>
                                <x-dropdown-link :href="route('sessions.index')" class="{{ request()->routeIs('sessions.*') ? 'font-bold bg-gray-100' : '' }}">
                                    {{ __('Sesi & Perangkat') }}
                                </x-dropdown-link>
                                <x-dropdown-link :href="route('roles.index')" class="{{ request()->routeIs('roles.*') ? 'font-bold bg-gray-100' : '' }}">
                                    {{ __('Role') }}
                                </x-dropdown-link>
                                <x-dropdown-link :href="route('permissions.index')" class="{{ request()->routeIs('permissions.*') ? 'font-bold bg-gray-100' : '' }}">
                                    {{ __('Permission') }}
                                </x-dropdown-link>
                                @endrole
                            </x-slot>
                        </x-dropdown>
                    </div>
                </div>
            </div>

            <!-- Settings Dropdown -->
            <div class="hidden sm:flex sm:items-center sm:ms-6">
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-primary-50 bg-primary-700 hover:text-white hover:bg-primary-800 focus:outline-none transition ease-in-out duration-150">
                            <div>{{ Auth::user()->name }}</div>

                            <div class="ms-1">
                                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">
                            {{ __('Profile') }}
                        </x-dropdown-link>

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
        </div>
    </div>

    <!-- Responsive Navigation Drawer -->
    <div x-show="open" class="sm:hidden relative z-50" aria-labelledby="slide-over-title" role="dialog" aria-modal="true" style="display: none;">
        <!-- Background backdrop -->
        <div x-show="open" 
             x-transition:enter="ease-in-out duration-300" 
             x-transition:enter-start="opacity-0" 
             x-transition:enter-end="opacity-100" 
             x-transition:leave="ease-in-out duration-300" 
             x-transition:leave-start="opacity-100" 
             x-transition:leave-end="opacity-0" 
             class="fixed inset-0 bg-gray-900 bg-opacity-75 transition-opacity" 
             @click="open = false"></div>

        <div class="fixed inset-0 overflow-hidden">
            <div class="absolute inset-0 overflow-hidden">
                <div class="pointer-events-none fixed inset-y-0 left-0 flex max-w-full">
                    <div x-show="open" 
                         x-transition:enter="transform transition ease-in-out duration-300" 
                         x-transition:enter-start="-translate-x-full" 
                         x-transition:enter-end="translate-x-0" 
                         x-transition:leave="transform transition ease-in-out duration-300" 
                         x-transition:leave-start="translate-x-0" 
                         x-transition:leave-end="-translate-x-full" 
                         class="pointer-events-auto w-64 max-w-xs">
                        <div class="flex h-full flex-col overflow-y-auto bg-primary-700 shadow-xl">
                            <!-- Drawer Header -->
                            <div class="flex items-center justify-between px-4 h-16 border-b border-primary-600 bg-primary-600">
                                <a href="{{ route('dashboard') }}" class="flex flex-col justify-center items-start">
                                    <span class="text-2xl font-extrabold tracking-widest bg-gradient-to-r from-teal-300 via-green-300 to-yellow-300 bg-clip-text text-transparent drop-shadow-sm">SIPANDA</span>
                                    <span class="text-[0.5rem] text-primary-100 font-bold tracking-wider mt-1.5 uppercase leading-none">Sistem Informasi Agenda Pimpinan Daerah</span>
                                </a>
                                <button type="button" @click="open = false" class="rounded-md text-primary-200 hover:text-white focus:outline-none">
                                    <span class="sr-only">Close menu</span>
                                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>
                            
                            <!-- Drawer Content -->
                            <div class="pt-4 pb-3 space-y-1">
                                <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" class="text-primary-50 hover:bg-primary-800 hover:text-white {{ request()->routeIs('dashboard') ? 'bg-primary-800 text-secondary-300 border-l-4 border-secondary-400' : '' }}">
                                    {{ __('Dashboard') }}
                                </x-responsive-nav-link>
                                <x-responsive-nav-link :href="route('activities.index')" :active="request()->routeIs('activities.*')" class="text-primary-50 hover:bg-primary-800 hover:text-white {{ request()->routeIs('activities.*') ? 'bg-primary-800 text-secondary-300 border-l-4 border-secondary-400' : '' }}">
                                    {{ __('Agenda') }}
                                </x-responsive-nav-link>

                                <!-- Master Data Group -->
                                <div x-data="{ masterDataOpen: {{ request()->routeIs('leaders.*', 'locations.*', 'organizations.*', 'protocol-officers.*', 'dress-codes.*', 'users.*', 'sessions.*', 'roles.*', 'permissions.*') ? 'true' : 'false' }} }" class="space-y-1">
                                    <button @click="masterDataOpen = !masterDataOpen" class="w-full flex justify-between items-center w-full ps-3 pe-4 py-2 border-l-4 border-transparent text-start text-base font-medium text-primary-50 hover:bg-primary-800 hover:text-white focus:outline-none focus:text-white focus:bg-primary-800 transition duration-150 ease-in-out {{ request()->routeIs('leaders.*', 'locations.*', 'organizations.*', 'protocol-officers.*', 'dress-codes.*', 'users.*', 'sessions.*', 'roles.*', 'permissions.*') ? 'bg-primary-800 text-secondary-300 border-secondary-400' : '' }}">
                                        <div>{{ __('Master Data') }}</div>
                                        <svg class="h-4 w-4 transition-transform duration-200" :class="{ 'rotate-180': masterDataOpen }" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                            <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                        </svg>
                                    </button>
                                    
                                    <div x-show="masterDataOpen" class="pl-4 space-y-1 bg-primary-800/30 py-1" style="display: none;">
                                        <x-responsive-nav-link :href="route('leaders.index')" :active="request()->routeIs('leaders.*')" class="text-primary-50 hover:bg-primary-800 hover:text-white {{ request()->routeIs('leaders.*') ? 'bg-primary-800 text-secondary-300 border-l-4 border-secondary-400' : '' }}">
                                            {{ __('Pimpinan') }}
                                        </x-responsive-nav-link>
                                        <x-responsive-nav-link :href="route('locations.index')" :active="request()->routeIs('locations.*')" class="text-primary-50 hover:bg-primary-800 hover:text-white {{ request()->routeIs('locations.*') ? 'bg-primary-800 text-secondary-300 border-l-4 border-secondary-400' : '' }}">
                                            {{ __('Lokasi') }}
                                        </x-responsive-nav-link>
                                        <x-responsive-nav-link :href="route('organizations.index')" :active="request()->routeIs('organizations.*')" class="text-primary-50 hover:bg-primary-800 hover:text-white {{ request()->routeIs('organizations.*') ? 'bg-primary-800 text-secondary-300 border-l-4 border-secondary-400' : '' }}">
                                            {{ __('Organisasi') }}
                                        </x-responsive-nav-link>
                                        <x-responsive-nav-link :href="route('protocol-officers.index')" :active="request()->routeIs('protocol-officers.*')" class="text-primary-50 hover:bg-primary-800 hover:text-white {{ request()->routeIs('protocol-officers.*') ? 'bg-primary-800 text-secondary-300 border-l-4 border-secondary-400' : '' }}">
                                            {{ __('Petugas Protokol') }}
                                        </x-responsive-nav-link>
                                        <x-responsive-nav-link :href="route('dress-codes.index')" :active="request()->routeIs('dress-codes.*')" class="text-primary-50 hover:bg-primary-800 hover:text-white {{ request()->routeIs('dress-codes.*') ? 'bg-primary-800 text-secondary-300 border-l-4 border-secondary-400' : '' }}">
                                            {{ __('Pakaian') }}
                                        </x-responsive-nav-link>
                                        
                                        @role('admin')
                                        <x-responsive-nav-link :href="route('users.index')" :active="request()->routeIs('users.*')" class="text-primary-50 hover:bg-primary-800 hover:text-white {{ request()->routeIs('users.*') ? 'bg-primary-800 text-secondary-300 border-l-4 border-secondary-400' : '' }}">
                                            {{ __('Pengguna') }}
                                        </x-responsive-nav-link>
                                        <x-responsive-nav-link :href="route('sessions.index')" :active="request()->routeIs('sessions.*')" class="text-primary-50 hover:bg-primary-800 hover:text-white {{ request()->routeIs('sessions.*') ? 'bg-primary-800 text-secondary-300 border-l-4 border-secondary-400' : '' }}">
                                            {{ __('Sesi & Perangkat') }}
                                        </x-responsive-nav-link>
                                        <x-responsive-nav-link :href="route('roles.index')" :active="request()->routeIs('roles.*')" class="text-primary-50 hover:bg-primary-800 hover:text-white {{ request()->routeIs('roles.*') ? 'bg-primary-800 text-secondary-300 border-l-4 border-secondary-400' : '' }}">
                                            {{ __('Role') }}
                                        </x-responsive-nav-link>
                                        <x-responsive-nav-link :href="route('permissions.index')" :active="request()->routeIs('permissions.*')" class="text-primary-50 hover:bg-primary-800 hover:text-white {{ request()->routeIs('permissions.*') ? 'bg-primary-800 text-secondary-300 border-l-4 border-secondary-400' : '' }}">
                                            {{ __('Permission') }}
                                        </x-responsive-nav-link>
                                        @endrole
                                    </div>
                                </div>
                            </div>

                            <!-- Responsive Settings Options -->
                            <div class="pt-4 pb-1 border-t border-primary-600 mt-auto">
                                <div class="px-4 mb-3">
                                    <div class="font-medium text-base text-white">{{ Auth::user()->name }}</div>
                                    <div class="font-medium text-sm text-primary-200">{{ Auth::user()->email }}</div>
                                </div>

                                <div class="space-y-1 pb-4">
                                    <x-responsive-nav-link :href="route('profile.edit')" class="text-primary-50 hover:bg-primary-800 hover:text-white">
                                        {{ __('Profile') }}
                                    </x-responsive-nav-link>

                                    <!-- Authentication -->
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf

                                        <x-responsive-nav-link :href="route('logout')" class="text-primary-50 hover:bg-primary-800 hover:text-white"
                                                onclick="event.preventDefault();
                                                            this.closest('form').submit();">
                                            {{ __('Log Out') }}
                                        </x-responsive-nav-link>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</nav>
