<x-public-layout :title="$title" :meta-description="$metaDescription" :canonical="$canonical">
    <section class="border-b border-slate-200/80 bg-white">
        <div class="mx-auto max-w-shell px-4 py-6 sm:px-6 lg:px-8">
            <h1 class="sr-only">{{ __('marketplace.home.heading') }}</h1>

            <form
                method="GET"
                action="{{ route('marketplace.index') }}"
                role="search"
                x-data="{ loading: false }"
                @submit="loading = true"
            >
                <div class="flex flex-col gap-2 sm:flex-row">
                    <label for="home-search" class="sr-only">{{ __('marketplace.search.label') }}</label>
                    <div class="relative min-w-0 flex-1">
                        <svg class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-stone-light" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                        </svg>
                        <input
                            id="home-search"
                            type="search"
                            name="q"
                            value="{{ request('q') }}"
                            maxlength="100"
                            placeholder="{{ __('marketplace.search.placeholder') }}"
                            class="input !py-3 !pl-11"
                        >
                    </div>

                    <label for="home-category" class="sr-only">{{ __('marketplace.filters.category') }}</label>
                    <select id="home-category" name="category" class="input !py-3 sm:w-56">
                        <option value="">{{ __('marketplace.filters.all_categories') }}</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) request('category') === (string) $category->id)>
                                {{ $category->translatedName() }}
                            </option>
                        @endforeach
                    </select>

                    <button type="submit" :disabled="loading" class="btn-primary !rounded-xl !px-6 !py-3 disabled:cursor-wait disabled:opacity-70">
                        <span x-show="! loading">{{ __('marketplace.search.submit') }}</span>
                        <span x-show="loading" x-cloak>{{ __('marketplace.search.loading') }}</span>
                    </button>
                </div>
            </form>
        </div>
    </section>

    <div class="mx-auto max-w-shell px-4 py-8 sm:px-6 sm:py-10 lg:px-8">
        @if ($featuredItems->isNotEmpty())
            <section aria-labelledby="featured-heading" class="mb-10">
                <div class="mb-5 flex items-end justify-between gap-3">
                    <h2 id="featured-heading" class="display-title text-xl sm:text-2xl">{{ __('marketplace.home.featured_title') }}</h2>
                    <a href="{{ route('marketplace.index') }}" class="text-sm font-semibold text-forest transition hover:text-forest-deep">{{ __('marketplace.home.view_all') }}</a>
                </div>

                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    @foreach ($featuredItems as $item)
                        <x-marketplace.item-card :item="$item" />
                    @endforeach
                </div>
            </section>
        @endif

        <section aria-labelledby="posted-heading">
            <div class="mb-5 flex items-end justify-between gap-3">
                <h2 id="posted-heading" class="display-title text-xl sm:text-2xl">{{ __('marketplace.home.posted_title') }}</h2>
                <a href="{{ route('marketplace.index') }}" class="text-sm font-semibold text-forest transition hover:text-forest-deep">{{ __('marketplace.home.browse_all') }}</a>
            </div>

            @if ($latestItems->isEmpty())
                <div class="rounded-panel border border-dashed border-slate-300 bg-white/70 px-6 py-16 text-center">
                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-stone ring-1 ring-inset ring-slate-200">
                        <svg class="h-7 w-7" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5 12 3.75 3.75 7.5m16.5 0L12 11.25m8.25-3.75v9L12 20.25m0 0L3.75 12.75m8.25 7.5v-9m0 0L3.75 7.5" />
                        </svg>
                    </div>
                    <h3 class="mt-5 display-title text-lg">{{ __('marketplace.home.empty_title') }}</h3>
                    <p class="mx-auto mt-2 max-w-xl text-sm leading-relaxed text-stone">{{ __('marketplace.home.empty_body') }}</p>
                    @guest
                        <a href="{{ route('register') }}" class="btn-primary mt-6">{{ __('marketplace.home.empty_cta') }}</a>
                    @endguest
                </div>
            @else
                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    @foreach ($latestItems as $item)
                        <x-marketplace.item-card :item="$item" />
                    @endforeach
                </div>
            @endif
        </section>
    </div>
</x-public-layout>
