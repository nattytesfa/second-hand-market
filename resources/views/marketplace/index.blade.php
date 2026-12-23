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
    $activeFilterCount = collect([
        $filters['q'] !== null,
        $filters['category'] !== null,
        $filters['subcategory'] !== null,
        $filters['condition'] !== [],
        $filters['area'] !== null,
        $filters['price_min'] !== null,
        $filters['price_max'] !== null,
        $filters['negotiable'] !== null,
    ])->filter()->count();
    $labelClass = 'mb-1.5 block text-[11px] font-bold uppercase tracking-[0.12em] text-stone';

    $filterParams = function (array $overrides = []) use ($filters): array {
        $params = array_filter([
            'q' => $filters['q'],
            'category' => $filters['category'],
            'subcategory' => $filters['subcategory'],
            'condition' => count($filters['condition']) === 1 ? $filters['condition'][0] : null,
            'area' => $filters['area'],
            'price_min' => $filters['price_min'],
            'price_max' => $filters['price_max'],
            'negotiable' => $filters['negotiable'] === null ? null : ($filters['negotiable'] ? '1' : '0'),
            'sort' => $filters['sort'] !== 'newest' ? $filters['sort'] : null,
        ], static fn ($value) => $value !== null && $value !== '');

        foreach ($overrides as $key => $value) {
            if ($value === null || $value === '') {
                unset($params[$key]);
            } else {
                $params[$key] = $value;
            }
        }

        if (! array_key_exists('category', $params)) {
            unset($params['subcategory']);
        }

        return $params;
    };

    $selectedCategory = $categories->firstWhere('id', $filters['category']);
    $selectedSubcategory = $subcategories->firstWhere('id', $filters['subcategory']);
    $selectedArea = $areas->firstWhere('id', $filters['area']);
    $activeFilters = collect([
        $filters['q'] !== null ? ['label' => __('marketplace.search.label'), 'value' => $filters['q'], 'url' => route('marketplace.index', $filterParams(['q' => null]))] : null,
        $selectedCategory ? ['label' => __('marketplace.filters.category'), 'value' => $selectedCategory->translatedName(), 'url' => route('marketplace.index', $filterParams(['category' => null, 'subcategory' => null]))] : null,
        $selectedSubcategory ? ['label' => __('marketplace.filters.subcategory'), 'value' => $selectedSubcategory->translatedName(), 'url' => route('marketplace.index', $filterParams(['subcategory' => null]))] : null,
        $selectedArea ? ['label' => __('marketplace.filters.area'), 'value' => $selectedArea->translatedName(), 'url' => route('marketplace.index', $filterParams(['area' => null]))] : null,
        $selectedCondition !== '' ? ['label' => __('marketplace.filters.condition'), 'value' => __('listings.condition.'.$selectedCondition), 'url' => route('marketplace.index', $filterParams(['condition' => null]))] : null,
        $filters['price_min'] !== null ? ['label' => __('marketplace.filters.min_price'), 'value' => number_format((float) $filters['price_min'], 0), 'url' => route('marketplace.index', $filterParams(['price_min' => null]))] : null,
        $filters['price_max'] !== null ? ['label' => __('marketplace.filters.max_price'), 'value' => number_format((float) $filters['price_max'], 0), 'url' => route('marketplace.index', $filterParams(['price_max' => null]))] : null,
        $filters['negotiable'] !== null ? ['label' => __('marketplace.filters.price_type'), 'value' => $filters['negotiable'] ? __('marketplace.filters.negotiable_only') : __('marketplace.filters.fixed_only'), 'url' => route('marketplace.index', $filterParams(['negotiable' => null]))] : null,
    ])->filter()->values();
@endphp

