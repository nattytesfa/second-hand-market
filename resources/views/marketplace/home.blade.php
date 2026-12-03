<x-public-layout :title="$title" :meta-description="$metaDescription" :canonical="$canonical">
    <section class="relative isolate overflow-hidden border-b border-forest/10 bg-forest-deep">
        <div class="absolute inset-0 -z-10">
            <div class="absolute inset-0 bg-gradient-to-br from-forest-deep via-forest to-forest-soft"></div>
            <div class="absolute inset-0 pattern-weave opacity-20 mix-blend-soft-light"></div>
            <div class="absolute -right-24 -top-24 h-72 w-72 rounded-full bg-saffron/20 blur-3xl"></div>
        </div>

        <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 sm:py-20 lg:px-8">
            <p class="animate-fade-up text-xs font-bold uppercase tracking-[0.22em] text-saffron-bright sm:text-sm">
                {{ __('marketplace.home.eyebrow') }}
            </p>
            <h1 class="animate-fade-up delay-1 mt-4 max-w-3xl font-display text-3xl font-extrabold leading-tight tracking-tight text-white sm:text-5xl">
                {{ __('marketplace.home.heading') }}
            </h1>
            <p class="animate-fade-up delay-2 mt-4 max-w-2xl text-sm leading-relaxed text-white/80 sm:text-lg">
                {{ __('marketplace.home.subheading') }}
            </p>

            <form
                method="GET"
                action="{{ route('marketplace.index') }}"
                class="animate-fade-up delay-3 mt-8 max-w-4xl rounded-panel border border-white/15 bg-white/95 p-2 shadow-panel backdrop-blur sm:p-3"
                role="search"
                x-data="{ loading: false }"
                @submit="loading = true"
            >
                <div class="flex flex-col gap-2 sm:flex-row">
                    <label for="home-search" class="sr-only">{{ __('marketplace.search.label') }}</label>
                    <div class="relative flex-1">
                        <svg class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-stone" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                        </svg>
                        <input
                            id="home-search"
                            type="search"
                            name="q"
                            value="{{ request('q') }}"
                            maxlength="100"
                            minlength="2"
                            placeholder="{{ __('marketplace.search.placeholder') }}"
                            class="w-full rounded-xl border-forest/15 bg-white py-3 pl-10 pr-3 text-sm text-ink shadow-none focus:border-forest focus:ring-forest"
                        >
                    </div>

                    <label for="home-category" class="sr-only">{{ __('marketplace.filters.category') }}</label>
                    <select
                        id="home-category"
                        name="category"
                        class="rounded-xl border-forest/15 bg-white py-3 text-sm text-ink shadow-none focus:border-forest focus:ring-forest sm:w-56"
                    >
                        <option value="">{{ __('marketplace.filters.all_categories') }}</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) request('category') === (string) $category->id)>
                                {{ $category->translatedName() }}
                            </option>
                        @endforeach
                    </select>

                    <button
                        type="submit"
                        :disabled="loading"
                        class="inline-flex items-center justify-center rounded-xl bg-saffron px-6 py-3 text-sm font-bold text-forest-deep shadow-soft transition hover:bg-saffron-bright focus:outline-none focus-visible:ring-2 focus-visible:ring-forest/40 disabled:cursor-wait disabled:opacity-70"
                    >
                        <span x-show="! loading">{{ __('marketplace.search.submit') }}</span>
                        <span x-show="loading" x-cloak>{{ __('marketplace.search.loading') }}</span>
                    </button>
                </div>
            </form>

            <div class="animate-fade-up delay-4 mt-5 flex flex-wrap items-center gap-2 text-sm">
                <span class="text-white/60">{{ __('marketplace.home.popular') }}</span>
                @foreach ($categories->take(5) as $category)
                    <a
                        href="{{ route('marketplace.index', ['category' => $category->id]) }}"
                        class="rounded-full border border-white/20 bg-white/10 px-3 py-1.5 font-medium text-white/90 backdrop-blur-sm transition hover:bg-white/20 hover:text-white"
                    >
                        {{ $category->translatedName() }}
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-16 lg:px-8">
        <section aria-labelledby="categories-heading">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.2em] text-forest-soft">{{ __('marketplace.home.categories_eyebrow') }}</p>
                    <h2 id="categories-heading" class="mt-2 font-display text-2xl font-bold tracking-tight text-ink sm:text-3xl">{{ __('marketplace.home.categories_title') }}</h2>
                </div>
                <a href="{{ route('marketplace.index') }}" class="text-sm font-semibold text-forest transition hover:text-forest-deep">{{ __('marketplace.home.browse_all') }}</a>
            </div>

            @if ($categories->isEmpty())
                <p class="mt-6 rounded-panel border border-forest/10 bg-white/70 p-6 text-sm text-stone">{{ __('marketplace.home.no_categories') }}</p>
            @else
                <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
                    @foreach ($categories as $category)
                        <div class="rounded-panel border border-forest/10 bg-white/85 p-5 shadow-soft transition hover:border-forest/25">
                            <a href="{{ route('marketplace.index', ['category' => $category->id]) }}" class="font-display text-base font-bold text-ink transition hover:text-forest">
                                {{ $category->translatedName() }}
                            </a>
                            @if ($category->children->isNotEmpty())
                                <ul class="mt-3 space-y-1.5">
                                    @foreach ($category->children->take(4) as $child)
                                        <li>
                                            <a
                                                href="{{ route('marketplace.index', ['subcategory' => $child->id]) }}"
                                                class="text-xs font-medium text-stone transition hover:text-forest"
                                            >
                                                {{ $child->translatedName() }}
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        @if ($featuredItems->isNotEmpty())
            <section class="mt-14 sm:mt-20" aria-labelledby="featured-heading">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.2em] text-saffron">{{ __('marketplace.home.featured_eyebrow') }}</p>
                        <h2 id="featured-heading" class="mt-2 font-display text-2xl font-bold tracking-tight text-ink sm:text-3xl">{{ __('marketplace.home.featured_title') }}</h2>
                        <p class="mt-1 text-sm text-stone">{{ __('marketplace.home.featured_subtitle') }}</p>
                    </div>
                    <a href="{{ route('marketplace.index') }}" class="text-sm font-semibold text-forest transition hover:text-forest-deep">{{ __('marketplace.home.view_all') }}</a>
                </div>

                <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    @foreach ($featuredItems as $item)
                        <x-marketplace.item-card :item="$item" />
                    @endforeach
                </div>
            </section>
        @endif

        <section class="mt-14 sm:mt-20" aria-labelledby="latest-heading">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.2em] text-forest-soft">{{ __('marketplace.home.latest_eyebrow') }}</p>
                    <h2 id="latest-heading" class="mt-2 font-display text-2xl font-bold tracking-tight text-ink sm:text-3xl">{{ __('marketplace.home.latest_title') }}</h2>
                    <p class="mt-1 text-sm text-stone">{{ __('marketplace.home.latest_subtitle') }}</p>
                </div>
                <a href="{{ route('marketplace.index') }}" class="text-sm font-semibold text-forest transition hover:text-forest-deep">{{ __('marketplace.home.browse_all') }}</a>
            </div>

            @if ($latestItems->isEmpty())
                <div class="mt-6 rounded-panel border border-dashed border-forest/20 bg-white/70 p-8 text-center sm:p-12">
                    <h3 class="font-display text-lg font-bold text-ink">{{ __('marketplace.home.empty_title') }}</h3>
                    <p class="mx-auto mt-2 max-w-xl text-sm leading-relaxed text-stone">{{ __('marketplace.home.empty_body') }}</p>
                    @guest
                        <a href="{{ route('register') }}" class="mt-5 inline-flex rounded-xl bg-forest px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-forest-deep">{{ __('marketplace.home.empty_cta') }}</a>
                    @endguest
                </div>
            @else
                <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    @foreach ($latestItems as $item)
                        <x-marketplace.item-card :item="$item" />
                    @endforeach
                </div>
            @endif
        </section>

        @if ($recentItems->isNotEmpty())
            <section class="mt-14 sm:mt-20" aria-labelledby="recent-heading">
                <div class="rounded-panel border border-forest/10 bg-white/85 p-5 shadow-soft sm:p-7">
                    <div class="flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.2em] text-forest-soft">{{ __('marketplace.home.recent_eyebrow') }}</p>
                            <h2 id="recent-heading" class="mt-2 font-display text-xl font-bold tracking-tight text-ink sm:text-2xl">{{ __('marketplace.home.recent_title') }}</h2>
                        </div>
                        <a href="{{ route('marketplace.index', ['sort' => 'newest']) }}" class="text-sm font-semibold text-forest transition hover:text-forest-deep">{{ __('marketplace.home.view_all') }}</a>
                    </div>

                    <ul class="mt-5 divide-y divide-forest/10">
                        @foreach ($recentItems as $item)
                            <li>
                                <a
                                    href="{{ route('items.show', ['item' => $item, 'slug' => $item->publicSlug()]) }}"
                                    class="flex items-center gap-4 py-3 transition hover:opacity-80"
                                >
                                    @if ($item->primaryImage)
                                        <img src="{{ $item->primaryImage->url }}" alt="" loading="lazy" class="h-14 w-14 shrink-0 rounded-xl object-cover">
                                    @else
                                        <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-fog text-[10px] font-medium text-stone">{{ __('marketplace.card.no_image_short') }}</span>
                                    @endif
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate font-semibold text-ink">{{ $item->title }}</span>
                                        <span class="mt-0.5 block text-xs text-stone">{{ $item->category?->translatedName() }} · {{ $item->area?->translatedName() }}</span>
                                    </span>
                                    <span class="shrink-0 text-right">
                                        <span class="block font-display text-sm font-bold text-forest">{{ number_format((float) $item->price, 2) }} ETB</span>
                                        <span class="mt-0.5 block text-[11px] text-stone">{{ $item->created_at?->translatedFormat('M j, Y') }}</span>
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>
        @endif

        <section class="mt-14 overflow-hidden rounded-panel border border-forest/10 bg-forest p-8 text-white shadow-soft sm:mt-20 sm:p-10">
            <div class="flex flex-col items-start justify-between gap-5 sm:flex-row sm:items-center">
                <div>
                    <h2 class="font-display text-2xl font-bold tracking-tight">{{ __('marketplace.home.cta_title') }}</h2>
                    <p class="mt-2 max-w-xl text-sm leading-relaxed text-white/75">{{ __('marketplace.home.cta_body') }}</p>
                </div>
                <a href="{{ route('marketplace.index') }}" class="inline-flex shrink-0 rounded-xl bg-saffron px-5 py-3 text-sm font-bold text-forest-deep transition hover:bg-saffron-bright">
                    {{ __('marketplace.home.browse_all') }}
                </a>
            </div>
        </section>
    </div>
</x-public-layout>
