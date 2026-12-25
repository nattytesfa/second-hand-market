@php
    $user = Auth::user();
    $favoriteCount = $user->favorites()->count();
    $unreadMessageCount = \App\Models\Message::query()
        ->unreadFor($user)
        ->whereHas('conversation', fn ($query) => $query->forParticipant($user))
        ->count();
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ?? config('app.name', 'Adama Second-Hand Market') }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased text-ink surface-mist {{ app()->getLocale() === 'am' ? 'font-ethiopic' : '' }}">
        <div x-data="{ sidebarOpen: false }" class="min-h-screen">
            {{-- Mobile overlay --}}
            <div
                x-show="sidebarOpen"
                x-cloak
                x-transition.opacity
                @click="sidebarOpen = false"
                class="fixed inset-0 z-40 bg-slate-900/50 backdrop-blur-sm lg:hidden"
            ></div>

            {{-- Sidebar --}}
            <aside
                x-cloak
                :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
                class="fixed inset-y-0 left-0 z-50 flex w-72 flex-col border-r border-slate-200 bg-white transition-transform duration-200 lg:translate-x-0"
            >
                <div class="flex h-16 items-center justify-between border-b border-slate-100 px-5">
                    <a href="{{ route('home') }}" class="shrink-0">
                        <x-application-logo class="[&_span]:text-base" />
                    </a>
                    <button type="button" @click="sidebarOpen = false" class="rounded-lg p-2 text-stone hover:bg-slate-100 lg:hidden" aria-label="Close menu">
                        <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-5" aria-label="{{ __('navigation.dashboard') }}">
                    <a href="{{ route('dashboard') }}" @class([
                        'flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition',
                        'bg-slate-100 font-semibold text-ink' => request()->routeIs('dashboard'),
                        'text-stone hover:bg-slate-50 hover:text-ink' => ! request()->routeIs('dashboard'),
                    ])>
                        <svg class="h-5 w-5 {{ request()->routeIs('dashboard') ? 'text-forest' : 'text-slate-400' }}" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
                        </svg>
                        {{ __('navigation.dashboard') }}
                    </a>

                    <a href="{{ route('marketplace.index') }}" @class([
                        'flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition',
                        'bg-slate-100 font-semibold text-ink' => request()->routeIs('marketplace.*', 'items.*'),
                        'text-stone hover:bg-slate-50 hover:text-ink' => ! request()->routeIs('marketplace.*', 'items.*'),
                    ])>
                        <svg class="h-5 w-5 {{ request()->routeIs('marketplace.*', 'items.*') ? 'text-forest' : 'text-slate-400' }}" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35M19 11a8 8 0 1 1-16 0 8 8 0 0 1 16 0Z" />
                        </svg>
                        {{ __('marketplace.nav.browse') }}
                    </a>

                    <a href="{{ route('favorites.index') }}" @class([
                        'flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition',
                        'bg-slate-100 font-semibold text-ink' => request()->routeIs('favorites.*'),
                        'text-stone hover:bg-slate-50 hover:text-ink' => ! request()->routeIs('favorites.*'),
                    ])>
                        <svg class="h-5 w-5 {{ request()->routeIs('favorites.*') ? 'text-forest' : 'text-slate-400' }}" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
                        </svg>
                        <span class="flex-1">{{ __('navigation.favorites') }}</span>
                        @if ($favoriteCount > 0)
                            <span class="rounded-full bg-slate-200 px-2 py-0.5 text-[11px] font-bold text-slate-700">{{ $favoriteCount }}</span>
                        @endif
                    </a>

                    <a href="{{ route('conversations.index') }}" @class([
                        'flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition',
                        'bg-slate-100 font-semibold text-ink' => request()->routeIs('conversations.*'),
                        'text-stone hover:bg-slate-50 hover:text-ink' => ! request()->routeIs('conversations.*'),
                    ])>
                        <svg class="h-5 w-5 {{ request()->routeIs('conversations.*') ? 'text-forest' : 'text-slate-400' }}" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z" />
                        </svg>
                        <span class="flex-1">{{ __('navigation.inbox') }}</span>
                        @if ($unreadMessageCount > 0)
                            <span class="rounded-full bg-forest px-2 py-0.5 text-[11px] font-bold text-white">{{ $unreadMessageCount }}</span>
                        @endif
                    </a>

                    <a href="{{ route('wallet.index') }}" @class([
                        'flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition',
                        'bg-slate-100 font-semibold text-ink' => request()->routeIs('wallet.*'),
                        'text-stone hover:bg-slate-50 hover:text-ink' => ! request()->routeIs('wallet.*'),
                    ])>
                        <svg class="h-5 w-5 {{ request()->routeIs('wallet.*') ? 'text-forest' : 'text-slate-400' }}" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 12a2.25 2.25 0 0 0-2.25-2.25H15a3 3 0 1 1 0-6h5.25m-18 0v7.5A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V15m-18 0A2.25 2.25 0 0 1 5.25 12.75H15A2.25 2.25 0 0 1 17.25 15v3.75" />
                        </svg>
                        {{ __('navigation.wallet') }}
                    </a>

                    <a href="{{ route('orders.index') }}" @class([
                        'flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition',
                        'bg-slate-100 font-semibold text-ink' => request()->routeIs('orders.*'),
                        'text-stone hover:bg-slate-50 hover:text-ink' => ! request()->routeIs('orders.*'),
                    ])>
                        <svg class="h-5 w-5 {{ request()->routeIs('orders.*') ? 'text-forest' : 'text-slate-400' }}" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25Z" />
                        </svg>
                        {{ __('navigation.orders') }}
                    </a>

                    <div class="my-3 border-t border-slate-100"></div>

                    @if ($user->phone_verified_at)
                        <a href="{{ route('listings.index') }}" @class([
                            'flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition',
                            'bg-slate-100 font-semibold text-ink' => request()->routeIs('listings.index', 'listings.show', 'listings.edit'),
                            'text-stone hover:bg-slate-50 hover:text-ink' => ! request()->routeIs('listings.index', 'listings.show', 'listings.edit'),
                        ])>
                            <svg class="h-5 w-5 {{ request()->routeIs('listings.index', 'listings.show', 'listings.edit') ? 'text-forest' : 'text-slate-400' }}" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 6.75h12M8.25 12h12m-12 5.25h12M3.75 6.75h.007v.008H3.75V6.75Zm0 5.25h.007v.008H3.75V12Zm0 5.25h.007v.008H3.75v-.008Z" />
                            </svg>
                            {{ __('navigation.my_listings') }}
                        </a>
                        <a href="{{ route('listings.create') }}" @class([
                            'flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition',
                            'bg-slate-100 font-semibold text-ink' => request()->routeIs('listings.create'),
                            'text-stone hover:bg-slate-50 hover:text-ink' => ! request()->routeIs('listings.create'),
                        ])>
                            <svg class="h-5 w-5 {{ request()->routeIs('listings.create') ? 'text-forest' : 'text-slate-400' }}" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                            </svg>
                            {{ __('navigation.create_listing') }}
                        </a>
                    @endif

                    <div class="my-3 border-t border-slate-100"></div>

                    <a href="{{ route('profile.edit') }}" @class([
                        'flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition',
                        'bg-slate-100 font-semibold text-ink' => request()->routeIs('profile.*'),
                        'text-stone hover:bg-slate-50 hover:text-ink' => ! request()->routeIs('profile.*'),
                    ])>
                        <svg class="h-5 w-5 {{ request()->routeIs('profile.*') ? 'text-forest' : 'text-slate-400' }}" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                        </svg>
                        {{ __('navigation.profile') }}
                    </a>

                    @unless ($user->phone_verified_at)
                        <a href="{{ route('otp.create') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-amber-700 transition hover:bg-amber-50">
                            <svg class="h-5 w-5 text-amber-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 0 0 6 3.75v16.5a2.25 2.25 0 0 0 2.25 2.25h7.5A2.25 2.25 0 0 0 18 20.25V3.75a2.25 2.25 0 0 0-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 8.25h3m-3 3.75h3" />
                            </svg>
                            {{ __('navigation.verify_phone') }}
                        </a>
                    @endunless

                    @if ($user->hasAdminAccess())
                        <a href="{{ route('admin.dashboard') }}" @class([
                            'flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition',
                            'bg-slate-100 font-semibold text-ink' => request()->routeIs('admin.*'),
                            'text-stone hover:bg-slate-50 hover:text-ink' => ! request()->routeIs('admin.*'),
                        ])>
                            <svg class="h-5 w-5 {{ request()->routeIs('admin.*') ? 'text-forest' : 'text-slate-400' }}" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" />
                            </svg>
                            {{ __('navigation.admin') }}
                        </a>
                    @endif
                </nav>

                <div class="border-t border-slate-100 p-3">
                    <div class="flex items-center gap-3 rounded-xl bg-slate-50 p-3">
                        <x-user-avatar :user="$user" size="md" ring="ring-2 ring-white" />
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-ink">{{ $user->name }}</p>
                            <p class="truncate text-xs text-stone">{{ $user->phone }}</p>
                        </div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="rounded-lg p-2 text-stone transition hover:bg-white hover:text-red-600" title="{{ __('navigation.log_out') }}" aria-label="{{ __('navigation.log_out') }}">
                                <svg class="h-[1.125rem] w-[1.125rem]" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                                </svg>
                            </button>
                        </form>
                    </div>
                </div>
            </aside>

            {{-- Main column --}}
            <div class="lg:pl-72">
                <header class="sticky top-0 z-30 border-b border-slate-200/80 bg-white/80 backdrop-blur-xl">
                    <div class="flex h-16 items-center gap-3 px-4 sm:px-6 lg:px-8">
                        <button type="button" @click="sidebarOpen = true" class="rounded-xl p-2 text-stone transition hover:bg-slate-100 hover:text-ink lg:hidden" aria-label="Open menu">
                            <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                            </svg>
                        </button>

                        <a href="{{ route('marketplace.index') }}" class="hidden items-center gap-2 rounded-xl px-3 py-2 text-sm font-medium text-stone transition hover:bg-slate-50 hover:text-ink sm:inline-flex">
                            <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35M19 11a8 8 0 1 1-16 0 8 8 0 0 1 16 0Z" />
                            </svg>
                            {{ __('marketplace.nav.browse') }}
                        </a>

                        <div class="flex-1"></div>

                        @if ($user->phone_verified_at)
                            <a href="{{ route('listings.create') }}" class="hidden items-center gap-2 rounded-xl bg-forest px-3.5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-forest-deep sm:inline-flex">
                                <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                </svg>
                                {{ __('navigation.create_listing') }}
                            </a>
                        @endif

                        <x-dropdown align="right" width="56">
                            <x-slot name="trigger">
                                <button type="button" class="inline-flex items-center gap-2 rounded-full py-1 pe-2 ps-1 text-sm font-medium text-ink transition hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-forest/30">
                                    <x-user-avatar :user="$user" size="sm" ring="ring-2 ring-slate-200" />
                                    <span class="hidden max-w-[8rem] truncate lg:inline">{{ $user->name }}</span>
                                    <svg class="h-4 w-4 text-stone" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                        <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                    </svg>
                                </button>
                            </x-slot>

                            <x-slot name="content">
                                <div class="mb-1.5 flex items-center gap-3 rounded-xl bg-slate-50 px-3 py-3">
                                    <x-user-avatar :user="$user" size="lg" ring="" />
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-ink">{{ $user->name }}</p>
                                        <p class="mt-0.5 truncate text-xs text-stone">{{ $user->phone }}</p>
                                    </div>
                                </div>
                                <x-dropdown-link :href="route('profile.edit')">{{ __('navigation.profile') }}</x-dropdown-link>
                                <x-dropdown-link :href="route('home')">{{ __('navigation.home') }}</x-dropdown-link>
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
                    </div>
                </header>

                @isset($header)
                    <div class="border-b border-slate-200/80 bg-white/60">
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
