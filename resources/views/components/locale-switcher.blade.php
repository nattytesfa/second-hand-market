@props(['variant' => 'default'])

@php
    $locales = config('app.supported_locales', ['en', 'am', 'om']);
    $current = app()->getLocale();
    $isHero = $variant === 'hero';

    $selectClasses = $isHero
        ? 'cursor-pointer appearance-none rounded-full border border-white/20 bg-white/10 py-1.5 pl-8 pr-8 text-xs font-semibold text-white backdrop-blur-sm transition hover:bg-white/15 focus:outline-none focus-visible:ring-2 focus-visible:ring-white/40'
        : 'cursor-pointer appearance-none rounded-xl border border-slate-200/80 bg-white/80 py-2 pl-8 pr-8 text-xs font-semibold text-ink shadow-sm backdrop-blur-sm transition hover:border-slate-300 focus:border-forest-soft focus:outline-none focus:ring-2 focus:ring-forest/15';

    $iconClasses = $isHero
        ? 'pointer-events-none absolute left-2.5 top-1/2 h-4 w-4 -translate-y-1/2 text-white/70'
        : 'pointer-events-none absolute left-2.5 top-1/2 h-4 w-4 -translate-y-1/2 text-stone';

    $chevronClasses = $isHero
        ? 'pointer-events-none absolute right-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-white/70'
        : 'pointer-events-none absolute right-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-stone';
@endphp

<form method="POST" action="{{ route('locale.update') }}" class="relative inline-flex" aria-label="{{ __('navigation.language') }}">
    @csrf

    <svg class="{{ $iconClasses }}" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Zm0 0c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3 7.5 7.03 7.5 12s2.015 9 4.5 9Zm-8.25-9h16.5" />
    </svg>

    <select
        name="locale"
        onchange="this.form.submit()"
        class="{{ $selectClasses }}"
        aria-label="{{ __('navigation.language') }}"
    >
        @foreach ($locales as $code)
            <option value="{{ $code }}" @selected($current === $code) class="bg-white text-ink">
                {{ __('locales.'.$code) }}
            </option>
        @endforeach
    </select>

    <svg class="{{ $chevronClasses }}" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
    </svg>

    <noscript>
        <button type="submit" class="sr-only">{{ __('navigation.language') }}</button>
    </noscript>
</form>
