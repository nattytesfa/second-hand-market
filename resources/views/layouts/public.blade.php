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
                    <a href="{{ route('home') }}">
                        <x-application-logo class="[&_span]:hidden sm:[&_span]:inline" />
                    </a>

                    <div class="flex items-center gap-2 sm:gap-4">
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
                {{ $slot }}
            </main>

            <footer class="border-t border-forest/10 bg-white/60">
                <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-3 px-4 py-6 text-sm text-stone sm:flex-row sm:px-6 lg:px-8">
                    <p>{{ config('app.name', 'Adama Second-Hand Market') }}</p>
                    <a href="{{ route('home') }}" class="font-semibold text-stone transition hover:text-ink">{{ __('listings.public.back_home') }}</a>
                </div>
            </footer>
        </div>
    </body>
</html>
