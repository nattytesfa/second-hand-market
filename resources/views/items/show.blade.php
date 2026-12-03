@php
    $seller = $item->user;
    $imageUrls = $item->images->map(fn ($image) => $image->url)->values();
    $primaryCategory = $item->category?->parent;
    $leafCategory = $item->category;
    $isFavorited = auth()->check() && $item->isFavoritedBy(auth()->user());
    $isOwner = auth()->check() && $item->isOwnedBy(auth()->user());
@endphp

<x-public-layout :title="$title" :meta-description="$metaDescription" :canonical="$canonicalUrl">
    <div class="py-8 sm:py-12">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <nav class="mb-5 text-sm text-stone" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="font-medium transition hover:text-ink">{{ __('navigation.home') }}</a>
                <span class="mx-2 text-stone/60">/</span>
                <span class="text-ink">{{ $item->title }}</span>
            </nav>

            <div class="grid gap-6 lg:grid-cols-[minmax(0,1.65fr)_minmax(0,1fr)]">
                <section class="overflow-hidden rounded-panel border border-forest/10 bg-white/90 shadow-soft" aria-label="{{ __('listings.fields.images') }}">
                    @if ($imageUrls->isNotEmpty())
                        <div x-data='{ active: 0, images: @json($imageUrls) }' class="p-3 sm:p-4">
                            <div class="relative overflow-hidden rounded-xl bg-fog">
                                <img :src="images[active]" src="{{ $imageUrls->first() }}" alt="{{ $item->title }}" class="aspect-[4/3] w-full object-contain sm:aspect-[16/11]">

                                <div class="pointer-events-none absolute left-3 top-3 flex flex-wrap gap-2">
                                    <span class="rounded-lg bg-forest px-2.5 py-1 text-xs font-semibold text-white">{{ __('listings.status.'.$item->status->value) }}</span>
                                    @if ($item->isCurrentlyFeatured())
                                        <span class="rounded-lg bg-saffron px-2.5 py-1 text-xs font-semibold text-forest-deep">{{ __('listings.fields.featured') }}</span>
                                    @endif
                                </div>
                            </div>

                            @if ($imageUrls->count() > 1)
                                <div class="mt-3 grid grid-cols-4 gap-2 sm:grid-cols-5" role="list">
                                    @foreach ($imageUrls as $index => $url)
                                        <button type="button"
                                                class="overflow-hidden rounded-lg border-2 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-forest-soft/50"
                                                :class="active === {{ $index }} ? 'border-forest' : 'border-transparent hover:border-forest/30'"
                                                @click="active = {{ $index }}"
                                                aria-label="{{ __('listings.fields.preview') }} {{ $index + 1 }}">
                                            <img src="{{ $url }}" alt="" class="aspect-square w-full object-cover">
                                        </button>
                                    @endforeach
                                </div>
                            @endif

                        </div>
                    @else
                        <div class="flex aspect-[4/3] items-center justify-center bg-fog text-sm text-stone">
                            {{ __('listings.fields.images') }}
                        </div>
                    @endif
                </section>

                <aside class="space-y-6">
                    <div class="rounded-panel border border-forest/10 bg-white/90 p-6 shadow-soft sm:p-7">
                        <p class="text-sm font-medium uppercase tracking-wider text-forest-soft">{{ __('listings.public.price_label') }}</p>
                        <p class="mt-1 font-display text-3xl font-extrabold text-forest">{{ number_format((float) $item->price, 2) }} <span class="text-lg font-bold">ETB</span></p>
                        <p class="mt-1 text-sm {{ $item->is_negotiable ? 'text-forest-soft' : 'text-stone' }}">
                            {{ $item->is_negotiable ? __('listings.public.negotiable') : __('listings.public.fixed_price') }}
                        </p>

                        <h1 class="mt-5 font-display text-2xl font-bold leading-tight text-ink">{{ $item->title }}</h1>

                        <div class="mt-4 flex flex-wrap gap-2 text-xs font-semibold">
                            <span class="rounded-lg bg-mist px-2.5 py-1 text-stone">{{ __('listings.condition.'.$item->condition->value) }}</span>
                            <span class="rounded-lg bg-mist px-2.5 py-1 text-stone">{{ $primaryCategory?->translatedName() ?? $leafCategory?->translatedName() }}</span>
                            @if ($primaryCategory && $leafCategory && $primaryCategory->id !== $leafCategory->id)
                                <span class="rounded-lg bg-mist px-2.5 py-1 text-stone">{{ $leafCategory->translatedName() }}</span>
                            @endif
                            <span class="rounded-lg bg-mist px-2.5 py-1 text-stone">{{ $item->area?->translatedName() }}</span>
                        </div>

                        <div class="mt-5">
                            @auth
                                <form
                                    method="POST"
                                    action="{{ $isFavorited ? route('favorites.destroy', $item) : route('favorites.store', $item) }}"
                                >
                                    @csrf
                                    @if ($isFavorited)
                                        @method('DELETE')
                                    @endif

                                    <button
                                        type="submit"
                                        aria-pressed="{{ $isFavorited ? 'true' : 'false' }}"
                                        @class([
                                            'inline-flex w-full items-center justify-center gap-2 rounded-xl border px-4 py-2.5 text-sm font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-forest-soft/50',
                                            'border-forest bg-forest text-white hover:bg-forest-deep' => $isFavorited,
                                            'border-forest/20 bg-white text-forest hover:border-forest/40 hover:bg-mist' => ! $isFavorited,
                                        ])
                                    >
                                        <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="{{ $isFavorited ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
                                        </svg>
                                        <span>{{ $isFavorited ? __('favorites.card.remove') : __('favorites.card.add') }}</span>
                                    </button>
                                </form>
                            @else
                                <a
                                    href="{{ route('login') }}"
                                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-forest/20 bg-white px-4 py-2.5 text-sm font-semibold text-forest transition hover:border-forest/40 hover:bg-mist focus:outline-none focus-visible:ring-2 focus-visible:ring-forest-soft/50"
                                >
                                    <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
                                    </svg>
                                    <span>{{ __('favorites.card.login') }}</span>
                                </a>
                            @endauth
                        </div>

                        <div class="mt-3">
                            @auth
                                @if ($isOwner)
                                    <p class="rounded-xl bg-mist px-3.5 py-2.5 text-center text-sm font-medium text-stone">
                                        {{ __('chat.chat_unavailable') }}
                                    </p>
                                @else
                                    <form method="POST" action="{{ route('conversations.start', $item) }}">
                                        @csrf

                                        <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-forest/20 bg-white px-4 py-2.5 text-sm font-semibold text-forest transition hover:border-forest/40 hover:bg-mist focus:outline-none focus-visible:ring-2 focus-visible:ring-forest-soft/50">
                                            <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z" />
                                            </svg>
                                            <span>{{ __('chat.chat_with_seller') }}</span>
                                        </button>
                                    </form>
                                @endif
                            @else
                                <a href="{{ route('login') }}" class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-forest/20 bg-white px-4 py-2.5 text-sm font-semibold text-forest transition hover:border-forest/40 hover:bg-mist focus:outline-none focus-visible:ring-2 focus-visible:ring-forest-soft/50">
                                    <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z" />
                                    </svg>
                                    <span>{{ __('chat.login_to_chat') }}</span>
                                </a>
                            @endauth
                        </div>

                        <dl class="mt-5 grid gap-3 text-sm">
                            <div class="flex justify-between gap-4 border-b border-forest/10 pb-2">
                                <dt class="text-stone">{{ __('listings.fields.condition') }}</dt>
                                <dd class="font-medium text-ink">{{ __('listings.condition.'.$item->condition->value) }}</dd>
                            </div>
                            <div class="flex justify-between gap-4 border-b border-forest/10 pb-2">
                                <dt class="text-stone">{{ __('listings.fields.area') }}</dt>
                                <dd class="font-medium text-ink">{{ $item->area?->translatedName() }}</dd>
                            </div>
                            @if ($item->purchase_year)
                                <div class="flex justify-between gap-4 border-b border-forest/10 pb-2">
                                    <dt class="text-stone">{{ __('listings.fields.purchase_year') }}</dt>
                                    <dd class="font-medium text-ink">{{ $item->purchase_year }}</dd>
                                </div>
                            @endif
                            <div class="flex justify-between gap-4 border-b border-forest/10 pb-2">
                                <dt class="text-stone">{{ __('listings.fields.published') }}</dt>
                                <dd class="font-medium text-ink">{{ $item->created_at?->translatedFormat('M j, Y') }}</dd>
                            </div>
                            <div class="flex justify-between gap-4">
                                <dt class="text-stone">{{ __('listings.fields.views') }}</dt>
                                <dd class="font-medium text-ink">{{ number_format($item->views) }}</dd>
                            </div>
                        </dl>
                    </div>

                    <div class="rounded-panel border border-forest/10 bg-white/90 p-6 shadow-soft sm:p-7">
                        <h2 class="font-display text-base font-semibold text-ink">{{ __('listings.fields.seller') }}</h2>
                        <div class="mt-4 flex items-center gap-3">
                            @if ($seller?->avatar_url)
                                <img src="{{ $seller->avatar_url }}" alt="" class="h-12 w-12 rounded-full object-cover ring-2 ring-forest/10">
                            @else
                                <span class="flex h-12 w-12 items-center justify-center rounded-full bg-forest text-base font-bold text-white ring-2 ring-forest/10">
                                    {{ strtoupper(substr($seller?->name ?? '?', 0, 1)) }}
                                </span>
                            @endif
                            <div class="min-w-0">
                                <p class="truncate font-semibold text-ink">{{ $seller?->name }}</p>
                                <p class="mt-0.5 flex items-center gap-1.5 text-xs text-stone">
                                    @if ($seller?->isPhoneVerified())
                                        <svg class="h-4 w-4 text-forest" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd" />
                                        </svg>
                                        <span>{{ __('listings.public.phone_verified') }}</span>
                                    @else
                                        <span>{{ __('listings.public.phone_unverified') }}</span>
                                    @endif
                                </p>
                            </div>
                        </div>
                        <p class="mt-4 text-sm leading-relaxed text-stone">{{ __('listings.public.contact_hint') }}</p>

                        @auth
                            @unless ($isOwner)
                                @if ($seller)
                                    <details class="mt-4 rounded-xl border border-forest/10 bg-fog/60 p-3.5">
                                        <summary class="cursor-pointer text-sm font-semibold text-forest">{{ __('reports.user.action') }}</summary>
                                        <p class="mt-2 text-xs leading-relaxed text-stone">{{ __('reports.user.body') }}</p>

                                        <form method="POST" action="{{ route('reports.user', $seller) }}" class="mt-3 space-y-3">
                                            @csrf

                                            <div>
                                                <label for="seller-report-reason" class="block text-xs font-semibold text-ink">{{ __('reports.fields.reason') }}</label>
                                                <select id="seller-report-reason" name="reason" required class="mt-1 w-full rounded-xl border border-forest/15 bg-white px-3 py-2 text-sm text-ink focus:border-forest focus:outline-none focus:ring-2 focus:ring-forest-soft/30">
                                                    <option value="">{{ __('reports.fields.reason_placeholder') }}</option>
                                                    @foreach ($userReportReasons as $reason)
                                                        <option value="{{ $reason }}" @selected(old('reason') === $reason)>{{ __('reports.reasons.'.$reason) }}</option>
                                                    @endforeach
                                                </select>
                                                @error('reason')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                                            </div>

                                            <div>
                                                <label for="seller-report-description" class="block text-xs font-semibold text-ink">{{ __('reports.fields.description') }}</label>
                                                <textarea id="seller-report-description" name="description" rows="2" maxlength="1000" placeholder="{{ __('reports.fields.description_placeholder') }}" class="mt-1 w-full rounded-xl border border-forest/15 bg-white px-3 py-2 text-sm text-ink focus:border-forest focus:outline-none focus:ring-2 focus:ring-forest-soft/30"></textarea>
                                                @error('description')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                                            </div>

                                            <button type="submit" class="inline-flex w-full items-center justify-center rounded-xl border border-forest/20 bg-white px-4 py-2 text-sm font-semibold text-forest transition hover:border-forest/40 hover:bg-mist">
                                                {{ __('reports.submit') }}
                                            </button>
                                        </form>
                                    </details>
                                @endif
                            @endunless
                        @endauth
                    </div>
                </aside>
            </div>

            <div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1.65fr)_minmax(0,1fr)]">
                <section class="rounded-panel border border-forest/10 bg-white/90 p-6 shadow-soft sm:p-8">
                    <h2 class="font-display text-lg font-semibold text-ink">{{ __('listings.fields.description') }}</h2>
                    <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-stone">{{ $item->description }}</p>

                    @if ($item->reason_for_selling)
                        <h2 class="mt-7 font-display text-lg font-semibold text-ink">{{ __('listings.fields.reason_for_selling') }}</h2>
                        <p class="mt-2 text-sm leading-relaxed text-stone">{{ $item->reason_for_selling }}</p>
                    @endif

                    @if (! empty($item->attributes))
                        <h2 class="mt-7 font-display text-lg font-semibold text-ink">{{ __('listings.fields.attributes') }}</h2>
                        <dl class="mt-3 grid gap-2 text-sm sm:grid-cols-2">
                            @foreach ($item->attributes as $key => $value)
                                <div class="flex justify-between gap-4 rounded-lg bg-fog/70 px-3 py-2">
                                    <dt class="text-stone">{{ __('listings.attributes.'.$key) }}</dt>
                                    <dd class="text-right font-medium text-ink">{{ $value }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    @endif

                    @auth
                        @unless ($isOwner)
                            <details class="mt-7 rounded-xl border border-forest/10 bg-fog/60 p-4">
                                <summary class="cursor-pointer text-sm font-semibold text-forest">{{ __('reports.item.action') }}</summary>
                                <p class="mt-2 text-xs leading-relaxed text-stone">{{ __('reports.item.body') }}</p>

                                <form method="POST" action="{{ route('reports.item', $item) }}" class="mt-3 space-y-3">
                                    @csrf

                                    <div>
                                        <label for="listing-report-reason" class="block text-xs font-semibold text-ink">{{ __('reports.fields.reason') }}</label>
                                        <select id="listing-report-reason" name="reason" required class="mt-1 w-full rounded-xl border border-forest/15 bg-white px-3 py-2 text-sm text-ink focus:border-forest focus:outline-none focus:ring-2 focus:ring-forest-soft/30">
                                            <option value="">{{ __('reports.fields.reason_placeholder') }}</option>
                                            @foreach ($itemReportReasons as $reason)
                                                <option value="{{ $reason }}" @selected(old('reason') === $reason)>{{ __('reports.reasons.'.$reason) }}</option>
                                            @endforeach
                                        </select>
                                        @error('reason')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                                    </div>

                                    <div>
                                        <label for="listing-report-description" class="block text-xs font-semibold text-ink">{{ __('reports.fields.description') }}</label>
                                        <textarea id="listing-report-description" name="description" rows="3" maxlength="1000" placeholder="{{ __('reports.fields.description_placeholder') }}" class="mt-1 w-full rounded-xl border border-forest/15 bg-white px-3 py-2 text-sm text-ink focus:border-forest focus:outline-none focus:ring-2 focus:ring-forest-soft/30"></textarea>
                                        @error('description')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                                    </div>

                                    <button type="submit" class="inline-flex w-full items-center justify-center rounded-xl border border-forest/20 bg-white px-4 py-2 text-sm font-semibold text-forest transition hover:border-forest/40 hover:bg-mist sm:w-auto">
                                        {{ __('reports.submit') }}
                                    </button>
                                </form>
                            </details>
                        @endunless
                    @endauth
                </section>

                <section class="rounded-panel border border-forest/10 bg-white/90 p-6 shadow-soft sm:p-8">
                    <h2 class="font-display text-lg font-semibold text-ink">{{ __('listings.public.safety_title') }}</h2>
                    <p class="mt-3 text-sm leading-relaxed text-stone">{{ __('listings.public.safety_body') }}</p>
                </section>
            </div>

            @if ($similarItems->isNotEmpty())
                <section class="mt-10" aria-labelledby="similar-heading">
                    <div class="flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.2em] text-forest-soft">{{ __('marketplace.detail.similar_eyebrow') }}</p>
                            <h2 id="similar-heading" class="mt-2 font-display text-xl font-bold tracking-tight text-ink sm:text-2xl">{{ __('marketplace.detail.similar_title') }}</h2>
                            <p class="mt-1 text-sm text-stone">{{ __('marketplace.detail.similar_subtitle') }}</p>
                        </div>
                        @if ($item->category)
                            <a href="{{ route('marketplace.index', ['category' => $item->category->parent_id ?? $item->category->id]) }}" class="text-sm font-semibold text-forest transition hover:text-forest-deep">
                                {{ __('marketplace.detail.view_category') }}
                            </a>
                        @endif
                    </div>

                    <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        @foreach ($similarItems as $similarItem)
                            <x-marketplace.item-card :item="$similarItem" />
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
    </div>
</x-public-layout>
