<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Adama Second-Hand Market') }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-ink antialiased {{ app()->getLocale() === 'am' ? 'font-ethiopic' : '' }}">
        <div class="relative flex min-h-screen flex-col overflow-hidden bg-fog">
            <div class="pointer-events-none absolute inset-x-0 top-0 h-72 bg-gradient-to-b from-white to-transparent"></div>
            <div class="pointer-events-none absolute left-1/2 top-[-8rem] h-72 w-[36rem] -translate-x-1/2 rounded-full bg-forest/10 blur-3xl"></div>

            <header class="relative z-10 flex items-center justify-between px-5 py-5 sm:px-8">
                <a href="{{ route('home') }}" class="inline-flex items-center transition hover:opacity-90 focus:outline-none focus-visible:ring-2 focus-visible:ring-forest-soft/40" aria-label="{{ config('app.name', 'Adama Second-Hand Market') }}">
                    <x-application-logo class="[&_svg]:h-7 [&_svg]:w-7 [&_span]:text-base" />
                </a>
            </header>

            <div class="relative z-10 flex flex-1 items-center justify-center px-4 pb-10 pt-4 sm:px-6">
                <main class="w-full max-w-[28rem] animate-fade-up rounded-[1.25rem] border border-slate-200/80 bg-white p-6 shadow-panel sm:p-8">
                    {{ $slot }}
                </main>
            </div>
        </div>
    </body>
</html>
