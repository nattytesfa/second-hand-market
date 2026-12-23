@props(['item'])

@php
    $isFeatured = $item->isCurrentlyFeatured();
    $category = $item->category;
    $primaryCategory = $category?->parent ?? $category;
    $imageUrl = $item->primaryImage?->url;
    $isFavorited = auth()->check() && $item->isFavoritedBy(auth()->user());
    $detailUrl = route('items.show', ['item' => $item, 'slug' => $item->publicSlug()]);
@endphp

<article class="group relative flex h-full flex-col overflow-hidden rounded-panel border border-slate-200/80 bg-white shadow-soft transition duration-300 ease-out hover:-translate-y-1 hover:border-forest/25 hover:shadow-lift">
    <a href="{{ $detailUrl }}" class="flex h-full flex-col focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-forest/40">
        <div class="relative overflow-hidden bg-fog">
            @if ($imageUrl)
                <img
                    src="{{ $imageUrl }}"
                    alt="{{ $item->title }}"
                    loading="lazy"
                    class="aspect-[4/3] w-full object-cover transition duration-500 ease-out group-hover:scale-[1.05]"
                >
            @else
                <div class="flex aspect-[4/3] w-full flex-col items-center justify-center gap-2 bg-gradient-to-br from-fog to-mist text-stone">
                    <svg class="h-8 w-8 text-slate-300" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.4" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Zm10.5-11.25h.008v.008h-.008V8.25Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" />
                    </svg>
                    <span class="text-xs font-medium">{{ __('marketplace.card.no_image') }}</span>
                </div>
            @endif

            <div class="pointer-events-none absolute inset-x-0 top-0 h-20 bg-gradient-to-b from-ink/25 to-transparent" aria-hidden="true"></div>

            <div class="pointer-events-none absolute inset-x-3 top-3 flex flex-wrap items-start gap-1.5 pr-12">
                @if ($isFeatured)
                    <span class="badge bg-saffron text-ink shadow-soft">
                        <svg class="h-3 w-3" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M10.868 2.884c-.321-.772-1.415-.772-1.736 0l-1.83 4.401-4.753.381c-.833.067-1.171 1.107-.536 1.651l3.62 3.102-1.106 4.637c-.194.813.691 1.456 1.405 1.02L10 15.591l4.069 2.485c.713.436 1.598-.207 1.404-1.02l-1.106-4.637 3.62-3.102c.635-.544.297-1.584-.536-1.65l-4.752-.382-1.831-4.401Z" clip-rule="evenodd" />
                        </svg>
                        {{ __('marketplace.card.featured') }}
                    </span>
                @endif
                @if ($item->is_negotiable)
                    <span class="badge border border-white/50 bg-white/90 text-forest shadow-soft backdrop-blur-sm">{{ __('marketplace.card.negotiable') }}</span>
                @endif
            </div>
        </div>

        <div class="flex flex-1 flex-col p-4 sm:p-5">
            <p class="truncate text-[11px] font-bold uppercase tracking-[0.12em] text-forest">
                {{ $primaryCategory?->translatedName() }}
                @if ($primaryCategory && $category && $primaryCategory->id !== $category->id)
                    <span class="font-medium normal-case tracking-normal text-stone"> · {{ $category->translatedName() }}</span>
                @endif
            </p>

            <h3 class="mt-2 line-clamp-2 break-words font-display text-[15px] font-bold leading-snug text-ink transition group-hover:text-forest">
                {{ $item->title }}
            </h3>

            <div class="mt-3 flex flex-wrap items-baseline gap-x-1.5 gap-y-0.5">
                <span class="font-display text-[1.35rem] font-extrabold tracking-tight text-ink">{{ number_format((float) $item->price, 2) }}</span>
                <span class="text-xs font-bold text-stone">ETB</span>
            </div>
            <p class="mt-0.5 text-[11px] font-semibold {{ $item->is_negotiable ? 'text-forest' : 'text-stone-light' }}">
                {{ $item->is_negotiable ? __('marketplace.card.negotiable') : __('marketplace.card.fixed_price') }}
            </p>

            <div class="mt-auto flex flex-wrap items-center gap-1.5 pt-4">
                <span class="badge bg-fog text-stone">{{ __('listings.condition.'.$item->condition->value) }}</span>
                <span class="badge bg-fog text-stone">{{ $item->area?->translatedName() }}</span>
            </div>

            <div class="mt-3 flex items-center justify-between gap-2 border-t border-slate-100 pt-3 text-[11px] font-medium text-stone-light">
                <span>{{ __('marketplace.card.published') }} {{ $item->created_at?->translatedFormat('M j, Y') }}</span>
                <svg class="h-3.5 w-3.5 -translate-x-1 text-forest opacity-0 transition duration-200 group-hover:translate-x-0 group-hover:opacity-100" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                </svg>
            </div>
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
                    'inline-flex h-9 w-9 items-center justify-center rounded-full border shadow-soft backdrop-blur transition focus:outline-none focus-visible:ring-2 focus-visible:ring-forest-soft/50',
                    'border-forest bg-forest text-white hover:bg-forest-deep' => $isFavorited,
                    'border-slate-200 bg-white/95 text-forest hover:border-forest/30 hover:bg-white' => ! $isFavorited,
                ])
            >
                <svg class="h-[1.1rem] w-[1.1rem]" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="{{ $isFavorited ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
                </svg>
            </button>
        </form>
    @else
        <a
            href="{{ route('login') }}"
            class="absolute right-3 top-3 z-10 inline-flex h-9 w-9 items-center justify-center rounded-full border border-slate-200 bg-white/95 text-forest shadow-soft backdrop-blur transition hover:border-forest/30 hover:bg-white focus:outline-none focus-visible:ring-2 focus-visible:ring-forest-soft/50"
            aria-label="{{ __('favorites.card.login') }}"
            title="{{ __('favorites.card.login') }}"
        >
            <svg class="h-[1.1rem] w-[1.1rem]" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
            </svg>
        </a>
    @endauth
</article>
