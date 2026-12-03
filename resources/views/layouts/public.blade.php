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
        <div class="flex min-h-screen flex-col">
            <header class="sticky top-0 z-40 border-b border-forest/10 bg-white/85 backdrop-blur-md">
                <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8 sm:h-[4.25rem]">
                    <a href="{{ route('home') }}" class="shrink-0">
                        <x-application-logo class="[&_span]:hidden sm:[&_span]:inline" />
                    </a>

                    <nav class="hidden items-center gap-1 md:flex" aria-label="{{ __('marketplace.nav.label') }}">
                        <a href="{{ route('home') }}" @class([
                            'rounded-lg px-3 py-2 text-sm font-semibold transition',
                            'bg-mist text-ink' => request()->routeIs('home'),
                            'text-stone hover:bg-mist hover:text-ink' => ! request()->routeIs('home'),
                        ])>{{ __('marketplace.nav.home') }}</a>
                        <a href="{{ route('marketplace.index') }}" @class([
                            'rounded-lg px-3 py-2 text-sm font-semibold transition',
                            'bg-mist text-ink' => request()->routeIs('marketplace.*'),
                            'text-stone hover:bg-mist hover:text-ink' => ! request()->routeIs('marketplace.*'),
                        ])>{{ __('marketplace.nav.browse') }}</a>
                        @auth
                            <a href="{{ route('favorites.index') }}" @class([
                                'rounded-lg px-3 py-2 text-sm font-semibold transition',
                                'bg-mist text-ink' => request()->routeIs('favorites.*'),
                                'text-stone hover:bg-mist hover:text-ink' => ! request()->routeIs('favorites.*'),
                            ])>{{ __('navigation.favorites') }}</a>
                            <a href="{{ route('conversations.index') }}" @class([
                                'rounded-lg px-3 py-2 text-sm font-semibold transition',
                                'bg-mist text-ink' => request()->routeIs('conversations.*'),
                                'text-stone hover:bg-mist hover:text-ink' => ! request()->routeIs('conversations.*'),
                            ])>{{ __('navigation.inbox') }}</a>
                        @endauth
                        @auth
                            @if (auth()->user()->isPhoneVerified())
                                <a href="{{ route('listings.create') }}" class="rounded-lg px-3 py-2 text-sm font-semibold text-stone transition hover:bg-mist hover:text-ink">{{ __('marketplace.nav.sell') }}</a>
                            @endif
                        @else
                            <a href="{{ route('register') }}" class="rounded-lg px-3 py-2 text-sm font-semibold text-stone transition hover:bg-mist hover:text-ink">{{ __('marketplace.nav.sell') }}</a>
                        @endauth
                    </nav>

                    <div class="flex items-center gap-2 sm:gap-4">
                        <a href="{{ route('marketplace.index') }}" class="rounded-lg px-2 py-2 text-sm font-semibold text-stone transition hover:bg-mist hover:text-ink md:hidden">
                            {{ __('marketplace.nav.browse') }}
                        </a>
                        @auth
                            <a href="{{ route('favorites.index') }}" class="rounded-lg px-2 py-2 text-sm font-semibold text-stone transition hover:bg-mist hover:text-ink md:hidden">
                                {{ __('navigation.favorites') }}
                            </a>
                            <a href="{{ route('conversations.index') }}" class="rounded-lg px-2 py-2 text-sm font-semibold text-stone transition hover:bg-mist hover:text-ink md:hidden">
                                {{ __('navigation.inbox') }}
                            </a>
                        @endauth
                        <x-locale-switcher />

                        @auth
                            <a href="{{ route('dashboard') }}" class="rounded-xl bg-forest px-4 py-2.5 text-sm font-semibold text-white shadow-soft transition hover:bg-forest-deep">
                                {{ __('navigation.dashboard') }}
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="hidden rounded-xl px-3 py-2.5 text-sm font-semibold text-stone transition hover:bg-mist hover:text-ink sm:inline-flex">
                                {{ __('login.submit') }}
                            </a>
                            <a href="{{ route('register') }}" class="rounded-xl bg-forest px-4 py-2.5 text-sm font-semibold text-white shadow-soft transition hover:bg-forest-deep">
                                {{ __('registration.submit') }}
                            </a>
                        @endauth
                    </div>
                </div>
            </header>

            <main class="flex-1">
                @if (session('status') || session('error'))
                    <div class="mx-auto max-w-7xl px-4 pt-4 sm:px-6 lg:px-8">
                        <x-auth-session-status :status="session('status')" />

                        @if (session('error'))
                            <div class="mt-2 rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-sm font-medium text-red-800" role="alert">
                                {{ session('error') }}
                            </div>
                        @endif
                    </div>
                @endif

                {{ $slot }}
            </main>

            <footer class="border-t border-forest/10 bg-white/60">
                <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-3 px-4 py-6 text-sm text-stone sm:flex-row sm:px-6 lg:px-8">
                    <p>{{ config('app.name', 'Adama Second-Hand Market') }}</p>
                    <div class="flex flex-wrap items-center justify-center gap-4">
                        <a href="{{ route('marketplace.index') }}" class="font-semibold text-stone transition hover:text-ink">{{ __('marketplace.nav.browse') }}</a>
                        <a href="{{ route('home') }}" class="font-semibold text-stone transition hover:text-ink">{{ __('listings.public.back_home') }}</a>
                    </div>
                </div>
            </footer>
        </div>
    </body>
</html>
