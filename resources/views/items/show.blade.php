@php
    $seller = $item->user;
    $imageUrls = $item->images->map(fn ($image) => $image->url)->values();
    $primaryCategory = $item->category?->parent;
    $leafCategory = $item->category;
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
                                    @if ($item->is_featured)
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
                </section>

                <section class="rounded-panel border border-forest/10 bg-white/90 p-6 shadow-soft sm:p-8">
                    <h2 class="font-display text-lg font-semibold text-ink">{{ __('listings.public.safety_title') }}</h2>
                    <p class="mt-3 text-sm leading-relaxed text-stone">{{ __('listings.public.safety_body') }}</p>
                </section>
            </div>
        </div>
    </div>
</x-public-layout>
