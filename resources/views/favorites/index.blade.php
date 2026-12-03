<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-medium uppercase tracking-wider text-forest-soft">{{ __('favorites.eyebrow') }}</p>
                <h1 class="mt-1 font-display text-2xl font-bold leading-tight text-ink">{{ __('favorites.heading') }}</h1>
                <p class="mt-2 max-w-2xl text-sm leading-relaxed text-stone">{{ __('favorites.subheading') }}</p>
            </div>
            <a href="{{ route('marketplace.index') }}" class="inline-flex items-center justify-center rounded-xl bg-forest px-4 py-2.5 text-sm font-semibold text-white shadow-soft transition hover:bg-forest-deep">
                {{ __('favorites.browse') }}
            </a>
        </div>
    </x-slot>

    <div class="py-10 sm:py-12">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <x-auth-session-status class="mb-4" :status="session('status')" />

            @if (session('error'))
                <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-sm font-medium text-red-800" role="alert">
                    {{ session('error') }}
                </div>
            @endif

            @if ($favorites->isEmpty())
                <div class="rounded-panel border border-dashed border-forest/20 bg-white/80 p-8 text-center shadow-soft sm:p-14">
                    <svg class="mx-auto h-12 w-12 text-forest-soft/60" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.3" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
                    </svg>
                    <h2 class="mt-4 font-display text-xl font-bold text-ink">{{ __('favorites.empty_title') }}</h2>
                    <p class="mx-auto mt-2 max-w-xl text-sm leading-relaxed text-stone">{{ __('favorites.empty_body') }}</p>
                    <a href="{{ route('marketplace.index') }}" class="mt-5 inline-flex rounded-xl bg-forest px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-forest-deep">
                        {{ __('favorites.empty_cta') }}
                    </a>
                </div>
            @else
                <p class="mb-5 rounded-xl bg-mist px-4 py-2 text-sm font-semibold text-forest" aria-live="polite">
                    {{ trans_choice('favorites.count', $favorites->total(), ['count' => number_format($favorites->total())]) }}
                </p>

                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    @foreach ($favorites as $favorite)
                        @php($item = $favorite->item)

                        @continue($item === null)

                        <article class="flex h-full flex-col overflow-hidden rounded-panel border border-forest/10 bg-white/90 shadow-soft">
                            <a href="{{ route('items.show', ['item' => $item, 'slug' => $item->publicSlug()]) }}" class="group block focus:outline-none focus-visible:ring-2 focus-visible:ring-forest-soft/50">
                                <div class="relative overflow-hidden bg-fog">
                                    @if ($item->primaryImage?->url)
                                        <img
                                            src="{{ $item->primaryImage->url }}"
                                            alt="{{ $item->title }}"
                                            loading="lazy"
                                            class="aspect-[4/3] w-full object-cover transition duration-300 group-hover:scale-[1.02]"
                                        >
                                    @else
                                        <div class="flex aspect-[4/3] w-full items-center justify-center px-4 text-center text-sm text-stone">
                                            {{ __('marketplace.card.no_image') }}
                                        </div>
                                    @endif

                                    @if ($item->is_negotiable)
                                        <span class="absolute left-3 top-3 rounded-lg bg-forest/90 px-2.5 py-1 text-xs font-semibold text-white">
                                            {{ __('marketplace.card.negotiable') }}
                                        </span>
                                    @endif
                                </div>

                                <div class="p-4 sm:p-5">
                                    <h2 class="break-words font-display text-base font-bold leading-snug text-ink transition group-hover:text-forest">
                                        {{ $item->title }}
                                    </h2>

                                    <p class="mt-2 font-display text-xl font-extrabold text-forest">
                                        {{ number_format((float) $item->price, 2) }} <span class="text-sm font-bold">ETB</span>
                                    </p>
                                    <p class="mt-0.5 text-xs font-medium {{ $item->is_negotiable ? 'text-forest-soft' : 'text-stone' }}">
                                        {{ $item->is_negotiable ? __('marketplace.card.negotiable') : __('marketplace.card.fixed_price') }}
                                    </p>

                                    <div class="mt-3 flex flex-wrap items-center gap-2 text-xs font-semibold">
                                        <span class="rounded-lg bg-mist px-2.5 py-1 text-stone">{{ __('listings.condition.'.$item->condition->value) }}</span>
                                        <span class="rounded-lg bg-mist px-2.5 py-1 text-stone">{{ $item->area?->translatedName() }}</span>
                                    </div>
                                </div>
                            </a>

                            <form method="POST" action="{{ route('favorites.destroy', $item) }}" class="mt-auto border-t border-forest/10 p-4">
                                @csrf
                                @method('DELETE')

                                <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-forest/20 bg-white px-4 py-2.5 text-sm font-semibold text-forest transition hover:border-forest/40 hover:bg-mist focus:outline-none focus-visible:ring-2 focus-visible:ring-forest-soft/50">
                                    <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                        <path d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
                                    </svg>
                                    <span>{{ __('favorites.remove') }}</span>
                                </button>
                            </form>
                        </article>
                    @endforeach
                </div>

                <div class="mt-8">
                    {{ $favorites->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