<x-public-layout :title="$title" :meta-description="$metaDescription" :canonical="$canonical">
    <section class="border-b border-slate-200/80 bg-white">
        <div class="mx-auto max-w-shell px-4 pb-8 pt-6 sm:px-6 lg:px-8">
            <nav class="flex items-center gap-2 text-sm text-stone" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="font-medium transition hover:text-ink">{{ __('marketplace.nav.home') }}</a>
                <svg class="h-3.5 w-3.5 text-stone-light" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                </svg>
                <span class="font-medium text-ink" aria-current="page">{{ __('marketplace.nav.browse') }}</span>
            </nav>

            <div class="mt-5 max-w-2xl">
                <p class="eyebrow">{{ __('marketplace.nav.browse') }}</p>
                <h1 class="mt-2 display-title text-3xl font-extrabold sm:text-4xl">
                    @if ($filters['q'])
                        {{ __('marketplace.index.search_heading', ['term' => $filters['q']]) }}
                    @else
                        {{ __('marketplace.index.heading') }}
                    @endif
                </h1>
                <p class="mt-2 text-sm leading-relaxed text-stone">
                    {{ $filters['q'] ? __('marketplace.index.search_subheading') : __('marketplace.index.subheading') }}
                </p>
            </div>
        </div>
    </section>

    <div class="mx-auto max-w-shell px-4 py-8 sm:px-6 lg:px-8">
        @if ($errors->any())
            <div class="mb-6 rounded-panel border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <div x-data="{ filtersOpen: {{ ($activeFilterCount > 0 || request()->query() !== []) ? 'true' : 'false' }}, loading: false }" class="mb-7">
            <form
                id="listing-filters"
                method="GET"
                action="{{ route('marketplace.index') }}"
                class="overflow-hidden rounded-panel border border-slate-200/80 bg-white shadow-soft"
                role="search"
                @submit="loading = true; filtersOpen = true"
            >
                <div class="p-4 sm:p-5">
                    <div class="flex flex-col gap-2 sm:flex-row">
                        <div class="relative min-w-0 flex-1">
                            <label for="listing-search" class="sr-only">{{ __('marketplace.search.label') }}</label>
                            <svg class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-stone-light" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                            </svg>
                            <input
                                id="listing-search"
                                type="search"
                                name="q"
                                value="{{ $filters['q'] }}"
                                maxlength="100"
                                placeholder="{{ __('marketplace.search.placeholder') }}"
                                class="input !py-3 !pl-11"
                            >
                        </div>

                        <div class="sm:w-56">
                            <label for="filter-category" class="sr-only">{{ __('marketplace.filters.category') }}</label>
                            <select id="filter-category" name="category" class="input !py-3">
                                <option value="">{{ __('marketplace.filters.all_categories') }}</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" @selected($filters['category'] === $category->id)>
                                        {{ $category->translatedName() }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <button type="submit" :disabled="loading" @click="filtersOpen = true" class="btn-primary !rounded-xl !px-6 !py-3 disabled:cursor-wait disabled:opacity-70">
                            <span x-show="! loading">{{ __('marketplace.search.submit') }}</span>
                            <span x-show="loading" x-cloak>{{ __('marketplace.search.loading') }}</span>
                        </button>
                    </div>

                    <div class="mt-3 flex items-center justify-between gap-3">
                        <button
                            type="button"
                            @click="filtersOpen = ! filtersOpen"
                            :aria-expanded="filtersOpen"
                            aria-controls="listing-filter-panel"
                            class="inline-flex items-center gap-2 text-sm font-semibold text-forest transition hover:text-forest-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-forest/30"
                        >
                            <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6.75h9m-9 5.25h9m-9 5.25h9M3.75 6.75h2.5m-2.5 5.25h2.5m-2.5 5.25h2.5" />
                            </svg>
                            <span x-text="filtersOpen ? '{{ __('marketplace.filters.hide') ?? 'Hide filters' }}' : '{{ __('marketplace.filters.toggle') }}'"></span>
                            @if ($activeFilterCount > 0)
                                <span class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-forest px-1.5 text-[11px] font-bold text-white">{{ $activeFilterCount }}</span>
                            @endif
                        </button>

                        @if ($hasFilters)
                            <a href="{{ route('marketplace.index') }}" class="text-sm font-medium text-stone transition hover:text-ink">{{ __('marketplace.filters.reset') }}</a>
                        @endif
                    </div>
                </div>

                <div
                    id="listing-filter-panel"
                    x-show="filtersOpen"
                    x-cloak
                    x-transition
                    class="border-t border-slate-100"
                >
                    <div class="grid gap-4 p-4 sm:grid-cols-2 sm:p-5 lg:grid-cols-3 xl:grid-cols-4">
                        <div>
                            <label for="filter-area" class="{{ $labelClass }}">{{ __('marketplace.filters.area') }}</label>
                            <select id="filter-area" name="area" class="input">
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

                        <div>
                            <label for="filter-subcategory" class="{{ $labelClass }}">{{ __('marketplace.filters.subcategory') }}</label>
                            <select id="filter-subcategory" name="subcategory" class="input">
                                <option value="">{{ __('marketplace.filters.all_subcategories') }}</option>
                                @foreach ($subcategories as $subcategory)
                                    <option value="{{ $subcategory->id }}" @selected($filters['subcategory'] === $subcategory->id)>
                                        {{ $categories->firstWhere('id', $subcategory->parent_id)?->translatedName() }} · {{ $subcategory->translatedName() }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="filter-condition" class="{{ $labelClass }}">{{ __('marketplace.filters.condition') }}</label>
                            <select id="filter-condition" name="condition" class="input">
                                <option value="">{{ __('marketplace.filters.all_conditions') }}</option>
                                @foreach ($conditions as $condition)
                                    <option value="{{ $condition->value }}" @selected($selectedCondition === $condition->value)>
                                        {{ __('listings.condition.'.$condition->value) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="filter-price-min" class="{{ $labelClass }}">{{ __('marketplace.filters.min_price') }}</label>
                            <input
                                id="filter-price-min"
                                type="number"
                                name="price_min"
                                value="{{ $filters['price_min'] }}"
                                min="0"
                                step="0.01"
                                inputmode="decimal"
                                placeholder="0"
                                class="input"
                            >
                        </div>

                        <div>
                            <label for="filter-price-max" class="{{ $labelClass }}">{{ __('marketplace.filters.max_price') }}</label>
                            <input
                                id="filter-price-max"
                                type="number"
                                name="price_max"
                                value="{{ $filters['price_max'] }}"
                                min="0"
                                step="0.01"
                                inputmode="decimal"
                                placeholder="{{ __('marketplace.filters.any') }}"
                                class="input"
                            >
                        </div>

                        <div>
                            <label for="filter-negotiable" class="{{ $labelClass }}">{{ __('marketplace.filters.price_type') }}</label>
                            <select id="filter-negotiable" name="negotiable" class="input">
                                <option value="">{{ __('marketplace.filters.all_prices') }}</option>
                                <option value="1" @selected($filters['negotiable'] === true)>{{ __('marketplace.filters.negotiable_only') }}</option>
                                <option value="0" @selected($filters['negotiable'] === false)>{{ __('marketplace.filters.fixed_only') }}</option>
                            </select>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 bg-slate-50/70 px-4 py-3 sm:px-5">
                        <p class="text-xs font-medium text-stone">
                            {{ __('marketplace.index.subheading') }}
                        </p>
                        <div class="flex items-center gap-2">
                            @if ($hasFilters)
                                <a href="{{ route('marketplace.index') }}" class="btn-ghost !px-3 !py-2 text-xs">{{ __('marketplace.filters.reset') }}</a>
                            @endif
                            <button type="submit" :disabled="loading" class="btn-secondary !px-4 !py-2 text-xs">
                                {{ __('marketplace.filters.apply') }}
                            </button>
                        </div>
                    </div>
                </div>
            </form>

            @if ($activeFilters->isNotEmpty())
                <div class="mt-3 flex flex-wrap items-center gap-2">
                    <span class="text-xs font-semibold uppercase tracking-[0.08em] text-stone">{{ __('marketplace.filters.active') ?? 'Active filters' }}:</span>
                    @foreach ($activeFilters as $chip)
                        <a href="{{ $chip['url'] }}" class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-ink shadow-sm transition hover:border-slate-300 hover:bg-slate-50">
                            <span class="text-stone">{{ $chip['label'] }}:</span>
                            <span>{{ $chip['value'] }}</span>
                            <svg class="h-3.5 w-3.5 text-stone-light" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                            </svg>
                        </a>
                    @endforeach
                    <a href="{{ route('marketplace.index') }}" class="inline-flex items-center rounded-full px-2.5 py-1.5 text-xs font-semibold text-forest transition hover:bg-forest/5 hover:text-forest-deep">
                        {{ __('marketplace.filters.reset') }}
                    </a>
                </div>
            @endif
        </div>

        @if ($items->isEmpty())
            <div class="rounded-panel border border-dashed border-slate-300 bg-white/70 px-6 py-16 text-center">
                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-stone ring-1 ring-inset ring-slate-200">
                    <svg class="h-7 w-7" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                    </svg>
                </div>
                <h2 class="mt-5 display-title text-xl">{{ __('marketplace.results.empty_title') }}</h2>
                <p class="mx-auto mt-2 max-w-xl text-sm leading-relaxed text-stone">{{ __('marketplace.results.empty_body') }}</p>
                <div class="mt-6 flex flex-wrap items-center justify-center gap-2">
                    @if ($hasFilters)
                        <a href="{{ route('marketplace.index') }}" class="btn-primary">{{ __('marketplace.results.clear_filters') }}</a>
                    @endif
                    <a href="{{ route('home') }}" class="btn-secondary">{{ __('marketplace.nav.home') }}</a>
                </div>
            </div>
        @else
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm font-semibold text-ink" aria-live="polite">
                    {{ trans_choice('marketplace.results.count', $items->total(), ['count' => number_format($items->total())]) }}
                </p>

                <div class="flex items-center gap-2">
                    <label for="filter-sort" class="text-[11px] font-bold uppercase tracking-[0.12em] text-stone">{{ __('marketplace.filters.sort') }}</label>
                    <select
                        id="filter-sort"
                        name="sort"
                        form="listing-filters"
                        onchange="if (this.form) { this.form.requestSubmit(); }"
                        class="input !w-auto min-w-[11rem] !py-2"
                    >
                        <option value="newest" @selected($filters['sort'] === 'newest')>{{ __('marketplace.filters.sort_newest') }}</option>
                        <option value="price_asc" @selected($filters['sort'] === 'price_asc')>{{ __('marketplace.filters.sort_price_asc') }}</option>
                        <option value="price_desc" @selected($filters['sort'] === 'price_desc')>{{ __('marketplace.filters.sort_price_desc') }}</option>
                    </select>
                </div>
            </div>

            <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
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
