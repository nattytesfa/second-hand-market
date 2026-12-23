<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="{{ __('messages.tagline') }}">

        <title>{{ config('app.name', 'Adama Second-Hand Market') }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased text-ink surface-mist {{ app()->getLocale() === 'am' ? 'font-ethiopic' : '' }}">
        <div class="flex min-h-screen flex-col">
            <header class="sticky top-0 z-40 border-b border-slate-200/80 bg-white/85 backdrop-blur-xl">
                <div class="mx-auto flex h-16 max-w-shell items-center justify-between gap-4 px-4 sm:px-6 lg:h-[4.5rem] lg:px-8">
                    <a href="{{ route('home') }}" class="shrink-0">
                        <x-application-logo class="[&_span]:hidden sm:[&_span]:inline" />
                    </a>

                    <div class="flex items-center gap-2 sm:gap-4 animate-fade-in delay-1">
                        @guest
                            <x-locale-switcher />
                        @endguest

                        @if (Route::has('login'))
                            <nav class="flex items-center gap-2 sm:gap-3 text-sm">
                                @auth
                                    <a href="{{ route('dashboard') }}" class="btn-ghost !py-2">{{ __('navigation.dashboard') }}</a>
                                    <a href="{{ route('profile.edit') }}" class="inline-flex rounded-full transition hover:opacity-90 focus:outline-none focus-visible:ring-2 focus-visible:ring-forest/30" aria-label="{{ __('navigation.profile') }}">
                                        <x-user-avatar :user="auth()->user()" size="md" ring="ring-2 ring-slate-200" />
                                    </a>
                                @else
                                    <a href="{{ route('login') }}" class="btn-ghost hidden !py-2 sm:inline-flex">{{ __('login.submit') }}</a>
                                    @if (Route::has('register'))
                                        <a href="{{ route('register') }}" class="btn-primary !py-2">{{ __('registration.submit') }}</a>
                                    @endif
                                @endauth
                            </nav>
                        @endif
                    </div>
                </div>
            </header>

            <main class="flex-1">
                <section class="relative isolate overflow-hidden border-b border-slate-900/10 bg-ink">
                    <div class="absolute inset-0 -z-10">
                        <div class="absolute inset-0 pattern-weave opacity-30"></div>
                        <div class="absolute -left-32 top-0 h-80 w-80 rounded-full bg-forest/25 blur-3xl"></div>
                        <div class="absolute -right-24 -top-32 h-96 w-96 rounded-full bg-forest-soft/20 blur-3xl"></div>
                    </div>

                    <div class="mx-auto max-w-shell px-4 py-20 sm:px-6 sm:py-28 lg:px-8">
                        <div class="grid items-center gap-14 lg:grid-cols-[minmax(0,1.1fr)_minmax(0,0.9fr)]">
                            <div>
                                <p class="animate-fade-up eyebrow !text-blue-300">
                                    {{ config('app.name', 'Adama Second-Hand Market') }}
                                </p>
                                <h1 class="animate-fade-up delay-1 mt-5 max-w-2xl display-title text-4xl font-extrabold leading-[1.08] text-white sm:text-5xl lg:text-6xl">
                                    {{ __('messages.hero_headline') }}
                                </h1>
                                <p class="animate-fade-up delay-2 mt-6 max-w-xl text-base leading-relaxed text-slate-300 sm:text-lg">
                                    {{ __('messages.tagline') }}
                                </p>
                                <div class="animate-fade-up delay-3 mt-9 flex flex-wrap items-center gap-3">
                                    @auth
                                        <a href="{{ route('dashboard') }}" class="btn-primary !bg-white !px-6 !py-3.5 !text-forest hover:!bg-fog">{{ __('navigation.dashboard') }}</a>
                                    @else
                                        @if (Route::has('register'))
                                            <a href="{{ route('register') }}" class="btn-primary !bg-white !px-6 !py-3.5 !text-forest hover:!bg-fog">{{ __('messages.cta_join') }}</a>
                                        @endif
                                        <a href="{{ route('login') }}" class="btn-secondary !border-white/25 !bg-white/10 !px-6 !py-3.5 !text-white hover:!border-white/40 hover:!bg-white/20">{{ __('login.submit') }}</a>
                                    @endauth
                                </div>
                            </div>

                            <div class="animate-fade-in delay-2 relative">
                                <div class="relative aspect-[4/3] overflow-hidden rounded-panel border border-white/15 shadow-lift">
                                    <img
                                        src="https://images.unsplash.com/photo-1555529902-5261145633bf?auto=format&fit=crop&w=2400&q=80"
                                        alt=""
                                        class="animate-drift h-full w-full object-cover"
                                    >
                                    <div class="absolute inset-0 bg-gradient-to-t from-ink via-forest/50 to-forest/20"></div>
                                    <div class="absolute inset-0 pattern-weave opacity-25 mix-blend-soft-light"></div>
                                </div>
                                <div class="absolute -bottom-5 -left-5 hidden h-24 w-24 rounded-2xl border border-white/15 bg-white/5 backdrop-blur-sm sm:block"></div>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="surface-mist border-t border-slate-200/80">
                    <div class="mx-auto max-w-shell px-4 py-16 sm:px-6 sm:py-24 lg:px-8">
                        <div class="max-w-2xl">
                            <p class="eyebrow">{{ config('app.name', 'Adama Second-Hand Market') }}</p>
                            <h2 class="mt-3 display-title text-2xl sm:text-3xl">{{ __('messages.coming_title') }}</h2>
                            <p class="mt-3 text-base leading-relaxed text-stone sm:text-lg">{{ __('messages.setup_notice') }}</p>
                        </div>

                        <ul class="mt-12 grid gap-5 sm:grid-cols-3">
                            <li class="card card-hover card-pad">
                                <span class="font-display text-xs font-bold uppercase tracking-[0.18em] text-forest">01</span>
                                <h3 class="mt-3 font-display text-lg font-bold text-ink">{{ __('messages.step_browse') }}</h3>
                                <p class="mt-2 text-sm leading-relaxed text-stone">{{ __('messages.step_browse_body') }}</p>
                            </li>
                            <li class="card card-hover card-pad">
                                <span class="font-display text-xs font-bold uppercase tracking-[0.18em] text-forest">02</span>
                                <h3 class="mt-3 font-display text-lg font-bold text-ink">{{ __('messages.step_sell') }}</h3>
                                <p class="mt-2 text-sm leading-relaxed text-stone">{{ __('messages.step_sell_body') }}</p>
                            </li>
                            <li class="card card-hover card-pad">
                                <span class="font-display text-xs font-bold uppercase tracking-[0.18em] text-forest">03</span>
                                <h3 class="mt-3 font-display text-lg font-bold text-ink">{{ __('messages.step_connect') }}</h3>
                                <p class="mt-2 text-sm leading-relaxed text-stone">{{ __('messages.step_connect_body') }}</p>
                            </li>
                        </ul>
                    </div>
                </section>
            </main>

            <footer class="relative isolate overflow-hidden bg-ink text-slate-300">
                <div class="absolute inset-0 -z-10 pattern-weave opacity-20"></div>
                <div class="mx-auto flex max-w-shell flex-col items-center justify-between gap-3 px-4 py-10 text-sm sm:flex-row sm:px-6 lg:px-8">
                    <span class="font-display font-semibold text-white">{{ config('app.name', 'Adama Second-Hand Market') }}</span>
                    <p>&copy; {{ date('Y') }} · Adama, Ethiopia</p>
                </div>
            </footer>
        </div>
    </body>
</html>
