<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="eyebrow">{{ __('favorites.eyebrow') }}</p>
                <h1 class="display-title mt-1.5 text-2xl leading-tight sm:text-[1.75rem]">{{ __('favorites.heading') }}</h1>
                <p class="mt-1.5 max-w-2xl text-sm leading-relaxed text-stone">{{ __('favorites.subheading') }}</p>
            </div>
            <a href="{{ route('marketplace.index') }}" class="btn-primary">
                {{ __('favorites.browse') }}
            </a>
        </div>
    </x-slot>

    <div class="space-y-5">
        <x-auth-session-status :status="session('status')" />

        @if (session('error'))
            <div class="rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-sm font-medium text-red-800" role="alert">
                {{ session('error') }}
            </div>
        @endif

        @if ($favorites->isEmpty())
            <div class="animate-fade-up rounded-panel border border-dashed border-slate-300 bg-white/80 p-8 text-center shadow-soft sm:p-14">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-fog text-rose-400">
                    <svg class="h-7 w-7" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.4" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
                    </svg>
                </span>
                <h2 class="mt-4 font-display text-xl font-bold text-ink">{{ __('favorites.empty_title') }}</h2>
                <p class="mx-auto mt-2 max-w-xl text-sm leading-relaxed text-stone">{{ __('favorites.empty_body') }}</p>
                <a href="{{ route('marketplace.index') }}" class="btn-primary mt-5">{{ __('favorites.empty_cta') }}</a>
            </div>
        @else
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200/80 bg-white px-4 py-3 shadow-soft sm:px-5">
                <p class="text-sm font-semibold text-forest" aria-live="polite">
                    {{ trans_choice('favorites.count', $favorites->total(), ['count' => number_format($favorites->total())]) }}
                </p>
                <a href="{{ route('marketplace.index') }}" class="text-xs font-semibold text-forest transition hover:text-forest-deep">{{ __('favorites.browse') }}</a>
            </div>

            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                @foreach ($favorites as $favorite)
                    @php($item = $favorite->item)

                    @continue($item === null)

                    <div class="flex h-full flex-col">
                        <div class="flex-1">
                            <x-marketplace.item-card :item="$item" />
                        </div>

                        <form method="POST" action="{{ route('favorites.destroy', $item) }}" class="mt-2.5">
                            @csrf
                            @method('DELETE')

                            <button type="submit" class="btn-secondary w-full px-3 py-2 text-xs">
                                <svg class="h-4 w-4 text-rose-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                    <path d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
                                </svg>
                                {{ __('favorites.remove') }}
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>

            <div class="pt-2">
                {{ $favorites->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
