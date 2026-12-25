@php
    $user = Auth::user();
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ?? __('admin.title').' · '.config('app.name', 'Adama Second-Hand Market') }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-slate-100 text-ink {{ app()->getLocale() === 'am' ? 'font-ethiopic' : '' }}">
        <div x-data="{ sidebarOpen: false }" class="min-h-screen">
            {{-- Mobile overlay --}}
            <div
                x-show="sidebarOpen"
                x-cloak
                x-transition.opacity
                @click="sidebarOpen = false"
                class="fixed inset-0 z-40 bg-slate-950/60 backdrop-blur-sm lg:hidden"
            ></div>

            {{-- Admin rail --}}
            <aside
                x-cloak
                :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
                class="fixed inset-y-0 left-0 z-50 flex w-72 -translate-x-full flex-col bg-ink text-slate-300 shadow-2xl transition-transform duration-200 ease-out lg:translate-x-0"
            >
                <div class="h-0.5 shrink-0 bg-gradient-to-r from-blue-600 via-sky-400 to-emerald-400"></div>

                <div class="flex h-16 shrink-0 items-center justify-between gap-3 border-b border-white/10 px-5">
                    <a href="{{ route('admin.dashboard') }}" class="flex min-w-0 items-center gap-2.5">
                        <x-application-logo variant="light" mark-only />
                        <span class="min-w-0">
                            <span class="block truncate text-sm font-bold leading-tight text-white">{{ __('admin.title') }}</span>
                            <span class="block truncate text-[11px] leading-tight text-slate-400">{{ config('app.name', 'Adama Second-Hand Market') }}</span>
                        </span>
                    </a>
                    <button type="button" @click="sidebarOpen = false" class="rounded-lg p-2 text-slate-400 transition hover:bg-white/10 hover:text-white lg:hidden" aria-label="Close menu">
                        <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto px-3 py-5">
                    @include('admin.partials.nav')
                </div>

                <div class="shrink-0 border-t border-white/10 p-4">
                    <div class="flex items-center gap-3 rounded-xl bg-white/5 p-3 ring-1 ring-inset ring-white/10">
                        <x-user-avatar :user="$user" size="md" tone="ink" ring="ring-2 ring-white/15" />
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-white">{{ $user->name }}</p>
                            <p class="truncate text-xs text-slate-400">{{ $user->phone }}</p>
                        </div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="rounded-lg p-2 text-slate-400 transition hover:bg-white/10 hover:text-white" title="{{ __('navigation.log_out') }}" aria-label="{{ __('navigation.log_out') }}">
                                <svg class="h-[1.125rem] w-[1.125rem]" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                                </svg>
                            </button>
                        </form>
                    </div>
                </div>
            </aside>

            {{-- Workspace --}}
            <div class="lg:pl-72">
                <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/90 backdrop-blur-xl">
                    <div class="flex h-16 items-center gap-3 px-4 sm:px-6 lg:px-8">
                        <button type="button" @click="sidebarOpen = true" class="rounded-xl p-2 text-stone transition hover:bg-slate-100 hover:text-ink lg:hidden" aria-label="Open menu">
                            <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                            </svg>
                        </button>

                        <span class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider text-blue-700 ring-1 ring-inset ring-blue-600/10">
                            <span class="h-1.5 w-1.5 rounded-full bg-blue-600"></span>
                            {{ __('admin.title') }}
                        </span>

                        @php($pendingExchangeCount = \App\Models\ExchangeOffer::query()->where('status', \App\Models\ExchangeOffer::STATUS_PENDING)->count())
                        @if ($pendingExchangeCount > 0)
                            <a href="{{ route('admin.exchanges.index', ['status' => \App\Models\ExchangeOffer::STATUS_PENDING]) }}" class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-1 text-[11px] font-semibold text-amber-800 ring-1 ring-inset ring-amber-600/10 transition hover:bg-amber-100">
                                <span class="relative flex h-1.5 w-1.5">
                                    <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-amber-400 opacity-75"></span>
                                    <span class="relative inline-flex h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                </span>
                                <span class="sm:hidden">{{ number_format($pendingExchangeCount) }}</span>
                                <span class="hidden sm:inline">{{ number_format($pendingExchangeCount) }} {{ __('admin.nav.exchanges') }}</span>
                            </a>
                        @endif

                        @php($pendingReportCount = \App\Models\Report::query()->where('status', \App\Models\Report::STATUS_PENDING)->count())
                        @if ($pendingReportCount > 0)
                            <a href="{{ route('admin.reports.index', ['status' => \App\Models\Report::STATUS_PENDING]) }}" class="inline-flex items-center gap-1.5 rounded-full bg-rose-50 px-2.5 py-1 text-[11px] font-semibold text-rose-700 ring-1 ring-inset ring-rose-600/10 transition hover:bg-rose-100">
                                <span class="relative flex h-1.5 w-1.5">
                                    <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-rose-400 opacity-75"></span>
                                    <span class="relative inline-flex h-1.5 w-1.5 rounded-full bg-rose-500"></span>
                                </span>
                                <span class="sm:hidden">{{ number_format($pendingReportCount) }}</span>
                                <span class="hidden sm:inline">{{ number_format($pendingReportCount) }} {{ __('admin.nav.reports') }}</span>
                            </a>
                        @endif

                        <div class="flex-1"></div>

                        <span class="hidden items-center gap-1.5 rounded-xl px-3 py-2 text-sm font-medium text-stone sm:inline-flex">
                            {{ $user->name }}
                        </span>
                        <span class="inline-flex rounded-full ring-offset-2" aria-label="{{ $user->name }}">
                            <x-user-avatar :user="$user" size="md" tone="ink" ring="ring-2 ring-slate-200" />
                        </span>
                    </div>
                </header>

                @isset($header)
                    <div class="border-b border-slate-200 bg-white">
                        <div class="px-4 py-6 sm:px-6 lg:px-8">
                            {{ $header }}
                        </div>
                    </div>
                @endisset

                <main class="px-4 py-8 sm:px-6 lg:px-8">
                    @if (session('status') || session('error'))
                        <div class="mb-6 space-y-2">
                            <x-auth-session-status :status="session('status')" />

                            @if (session('error'))
                                <div class="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800" role="alert">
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
            </div>
        </div>
    </body>
</html>
