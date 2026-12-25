<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ?? config('app.name', 'Adama Second-Hand Market') }}</title>

        @if ($metaDescription)
            <meta name="description" content="{{ $metaDescription }}">
            <meta property="og:description" content="{{ $metaDescription }}">
        @endif

        @if ($title)
            <meta property="og:title" content="{{ $title }}">
        @endif

        <meta property="og:type" content="website">
        <meta property="og:site_name" content="{{ config('app.name', 'Adama Second-Hand Market') }}">

        @if ($canonical)
            <link rel="canonical" href="{{ $canonical }}">
            <meta property="og:url" content="{{ $canonical }}">
        @endif

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased text-ink surface-mist {{ app()->getLocale() === 'am' ? 'font-ethiopic' : '' }}">
        @php
            $navLinkBase = 'inline-flex items-center rounded-full px-3.5 py-2 text-sm font-medium transition duration-150';
            $navLinkActive = 'bg-ink text-white shadow-sm';
            $navLinkIdle = 'text-stone hover:bg-slate-100 hover:text-ink';
            $mobileLinkBase = 'flex items-center rounded-xl px-3 py-2.5 text-sm font-medium transition';
            $mobileLinkActive = 'bg-slate-100 text-ink';
            $mobileLinkIdle = 'text-stone hover:bg-slate-50 hover:text-ink';
        @endphp

        <div x-data="{ open: false }" @keydown.escape.window="open = false" class="flex min-h-screen flex-col">
            <header class="sticky top-0 z-40">
                <div class="h-0.5 bg-gradient-to-r from-forest via-sky-400 to-emerald-400"></div>
                <div class="border-b border-slate-200/70 bg-white/90 backdrop-blur-xl">
                    <div class="mx-auto flex h-[4.25rem] max-w-shell items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                        <div class="flex items-center gap-8">
                            <a href="{{ route('home') }}" class="shrink-0 transition hover:opacity-90" aria-label="{{ config('app.name', 'Adama Second-Hand Market') }}">
                                <x-application-logo class="[&_span]:hidden sm:[&_span]:inline" />
                            </a>

                            <nav class="hidden items-center gap-1 lg:flex" aria-label="{{ __('marketplace.nav.label') }}">
                                <a href="{{ route('home') }}" @class([$navLinkBase, $navLinkActive => request()->routeIs('home'), $navLinkIdle => ! request()->routeIs('home')]) @if (request()->routeIs('home')) aria-current="page" @endif>
                                    {{ __('marketplace.nav.home') }}
                                </a>
                                <a href="{{ route('marketplace.index') }}" @class([$navLinkBase, $navLinkActive => request()->routeIs('marketplace.*', 'items.*'), $navLinkIdle => ! request()->routeIs('marketplace.*', 'items.*')]) @if (request()->routeIs('marketplace.*', 'items.*')) aria-current="page" @endif>
                                    {{ __('marketplace.nav.browse') }}
                                </a>
                                @auth
                                    <a href="{{ route('favorites.index') }}" @class([$navLinkBase, $navLinkActive => request()->routeIs('favorites.*'), $navLinkIdle => ! request()->routeIs('favorites.*')]) @if (request()->routeIs('favorites.*')) aria-current="page" @endif>
                                        {{ __('navigation.favorites') }}
                                    </a>
                                    <a href="{{ route('conversations.index') }}" @class([$navLinkBase, $navLinkActive => request()->routeIs('conversations.*'), $navLinkIdle => ! request()->routeIs('conversations.*')]) @if (request()->routeIs('conversations.*')) aria-current="page" @endif>
                                        {{ __('navigation.inbox') }}
                                    </a>
                                    <a href="{{ route('wallet.index') }}" @class([$navLinkBase, $navLinkActive => request()->routeIs('wallet.*'), $navLinkIdle => ! request()->routeIs('wallet.*')]) @if (request()->routeIs('wallet.*')) aria-current="page" @endif>
                                        {{ __('navigation.wallet') }}
                                    </a>
                                    <a href="{{ route('orders.index') }}" @class([$navLinkBase, $navLinkActive => request()->routeIs('orders.*'), $navLinkIdle => ! request()->routeIs('orders.*')]) @if (request()->routeIs('orders.*')) aria-current="page" @endif>
                                        {{ __('navigation.orders') }}
                                    </a>
                                @endauth
                            </nav>
                        </div>

                        <div class="hidden items-center gap-3 lg:flex">
                            @auth
                                @if (auth()->user()->isPhoneVerified())
                                    <a href="{{ route('listings.create') }}" class="btn-primary !rounded-full !px-4 !py-2.5">
                                        <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                        </svg>
                                        {{ __('marketplace.nav.sell') }}
                                    </a>
                                @endif

                                <x-dropdown align="right" width="56">
                                    <x-slot name="trigger">
                                        <button type="button" class="group inline-flex items-center gap-2.5 rounded-full border border-slate-200 bg-white p-1 pr-3 shadow-sm transition hover:border-slate-300 hover:shadow-soft focus:outline-none focus-visible:ring-2 focus-visible:ring-forest/30">
                                            <x-user-avatar :user="auth()->user()" size="sm" ring="" />
                                            <span class="hidden max-w-[8rem] truncate text-sm font-semibold text-ink xl:block">{{ auth()->user()->name }}</span>
                                            <svg class="h-4 w-4 text-stone transition group-hover:text-ink" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                            </svg>
                                        </button>
                                    </x-slot>

                                    <x-slot name="content">
                                        <div class="mb-1.5 flex items-center gap-3 rounded-xl bg-slate-50 px-3 py-3">
                                            <x-user-avatar :user="auth()->user()" size="lg" ring="" />
                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-semibold text-ink">{{ auth()->user()->name }}</p>
                                                <p class="mt-0.5 truncate text-xs text-stone">{{ auth()->user()->phone }}</p>
                                            </div>
                                        </div>
                                        <x-dropdown-link :href="route('dashboard')">{{ __('navigation.dashboard') }}</x-dropdown-link>
                                        <x-dropdown-link :href="route('wallet.index')">{{ __('navigation.wallet') }}</x-dropdown-link>
                                        <x-dropdown-link :href="route('orders.index')">{{ __('navigation.orders') }}</x-dropdown-link>
                                        @if (auth()->user()->isPhoneVerified())
                                            <x-dropdown-link :href="route('listings.index')">{{ __('navigation.my_listings') }}</x-dropdown-link>
                                        @endif
                                        <x-dropdown-link :href="route('profile.edit')">{{ __('navigation.profile') }}</x-dropdown-link>
                                        @if (auth()->user()->hasAdminAccess())
                                            <x-dropdown-link :href="route('admin.dashboard')">{{ __('navigation.admin') }}</x-dropdown-link>
                                        @endif
                                        <div class="my-1.5 border-t border-slate-100"></div>
                                        <form method="POST" action="{{ route('logout') }}">
                                            @csrf
                                            <x-dropdown-link :href="route('logout')" variant="danger"
                                                onclick="event.preventDefault(); this.closest('form').submit();">
                                                {{ __('navigation.log_out') }}
                                            </x-dropdown-link>
                                        </form>
                                    </x-slot>
                                </x-dropdown>
                            @else
                                <a href="{{ route('login') }}" class="rounded-full px-3.5 py-2 text-sm font-semibold text-stone transition hover:bg-slate-100 hover:text-ink">{{ __('login.submit') }}</a>
                                <a href="{{ route('register') }}" class="btn-primary !rounded-full !px-5 !py-2.5">
                                    {{ __('marketplace.nav.sell') }}
                                </a>
                            @endauth
                        </div>

                        <button
                            type="button"
                            @click="open = ! open"
                            class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-stone shadow-sm transition hover:bg-slate-50 hover:text-ink lg:hidden"
                            :aria-expanded="open.toString()"
                            aria-controls="public-mobile-nav"
                            aria-label="{{ __('marketplace.nav.label') }}"
                        >
                            <svg x-show="! open" class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                            </svg>
                            <svg x-show="open" x-cloak class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                </div>

                <div x-show="open" x-cloak x-transition id="public-mobile-nav" class="border-b border-slate-200 bg-white shadow-lg lg:hidden">
                    <div class="mx-auto max-w-shell space-y-1 px-4 py-4 sm:px-6">
                        @auth
                            <a href="{{ route('profile.edit') }}" @click="open = false" class="mb-3 flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3">
                                <x-user-avatar :user="auth()->user()" size="lg" ring="" />
                                <span class="min-w-0">
                                    <span class="block truncate text-sm font-semibold text-ink">{{ auth()->user()->name }}</span>
                                    <span class="mt-0.5 block truncate text-xs text-stone">{{ auth()->user()->phone }}</span>
                                </span>
                            </a>
                        @endauth

                        <a href="{{ route('home') }}" @click="open = false" @class([$mobileLinkBase, $mobileLinkActive => request()->routeIs('home'), $mobileLinkIdle => ! request()->routeIs('home')]) @if (request()->routeIs('home')) aria-current="page" @endif>{{ __('marketplace.nav.home') }}</a>
                        <a href="{{ route('marketplace.index') }}" @click="open = false" @class([$mobileLinkBase, $mobileLinkActive => request()->routeIs('marketplace.*', 'items.*'), $mobileLinkIdle => ! request()->routeIs('marketplace.*', 'items.*')]) @if (request()->routeIs('marketplace.*', 'items.*')) aria-current="page" @endif>{{ __('marketplace.nav.browse') }}</a>

                        @auth
                            <a href="{{ route('favorites.index') }}" @click="open = false" @class([$mobileLinkBase, $mobileLinkActive => request()->routeIs('favorites.*'), $mobileLinkIdle => ! request()->routeIs('favorites.*')]) @if (request()->routeIs('favorites.*')) aria-current="page" @endif>{{ __('navigation.favorites') }}</a>
                            <a href="{{ route('conversations.index') }}" @click="open = false" @class([$mobileLinkBase, $mobileLinkActive => request()->routeIs('conversations.*'), $mobileLinkIdle => ! request()->routeIs('conversations.*')]) @if (request()->routeIs('conversations.*')) aria-current="page" @endif>{{ __('navigation.inbox') }}</a>
                            <a href="{{ route('wallet.index') }}" @click="open = false" @class([$mobileLinkBase, $mobileLinkActive => request()->routeIs('wallet.*'), $mobileLinkIdle => ! request()->routeIs('wallet.*')]) @if (request()->routeIs('wallet.*')) aria-current="page" @endif>{{ __('navigation.wallet') }}</a>
                            <a href="{{ route('orders.index') }}" @click="open = false" @class([$mobileLinkBase, $mobileLinkActive => request()->routeIs('orders.*'), $mobileLinkIdle => ! request()->routeIs('orders.*')]) @if (request()->routeIs('orders.*')) aria-current="page" @endif>{{ __('navigation.orders') }}</a>
                            @if (auth()->user()->isPhoneVerified())
                                <a href="{{ route('listings.index') }}" @click="open = false" @class([$mobileLinkBase, $mobileLinkActive => request()->routeIs('listings.index', 'listings.show', 'listings.edit'), $mobileLinkIdle => ! request()->routeIs('listings.index', 'listings.show', 'listings.edit')]) @if (request()->routeIs('listings.index', 'listings.show', 'listings.edit')) aria-current="page" @endif>{{ __('navigation.my_listings') }}</a>
                                <a href="{{ route('listings.create') }}" @click="open = false" @class([$mobileLinkBase, $mobileLinkActive => request()->routeIs('listings.create'), $mobileLinkIdle => ! request()->routeIs('listings.create')]) @if (request()->routeIs('listings.create')) aria-current="page" @endif>{{ __('marketplace.nav.sell') }}</a>
                            @endif
                            <a href="{{ route('dashboard') }}" @click="open = false" class="btn-primary mt-3 flex w-full justify-center">{{ __('navigation.dashboard') }}</a>
                            <form method="POST" action="{{ route('logout') }}" class="mt-2">
                                @csrf
                                <button type="submit" class="btn-secondary flex w-full justify-center">{{ __('navigation.log_out') }}</button>
                            </form>
                        @else
                            <div class="grid grid-cols-2 gap-2 pt-3">
                                <a href="{{ route('login') }}" @click="open = false" class="btn-secondary justify-center">{{ __('login.submit') }}</a>
                                <a href="{{ route('register') }}" @click="open = false" class="btn-primary justify-center">{{ __('marketplace.nav.sell') }}</a>
                            </div>
                        @endauth
                    </div>
                </div>
            </header>

            <main class="flex-1">
                @if (session('status') || session('error'))
                    <div class="mx-auto max-w-shell px-4 pt-4 sm:px-6 lg:px-8">
                        <x-auth-session-status :status="session('status')" />

                        @if (session('error'))
                            <div class="mt-2 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-sm font-medium text-red-800" role="alert">
                                <svg class="mt-0.5 h-4 w-4 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3h.008v.008H12v-.008ZM21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                </svg>
                                <span>{{ session('error') }}</span>
                            </div>
                        @endif
                    </div>
                @endif

                {{ $slot }}
            </main>

            <footer class="mt-16 bg-ink text-slate-300">
                <div class="h-px bg-gradient-to-r from-transparent via-white/15 to-transparent"></div>
                <div class="mx-auto max-w-shell px-4 py-12 sm:px-6 lg:px-8 lg:py-14">
                    <div class="grid gap-10 lg:grid-cols-[minmax(0,1.1fr)_2fr] lg:gap-12">
                        <div>
                            <a href="{{ route('home') }}" class="inline-flex">
                                <x-application-logo variant="light" />
                            </a>
                            <p class="mt-5 max-w-sm text-sm leading-relaxed text-slate-400">
                                {{ __('messages.tagline') }}
                            </p>

                            <div class="mt-6">
                                <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-slate-500">{{ __('navigation.language') }}</p>
                                <div class="mt-3">
                                    <x-locale-switcher variant="hero" />
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-8 sm:grid-cols-3">
                            <div>
                                <h2 class="text-xs font-bold uppercase tracking-[0.16em] text-white">{{ __('marketplace.nav.label') }}</h2>
                                <ul class="mt-4 space-y-3 text-sm">
                                    <li><a href="{{ route('home') }}" class="text-slate-400 transition hover:text-white">{{ __('marketplace.nav.home') }}</a></li>
                                    <li><a href="{{ route('marketplace.index') }}" class="text-slate-400 transition hover:text-white">{{ __('marketplace.nav.browse') }}</a></li>
                                    @auth
                                        <li><a href="{{ route('favorites.index') }}" class="text-slate-400 transition hover:text-white">{{ __('navigation.favorites') }}</a></li>
                                        <li><a href="{{ route('conversations.index') }}" class="text-slate-400 transition hover:text-white">{{ __('navigation.inbox') }}</a></li>
                                        <li><a href="{{ route('wallet.index') }}" class="text-slate-400 transition hover:text-white">{{ __('navigation.wallet') }}</a></li>
                                        <li><a href="{{ route('orders.index') }}" class="text-slate-400 transition hover:text-white">{{ __('navigation.orders') }}</a></li>
                                    @endauth
                                </ul>
                            </div>

                            <div>
                                <h2 class="text-xs font-bold uppercase tracking-[0.16em] text-white">{{ __('navigation.account') }}</h2>
                                <ul class="mt-4 space-y-3 text-sm">
                                    @auth
                                        <li><a href="{{ route('dashboard') }}" class="text-slate-400 transition hover:text-white">{{ __('navigation.dashboard') }}</a></li>
                                        <li><a href="{{ route('wallet.index') }}" class="text-slate-400 transition hover:text-white">{{ __('navigation.wallet') }}</a></li>
                                        <li><a href="{{ route('orders.index') }}" class="text-slate-400 transition hover:text-white">{{ __('navigation.orders') }}</a></li>
                                        @if (auth()->user()->isPhoneVerified())
                                            <li><a href="{{ route('listings.index') }}" class="text-slate-400 transition hover:text-white">{{ __('navigation.my_listings') }}</a></li>
                                        @endif
                                        <li><a href="{{ route('profile.edit') }}" class="text-slate-400 transition hover:text-white">{{ __('navigation.profile') }}</a></li>
                                    @else
                                        <li><a href="{{ route('login') }}" class="text-slate-400 transition hover:text-white">{{ __('login.submit') }}</a></li>
                                        <li><a href="{{ route('register') }}" class="text-slate-400 transition hover:text-white">{{ __('registration.submit') }}</a></li>
                                    @endauth
                                </ul>
                            </div>

                            <div>
                                <h2 class="text-xs font-bold uppercase tracking-[0.16em] text-white">{{ __('marketplace.nav.browse') }}</h2>
                                <p class="mt-4 text-sm leading-relaxed text-slate-400">{{ __('marketplace.index.subheading') }}</p>
                                <a href="{{ route('marketplace.index') }}" class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-white transition hover:text-blue-300">
                                    {{ __('marketplace.home.browse_all') }}
                                    <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                                    </svg>
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="mt-10 flex flex-col gap-3 border-t border-white/10 pt-6 sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-xs text-slate-500">&copy; {{ date('Y') }} {{ config('app.name', 'Adama Second-Hand Market') }}</p>
                        <div class="flex items-center gap-4 text-xs text-slate-500">
                            <a href="{{ route('home') }}" class="transition hover:text-slate-300">{{ __('marketplace.nav.home') }}</a>
                            <a href="{{ route('marketplace.index') }}" class="transition hover:text-slate-300">{{ __('marketplace.nav.browse') }}</a>
                        </div>
                    </div>
                </div>
            </footer>
        </div>
    </body>
</html>
