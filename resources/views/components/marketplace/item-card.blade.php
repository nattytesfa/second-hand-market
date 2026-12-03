@props(['item'])

@php
    $isFeatured = $item->isCurrentlyFeatured();
    $category = $item->category;
    $primaryCategory = $category?->parent ?? $category;
    $imageUrl = $item->primaryImage?->url;
    $isFavorited = auth()->check() && $item->isFavoritedBy(auth()->user());
@endphp

<article class="group relative flex h-full flex-col overflow-hidden rounded-panel border border-forest/10 bg-white/90 shadow-soft transition duration-200 hover:-translate-y-0.5 hover:border-forest/25 hover:shadow-panel">
    <a href="{{ route('items.show', ['item' => $item, 'slug' => $item->publicSlug()]) }}" class="block focus:outline-none focus-visible:ring-2 focus-visible:ring-forest-soft/50">
        <div class="relative overflow-hidden bg-fog">
            @if ($imageUrl)
                <img
                    src="{{ $imageUrl }}"
                    alt="{{ $item->title }}"
                    loading="lazy"
                    class="aspect-[4/3] w-full object-cover transition duration-300 group-hover:scale-[1.02]"
                >
            @else
                <div class="flex aspect-[4/3] w-full items-center justify-center px-4 text-center text-sm text-stone">
                    {{ __('marketplace.card.no_image') }}
                </div>
            @endif

            <div class="pointer-events-none absolute inset-x-3 top-3 flex flex-wrap items-start gap-2">
                @if ($isFeatured)
                    <span class="rounded-lg bg-saffron px-2.5 py-1 text-xs font-bold text-forest-deep shadow-soft">{{ __('marketplace.card.featured') }}</span>
                @endif
                @if ($item->is_negotiable)
                    <span class="rounded-lg bg-forest/90 px-2.5 py-1 text-xs font-semibold text-white">{{ __('marketplace.card.negotiable') }}</span>
                @endif
            </div>
        </div>

        <div class="flex flex-1 flex-col p-4 sm:p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-forest-soft">
                {{ $primaryCategory?->translatedName() }}
                @if ($primaryCategory && $category && $primaryCategory->id !== $category->id)
                    <span class="font-medium normal-case tracking-normal text-stone"> · {{ $category->translatedName() }}</span>
                @endif
            </p>

            <h3 class="mt-2 break-words font-display text-base font-bold leading-snug text-ink transition group-hover:text-forest">
                {{ $item->title }}
            </h3>

            <div class="mt-3">
                <p class="font-display text-xl font-extrabold text-forest">
                    {{ number_format((float) $item->price, 2) }} <span class="text-sm font-bold">ETB</span>
                </p>
                <p class="mt-0.5 text-xs font-medium {{ $item->is_negotiable ? 'text-forest-soft' : 'text-stone' }}">
                    {{ $item->is_negotiable ? __('marketplace.card.negotiable') : __('marketplace.card.fixed_price') }}
                </p>
            </div>

            <div class="mt-auto flex flex-wrap items-center gap-2 pt-4 text-xs font-semibold">
                <span class="rounded-lg bg-mist px-2.5 py-1 text-stone">{{ __('listings.condition.'.$item->condition->value) }}</span>
                <span class="rounded-lg bg-mist px-2.5 py-1 text-stone">{{ $item->area?->translatedName() }}</span>
            </div>

            <p class="mt-3 border-t border-forest/10 pt-3 text-xs text-stone">
                {{ __('marketplace.card.published') }} {{ $item->created_at?->translatedFormat('M j, Y') }}
            </p>
        </div>
    </a>

    @auth
        <form
            method="POST"
            action="{{ $isFavorited ? route('favorites.destroy', $item) : route('favorites.store', $item) }}"
            class="absolute right-3 top-3 z-10"
        >
            @csrf
            @if ($isFavorited)
                @method('DELETE')
            @endif

            <button
                type="submit"
                aria-pressed="{{ $isFavorited ? 'true' : 'false' }}"
                aria-label="{{ $isFavorited ? __('favorites.card.remove') : __('favorites.card.add') }}"
                title="{{ $isFavorited ? __('favorites.card.remove') : __('favorites.card.add') }}"
                @class([
                    'inline-flex h-10 w-10 items-center justify-center rounded-full border shadow-soft backdrop-blur transition focus:outline-none focus-visible:ring-2 focus-visible:ring-forest-soft/50',
                    'border-forest bg-forest text-white hover:bg-forest-deep' => $isFavorited,
                    'border-forest/15 bg-white/95 text-forest hover:bg-white' => ! $isFavorited,
                ])
            >
                <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="{{ $isFavorited ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
                </svg>
            </button>
        </form>
    @else
        <a
            href="{{ route('login') }}"
            class="absolute right-3 top-3 z-10 inline-flex h-10 w-10 items-center justify-center rounded-full border border-forest/15 bg-white/95 text-forest shadow-soft backdrop-blur transition hover:bg-white focus:outline-none focus-visible:ring-2 focus-visible:ring-forest-soft/50"
            aria-label="{{ __('favorites.card.login') }}"
            title="{{ __('favorites.card.login') }}"
        >
            <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
            </svg>
        </a>
    @endauth
</article>
