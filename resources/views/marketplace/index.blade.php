@php
    $subcategories = $categories->flatMap(fn ($category) => $category->children);
    $areaGroups = $areas->groupBy(fn ($area) => $area->type->value);
    $hasFilters = $filters['q'] !== null
        || $filters['category'] !== null
        || $filters['subcategory'] !== null
        || $filters['condition'] !== []
        || $filters['area'] !== null
        || $filters['price_min'] !== null
        || $filters['price_max'] !== null
        || $filters['negotiable'] !== null;
    $selectedCondition = count($filters['condition']) === 1 ? $filters['condition'][0] : '';
@endphp

<x-public-layout :title="$title" :meta-description="$metaDescription" :canonical="$canonical">
    <div class="border-b border-forest/10 bg-white/70">
        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-10 lg:px-8">
            <nav class="text-sm text-stone" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="font-medium transition hover:text-ink">{{ __('marketplace.nav.home') }}</a>
                <span class="mx-2 text-stone/60">/</span>
                <span class="text-ink">{{ __('marketplace.nav.browse') }}</span>
            </nav>

            <div class="mt-4 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 class="font-display text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">
                        @if ($filters['q'])
                            {{ __('marketplace.index.search_heading', ['term' => $filters['q']]) }}
                        @else
                            {{ __('marketplace.index.heading') }}
                        @endif
                    </h1>
                    <p class="mt-2 max-w-2xl text-sm leading-relaxed text-stone">
                        {{ $filters['q'] ? __('marketplace.index.search_subheading') : __('marketplace.index.subheading') }}
                    </p>
                </div>
                <p class="rounded-xl bg-mist px-4 py-2 text-sm font-semibold text-forest" aria-live="polite">
                    {{ trans_choice('marketplace.results.count', $items->total(), ['count' => number_format($items->total())]) }}
                </p>
            </div>
        </div>
    </div>

    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-10 lg:px-8">
        @if ($errors->any())
            <div class="mb-6 rounded-panel border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form
            method="GET"
            action="{{ route('marketplace.index') }}"
            class="rounded-panel border border-forest/10 bg-white/90 p-4 shadow-soft sm:p-6"
            role="search"
            x-data="{ loading: false }"
            @submit="loading = true"
        >
            <div class="grid gap-4 lg:grid-cols-12">
                <div class="lg:col-span-6">
                    <label for="listing-search" class="block text-xs font-semibold uppercase tracking-wider text-stone">{{ __('marketplace.search.label') }}</label>
                    <div class="relative mt-1.5">
                        <svg class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-stone" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                        </svg>
                        <input
                            id="listing-search"
                            type="search"
                            name="q"
                            value="{{ $filters['q'] }}"
                            minlength="2"
                            maxlength="100"
                            placeholder="{{ __('marketplace.search.placeholder') }}"
                            class="w-full rounded-xl border-forest/15 bg-white py-2.5 pl-10 pr-3 text-sm text-ink focus:border-forest focus:ring-forest"
                        >
                    </div>
                </div>

                <div class="lg:col-span-3">
                    <label for="filter-category" class="block text-xs font-semibold uppercase tracking-wider text-stone">{{ __('marketplace.filters.category') }}</label>
                    <select id="filter-category" name="category" class="mt-1.5 w-full rounded-xl border-forest/15 bg-white py-2.5 text-sm text-ink focus:border-forest focus:ring-forest">
                        <option value="">{{ __('marketplace.filters.all_categories') }}</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected($filters['category'] === $category->id)>
                                {{ $category->translatedName() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-3">
                    <label for="filter-subcategory" class="block text-xs font-semibold uppercase tracking-wider text-stone">{{ __('marketplace.filters.subcategory') }}</label>
                    <select id="filter-subcategory" name="subcategory" class="mt-1.5 w-full rounded-xl border-forest/15 bg-white py-2.5 text-sm text-ink focus:border-forest focus:ring-forest">
                        <option value="">{{ __('marketplace.filters.all_subcategories') }}</option>
                        @foreach ($subcategories as $subcategory)
                            <option value="{{ $subcategory->id }}" @selected($filters['subcategory'] === $subcategory->id)>
                                {{ $categories->firstWhere('id', $subcategory->parent_id)?->translatedName() }} · {{ $subcategory->translatedName() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-4">
                    <label for="filter-area" class="block text-xs font-semibold uppercase tracking-wider text-stone">{{ __('marketplace.filters.area') }}</label>
                    <select id="filter-area" name="area" class="mt-1.5 w-full rounded-xl border-forest/15 bg-white py-2.5 text-sm text-ink focus:border-forest focus:ring-forest">
                        <option value="">{{ __('marketplace.filters.all_areas') }}</option>
                        @foreach ($areaGroups as $type => $group)
                            <optgroup label="{{ __('marketplace.filters.area_types.'.$type) }}">
                                @foreach ($group as $area)
                                    <option value="{{ $area->id }}" @selected($filters['area'] === $area->id)>
                                        {{ $area->translatedName() }}@if ($area->parent) — {{ $area->parent->translatedName() }}@endif
                                    </option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3 lg:col-span-4">
                    <div>
                        <label for="filter-price-min" class="block text-xs font-semibold uppercase tracking-wider text-stone">{{ __('marketplace.filters.min_price') }}</label>
                        <input
                            id="filter-price-min"
                            type="number"
                            name="price_min"
                            value="{{ $filters['price_min'] }}"
                            min="0"
                            step="0.01"
                            inputmode="decimal"
                            placeholder="0"
                            class="mt-1.5 w-full rounded-xl border-forest/15 bg-white py-2.5 text-sm text-ink focus:border-forest focus:ring-forest"
                        >
                    </div>
                    <div>
                        <label for="filter-price-max" class="block text-xs font-semibold uppercase tracking-wider text-stone">{{ __('marketplace.filters.max_price') }}</label>
                        <input
                            id="filter-price-max"
                            type="number"
                            name="price_max"
                            value="{{ $filters['price_max'] }}"
                            min="0"
                            step="0.01"
                            inputmode="decimal"
                            placeholder="{{ __('marketplace.filters.any') }}"
                            class="mt-1.5 w-full rounded-xl border-forest/15 bg-white py-2.5 text-sm text-ink focus:border-forest focus:ring-forest"
                        >
                    </div>
                </div>

                <div class="lg:col-span-2">
                    <label for="filter-condition" class="block text-xs font-semibold uppercase tracking-wider text-stone">{{ __('marketplace.filters.condition') }}</label>
                    <select id="filter-condition" name="condition" class="mt-1.5 w-full rounded-xl border-forest/15 bg-white py-2.5 text-sm text-ink focus:border-forest focus:ring-forest">
                        <option value="">{{ __('marketplace.filters.all_conditions') }}</option>
                        @foreach ($conditions as $condition)
                            <option value="{{ $condition->value }}" @selected($selectedCondition === $condition->value)>
                                {{ __('listings.condition.'.$condition->value) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-2">
                    <label for="filter-negotiable" class="block text-xs font-semibold uppercase tracking-wider text-stone">{{ __('marketplace.filters.price_type') }}</label>
                    <select id="filter-negotiable" name="negotiable" class="mt-1.5 w-full rounded-xl border-forest/15 bg-white py-2.5 text-sm text-ink focus:border-forest focus:ring-forest">
                        <option value="">{{ __('marketplace.filters.all_prices') }}</option>
                        <option value="1" @selected($filters['negotiable'] === true)>{{ __('marketplace.filters.negotiable_only') }}</option>
                        <option value="0" @selected($filters['negotiable'] === false)>{{ __('marketplace.filters.fixed_only') }}</option>
                    </select>
                </div>

                <div class="lg:col-span-3">
                    <label for="filter-sort" class="block text-xs font-semibold uppercase tracking-wider text-stone">{{ __('marketplace.filters.sort') }}</label>
                    <select id="filter-sort" name="sort" class="mt-1.5 w-full rounded-xl border-forest/15 bg-white py-2.5 text-sm text-ink focus:border-forest focus:ring-forest">
                        <option value="newest" @selected($filters['sort'] === 'newest')>{{ __('marketplace.filters.sort_newest') }}</option>
                        <option value="price_asc" @selected($filters['sort'] === 'price_asc')>{{ __('marketplace.filters.sort_price_asc') }}</option>
                        <option value="price_desc" @selected($filters['sort'] === 'price_desc')>{{ __('marketplace.filters.sort_price_desc') }}</option>
                    </select>
                </div>

                <div class="flex flex-wrap items-end gap-2 lg:col-span-9">
                    <button
                        type="submit"
                        :disabled="loading"
                        class="inline-flex items-center justify-center rounded-xl bg-forest px-5 py-2.5 text-sm font-semibold text-white shadow-soft transition hover:bg-forest-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-forest-soft/50 disabled:cursor-wait disabled:opacity-70"
                    >
                        <span x-show="! loading">{{ __('marketplace.filters.apply') }}</span>
                        <span x-show="loading" x-cloak>{{ __('marketplace.search.loading') }}</span>
                    </button>

                    @if ($hasFilters)
                        <a href="{{ route('marketplace.index') }}" class="inline-flex items-center justify-center rounded-xl border border-forest/15 bg-white px-5 py-2.5 text-sm font-semibold text-stone transition hover:border-forest/30 hover:text-ink">
                            {{ __('marketplace.filters.reset') }}
                        </a>
                    @endif
                </div>
            </div>
        </form>

        @if ($items->isEmpty())
            <div class="mt-8 rounded-panel border border-dashed border-forest/20 bg-white/75 p-8 text-center sm:p-14">
                <svg class="mx-auto h-12 w-12 text-forest-soft/60" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.3" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                </svg>
                <h2 class="mt-4 font-display text-xl font-bold text-ink">{{ __('marketplace.results.empty_title') }}</h2>
                <p class="mx-auto mt-2 max-w-xl text-sm leading-relaxed text-stone">{{ __('marketplace.results.empty_body') }}</p>
                @if ($hasFilters)
                    <a href="{{ route('marketplace.index') }}" class="mt-5 inline-flex rounded-xl bg-forest px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-forest-deep">
                        {{ __('marketplace.results.clear_filters') }}
                    </a>
                @endif
            </div>
        @else
            <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                @foreach ($items as $item)
                    <x-marketplace.item-card :item="$item" />
                @endforeach
            </div>

            <div class="mt-10">
                {{ $items->links() }}
            </div>
        @endif
    </div>
</x-public-layout>
