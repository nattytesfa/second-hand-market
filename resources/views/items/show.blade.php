@php
    $seller = $item->user;
    $imageUrls = $item->images->map(fn ($image) => $image->url)->values();
    $primaryCategory = $item->category?->parent;
    $leafCategory = $item->category;
    $isFavorited = auth()->check() && $item->isFavoritedBy(auth()->user());
    $isOwner = auth()->check() && $item->isOwnedBy(auth()->user());
    $activeOrder ??= null;
@endphp

<x-public-layout :title="$title" :meta-description="$metaDescription" :canonical="$canonicalUrl">
    <div class="py-10 sm:py-14">
        <div class="mx-auto max-w-shell px-4 sm:px-6 lg:px-8">
            <nav class="mb-6 flex flex-wrap items-center gap-1.5 text-sm text-stone" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="font-medium transition hover:text-ink">{{ __('navigation.home') }}</a>
                <span class="text-stone-light">/</span>
                <span class="max-w-[16rem] truncate font-semibold text-ink sm:max-w-none">{{ $item->title }}</span>
            </nav>

            <div class="grid gap-6 lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)] lg:items-start">
                <section class="card overflow-hidden" aria-label="{{ __('listings.fields.images') }}">
                    @if ($imageUrls->isNotEmpty())
                        <div x-data='{ active: 0, images: @json($imageUrls) }' class="p-3 sm:p-4">
                            <div class="relative overflow-hidden rounded-2xl bg-fog">
                                <img :src="images[active]" src="{{ $imageUrls->first() }}" alt="{{ $item->title }}" class="aspect-[4/3] w-full object-contain sm:aspect-[16/11]">
                                <div class="pointer-events-none absolute inset-x-3 top-3 flex flex-wrap gap-2">
                                    <span class="badge bg-forest text-white shadow-soft">{{ __('listings.status.'.$item->status->value) }}</span>
                                    @if ($item->isCurrentlyFeatured())
                                        <span class="badge bg-saffron text-ink shadow-soft">{{ __('listings.fields.featured') }}</span>
                                    @endif
                                </div>
                            </div>

                            @if ($imageUrls->count() > 1)
                                <div class="mt-3 grid grid-cols-4 gap-2 sm:grid-cols-5" role="list">
                                    @foreach ($imageUrls as $index => $url)
                                        <button type="button"
                                                class="overflow-hidden rounded-xl border-2 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-forest/40"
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
                        <div class="flex aspect-[4/3] items-center justify-center bg-gradient-to-br from-fog to-mist text-sm font-medium text-stone">
                            {{ __('listings.fields.images') }}
                        </div>
                    @endif
                </section>

                <aside class="space-y-5 lg:sticky lg:top-24 lg:max-h-[calc(100vh-7rem)] lg:self-start lg:overflow-y-auto lg:pr-1">
                    <div class="card card-pad">
                        <p class="eyebrow">{{ __('listings.public.price_label') }}</p>
                        <p class="mt-2 font-display text-3xl font-extrabold tracking-tight text-ink">
                            {{ number_format((float) $item->price, 2) }} <span class="text-lg font-bold text-stone">ETB</span>
                        </p>
                        <p class="mt-1 text-sm font-semibold {{ $item->is_negotiable ? 'text-forest' : 'text-stone' }}">
                            {{ $item->is_negotiable ? __('listings.public.negotiable') : __('listings.public.fixed_price') }}
                        </p>

                        <h1 class="mt-6 display-title text-2xl leading-snug">{{ $item->title }}</h1>

                        <div class="mt-4 flex flex-wrap gap-2">
                            <span class="badge bg-fog text-stone">{{ __('listings.condition.'.$item->condition->value) }}</span>
                            <span class="badge bg-fog text-stone">{{ $primaryCategory?->translatedName() ?? $leafCategory?->translatedName() }}</span>
                            @if ($primaryCategory && $leafCategory && $primaryCategory->id !== $leafCategory->id)
                                <span class="badge bg-fog text-stone">{{ $leafCategory->translatedName() }}</span>
                            @endif
                            <span class="badge bg-fog text-stone">{{ $item->area?->translatedName() }}</span>
                        </div>

                        <div class="mt-6 space-y-2 border-t border-slate-100 pt-6">

                            @auth
                                @if ($isOwner)
                                    <p class="rounded-xl bg-mist px-3.5 py-2.5 text-center text-sm font-medium text-stone">
                                        {{ __('chat.chat_unavailable') }}
                                    </p>
                                @else
                                    <form method="POST" action="{{ route('conversations.start', $item) }}">
                                        @csrf

                                        <button type="submit" class="btn-primary w-full">
                                            <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z" />
                                            </svg>
                                            <span>{{ __('chat.chat_with_seller') }}</span>
                                        </button>
                                    </form>
                                @endif
                            @else
                                <a href="{{ route('login') }}" class="btn-primary w-full">
                                    <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z" />
                                    </svg>
                                    <span>{{ __('chat.login_to_chat') }}</span>
                                </a>
                            @endauth
                        </div>

                        @unless ($isOwner)
                            <div class="mt-4 rounded-2xl border border-forest/15 bg-forest/5 p-4">
                                <div class="flex items-start gap-2.5">
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-forest text-white">
                                        <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" />
                                        </svg>
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-sm font-bold text-ink">{{ __('payments.actions.buy_now') }}</p>
                                        <p class="mt-0.5 text-xs leading-relaxed text-stone">{{ __('payments.help.escrow_hold') }}</p>
                                    </div>
                                </div>

                                @guest
                                    <a href="{{ route('login') }}" class="btn-primary mt-3 w-full">{{ __('payments.help.login_to_buy') }}</a>
                                @else
                                    @unless (auth()->user()->isPhoneVerified())
                                        <p class="mt-3 text-xs font-medium text-amber-800">{{ __('payments.help.verify_phone') }}</p>
                                        <a href="{{ route('otp.create') }}" class="btn-secondary mt-2 w-full">{{ __('navigation.verify_phone') }}</a>
                                    @elseif ($activeOrder)
                                        <div class="mt-3 space-y-2.5">
                                            <div class="flex items-center justify-between gap-2">
                                                <x-payment.status-badge :status="$activeOrder->status" />
                                                <a href="{{ route('orders.show', $activeOrder) }}" class="text-xs font-semibold text-forest hover:text-forest-deep">{{ __('payments.labels.view_order') }} &rarr;</a>
                                            </div>

                                            @if ($activeOrder->status === \App\Models\Order::STATUS_PENDING_PAYMENT)
                                                <p class="text-xs text-stone">{{ __('payments.help.waiting_payment') }}</p>
                                                @if ($activeOrder->provider_checkout_url)
                                                    <a href="{{ $activeOrder->provider_checkout_url }}" class="btn-primary w-full">{{ __('payments.actions.continue_payment') }}</a>
                                                @endif
                                                <form method="POST" action="{{ route('orders.cancel', $activeOrder) }}">
                                                    @csrf
                                                    <button type="submit" class="btn-secondary w-full">{{ __('payments.actions.cancel_order') }}</button>
                                                </form>
                                            @elseif ($activeOrder->status === \App\Models\Order::STATUS_PAID_HELD)
                                                <p class="text-xs text-stone">{{ __('payments.help.waiting_confirmation') }}</p>
                                                <form method="POST" action="{{ route('orders.confirm-receipt', $activeOrder) }}" onsubmit="return confirm(@json(__('payments.help.confirm_prompt')));">
                                                    @csrf
                                                    <button type="submit" class="btn-primary w-full">{{ __('payments.actions.confirm_receipt') }}</button>
                                                </form>
                                            @elseif ($activeOrder->status === \App\Models\Order::STATUS_DISPUTED)
                                                <p class="text-xs text-stone">{{ __('payments.help.dispute_review') }}</p>
                                            @endif
                                        </div>
                                    @else
                                        <form method="POST" action="{{ route('orders.store') }}" class="mt-3">
                                            @csrf
                                            <input type="hidden" name="item_id" value="{{ $item->id }}">
                                            <button type="submit" class="btn-primary w-full">
                                                <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z" />
                                                </svg>
                                                <span>{{ __('payments.actions.buy_now') }}</span>
                                            </button>
                                        </form>
                                        @unless (config('chapa.enabled'))
                                            <p class="mt-2 text-xs text-amber-800">{{ __('payments.help.not_configured') }}</p>
                                        @endunless
                                    @endif
                                @endguest

                                <p class="mt-3 text-[11px] leading-relaxed text-stone">{{ __('payments.help.guarantee') }}</p>

                                @auth
                                    @unless ($isOwner)
                                        <div class="mt-5 border-t border-slate-100 pt-5">
                                            <p class="text-sm font-semibold text-ink">{{ __('exchanges.item.title') }}</p>
                                            <p class="mt-1 text-xs leading-relaxed text-stone">{{ __('exchanges.item.body') }}</p>

                                            @if (! auth()->user()->isPhoneVerified())
                                                <a href="{{ route('otp.create') }}" class="btn-secondary mt-3 w-full">{{ __('navigation.verify_phone') }}</a>
                                            @elseif ($myPendingExchangeOffer)
                                                <div class="mt-3 rounded-xl border border-amber-200 bg-amber-50 px-3 py-3">
                                                    <div class="flex items-center justify-between gap-2">
                                                        <span class="text-xs font-semibold text-amber-900">{{ __('exchanges.status.pending') }}</span>
                                                        <a href="{{ route('exchanges.index', ['direction' => 'sent']) }}" class="text-xs font-semibold text-forest hover:text-forest-deep">{{ __('exchanges.item.view_offers') }}</a>
                                                    </div>
                                                    <p class="mt-1 text-xs text-amber-800">
                                                        {{ __('exchanges.item.pending_for', ['item' => $myPendingExchangeOffer->offeredItem?->title ?? __('exchanges.item.your_item')]) }}
                                                    </p>
                                                    <form method="POST" action="{{ route('exchange-offers.cancel', $myPendingExchangeOffer) }}" class="mt-2">
                                                        @csrf
                                                        <button type="submit" class="btn-secondary w-full py-2 text-xs">{{ __('exchanges.actions.cancel') }}</button>
                                                    </form>
                                                </div>
                                            @elseif ($myExchangeableItems->isEmpty())
                                                <p class="mt-3 text-xs text-stone">{{ __('exchanges.item.no_items') }}</p>
                                                <a href="{{ route('listings.create') }}" class="btn-secondary mt-2 w-full">{{ __('navigation.create_listing') }}</a>
                                            @else
                                                <details class="group mt-3 overflow-hidden rounded-2xl border border-slate-200 bg-white">
                                                    <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-4 py-3 text-sm font-semibold text-ink transition hover:bg-slate-50">
                                                        <span>{{ __('exchanges.item.propose') }}</span>
                                                        <svg class="h-4 w-4 text-slate-400 transition group-open:rotate-180" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                                        </svg>
                                                    </summary>
                                                    <div class="border-t border-slate-100 bg-slate-50/50 px-4 py-4">
                                                        <form method="POST" action="{{ route('exchange-offers.store', $item) }}" class="space-y-3">
                                                            @csrf
                                                            <div>
                                                                <label for="offered_item_id" class="field-label text-xs">{{ __('exchanges.fields.your_item') }}</label>
                                                                <select id="offered_item_id" name="offered_item_id" required class="input-sm mt-1">
                                                                    <option value="">{{ __('exchanges.fields.your_item_placeholder') }}</option>
                                                                    @foreach ($myExchangeableItems as $myItem)
                                                                        <option value="{{ $myItem->id }}" @selected((string) old('offered_item_id') === (string) $myItem->id)>
                                                                            {{ $myItem->title }} — {{ number_format((float) $myItem->price) }} {{ config('marketplace.currency', 'ETB') }}
                                                                        </option>
                                                                    @endforeach
                                                                </select>
                                                                @error('offered_item_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                                                            </div>
                                                            <div>
                                                                <label for="exchange-message" class="field-label text-xs">{{ __('exchanges.fields.message') }}</label>
                                                                <textarea id="exchange-message" name="message" rows="2" maxlength="1000" class="input-sm mt-1" placeholder="{{ __('exchanges.fields.message_placeholder') }}">{{ old('message') }}</textarea>
                                                                @error('message')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                                                            </div>
                                                            <button type="submit" class="btn-secondary w-full">{{ __('exchanges.actions.send_offer') }}</button>
                                                        </form>
                                                    </div>
                                                </details>
                                            @endif
                                        </div>
                                    @endunless
                                @endauth
                            </div>
                        @endunless

                        <dl class="mt-6 grid gap-0 text-sm">
                            <div class="flex justify-between gap-4 border-b border-slate-100 py-3">
                                <dt class="text-stone">{{ __('listings.fields.condition') }}</dt>
                                <dd class="text-right font-semibold text-ink">{{ __('listings.condition.'.$item->condition->value) }}</dd>
                            </div>
                            <div class="flex justify-between gap-4 border-b border-slate-100 py-3">
                                <dt class="text-stone">{{ __('listings.fields.area') }}</dt>
                                <dd class="text-right font-semibold text-ink">{{ $item->area?->translatedName() }}</dd>
                            </div>
                            @if ($item->purchase_year)
                                <div class="flex justify-between gap-4 border-b border-slate-100 py-3">
                                    <dt class="text-stone">{{ __('listings.fields.purchase_year') }}</dt>
                                    <dd class="text-right font-semibold text-ink">{{ $item->purchase_year }}</dd>
                                </div>
                            @endif
                            <div class="flex justify-between gap-4 border-b border-slate-100 py-3">
                                <dt class="text-stone">{{ __('listings.fields.published') }}</dt>
                                <dd class="text-right font-semibold text-ink">{{ $item->created_at?->translatedFormat('M j, Y') }}</dd>
                            </div>
                            <div class="flex justify-between gap-4 py-3">
                                <dt class="text-stone">{{ __('listings.fields.views') }}</dt>
                                <dd class="text-right font-semibold text-ink">{{ number_format($item->views) }}</dd>
                            </div>
                        </dl>
                    </div>

                    <div class="card card-pad">
                        <h2 class="font-display text-base font-semibold text-ink">{{ __('listings.fields.seller') }}</h2>
                        <div class="mt-4 flex items-center gap-3">
                            <x-user-avatar :user="$seller" size="xl" />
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
                                    <details class="group mt-4 overflow-hidden rounded-2xl border border-red-200/80 bg-white">
                                        <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-4 py-3.5 text-sm font-semibold text-red-700 transition hover:bg-red-50/60">
                                            <span class="flex items-center gap-2.5">
                                                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-red-50 text-red-600 ring-1 ring-red-100">
                                                    <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 3v1.5M3 21v-6m0 0 2.77-.693a9 9 0 0 1 6.208.682l.108.054a9 9 0 0 0 6.086.71l3.114-.732a48.524 48.524 0 0 1-.005-10.499l-3.11.732a9 9 0 0 1-6.085-.711l-.108-.054a9 9 0 0 0-6.208-.682L3 4.5M3 15V4.5" />
                                                    </svg>
                                                </span>
                                                {{ __('reports.user.action') }}
                                            </span>
                                            <svg class="h-4 w-4 text-red-400 transition group-open:rotate-180" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                            </svg>
                                        </summary>
                                        <div class="border-t border-red-100 bg-red-50/30 px-4 py-4">
                                            <p class="text-xs leading-relaxed text-stone">{{ __('reports.user.body') }}</p>

                                            <form method="POST" action="{{ route('reports.user', $seller) }}" class="mt-4 space-y-3">
                                                @csrf

                                                <div>
                                                    <label for="seller-report-reason" class="field-label text-xs">{{ __('reports.fields.reason') }}</label>
                                                    <select id="seller-report-reason" name="reason" required class="input-sm mt-1">
                                                        <option value="">{{ __('reports.fields.reason_placeholder') }}</option>
                                                        @foreach ($userReportReasons as $reason)
                                                            <option value="{{ $reason }}" @selected(old('reason') === $reason)>{{ __('reports.reasons.'.$reason) }}</option>
                                                        @endforeach
                                                    </select>
                                                    @error('reason')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                                                </div>

                                                <div>
                                                    <label for="seller-report-description" class="field-label text-xs">{{ __('reports.fields.description') }}</label>
                                                    <textarea id="seller-report-description" name="description" rows="2" maxlength="1000" placeholder="{{ __('reports.fields.description_placeholder') }}" class="input-sm mt-1"></textarea>
                                                    @error('description')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                                                </div>

                                                <button type="submit" class="btn-danger w-full py-2.5 text-xs">{{ __('reports.submit') }}</button>
                                            </form>
                                        </div>
                                    </details>
                                @endif
                            @endunless
                        @endauth
                    </div>
                </aside>
            </div>

            <div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)]">
                <section class="card card-pad lg:p-8">
                    <h2 class="font-display text-lg font-semibold text-ink">{{ __('listings.fields.description') }}</h2>
                    <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-stone">{{ $item->description }}</p>

                    @if ($item->reason_for_selling)
                        <h2 class="mt-8 font-display text-lg font-semibold text-ink">{{ __('listings.fields.reason_for_selling') }}</h2>
                        <p class="mt-2 text-sm leading-relaxed text-stone">{{ $item->reason_for_selling }}</p>
                    @endif

                    @if (! empty($item->attributes))
                        <h2 class="mt-8 font-display text-lg font-semibold text-ink">{{ __('listings.fields.attributes') }}</h2>
                        <dl class="mt-3 grid gap-2 text-sm sm:grid-cols-2">
                            @foreach ($item->attributes as $key => $value)
                                <div class="flex justify-between gap-4 rounded-xl bg-fog/70 px-3 py-2.5">
                                    <dt class="text-stone">{{ __('listings.attributes.'.$key) }}</dt>
                                    <dd class="text-right font-semibold text-ink">{{ $value }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    @endif

                    @auth
                        @unless ($isOwner)
                            <details class="group mt-8 overflow-hidden rounded-2xl border border-red-200/80 bg-white">
                                <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-4 py-3.5 text-sm font-semibold text-red-700 transition hover:bg-red-50/60">
                                    <span class="flex items-center gap-2.5">
                                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-red-50 text-red-600 ring-1 ring-red-100">
                                            <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 3v1.5M3 21v-6m0 0 2.77-.693a9 9 0 0 1 6.208.682l.108.054a9 9 0 0 0 6.086.71l3.114-.732a48.524 48.524 0 0 1-.005-10.499l-3.11.732a9 9 0 0 1-6.085-.711l-.108-.054a9 9 0 0 0-6.208-.682L3 4.5M3 15V4.5" />
                                            </svg>
                                        </span>
                                        {{ __('reports.item.action') }}
                                    </span>
                                    <svg class="h-4 w-4 text-red-400 transition group-open:rotate-180" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                    </svg>
                                </summary>
                                <div class="border-t border-red-100 bg-red-50/30 px-4 py-4">
                                    <p class="text-xs leading-relaxed text-stone">{{ __('reports.item.body') }}</p>

                                    <form method="POST" action="{{ route('reports.item', $item) }}" class="mt-4 space-y-3">
                                        @csrf

                                        <div>
                                            <label for="listing-report-reason" class="field-label text-xs">{{ __('reports.fields.reason') }}</label>
                                            <select id="listing-report-reason" name="reason" required class="input-sm mt-1">
                                                <option value="">{{ __('reports.fields.reason_placeholder') }}</option>
                                                @foreach ($itemReportReasons as $reason)
                                                    <option value="{{ $reason }}" @selected(old('reason') === $reason)>{{ __('reports.reasons.'.$reason) }}</option>
                                                @endforeach
                                            </select>
                                            @error('reason')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                                        </div>

                                        <div>
                                            <label for="listing-report-description" class="field-label text-xs">{{ __('reports.fields.description') }}</label>
                                            <textarea id="listing-report-description" name="description" rows="3" maxlength="1000" placeholder="{{ __('reports.fields.description_placeholder') }}" class="input-sm mt-1"></textarea>
                                            @error('description')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                                        </div>

                                        <button type="submit" class="btn-danger w-full py-2.5 text-xs sm:w-auto sm:px-5">{{ __('reports.submit') }}</button>
                                    </form>
                                </div>
                            </details>
                        @endunless
                    @endauth
                </section>

                <section class="card card-pad lg:p-8">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-mist text-forest">
                        <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" />
                        </svg>
                    </div>
                    <h2 class="mt-4 font-display text-lg font-semibold text-ink">{{ __('listings.public.safety_title') }}</h2>
                    <p class="mt-3 text-sm leading-relaxed text-stone">{{ __('listings.public.safety_body') }}</p>
                </section>
            </div>

            @if ($similarItems->isNotEmpty())
                <section class="mt-14" aria-labelledby="similar-heading">
                    <div class="flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <p class="eyebrow">{{ __('marketplace.detail.similar_eyebrow') }}</p>
                            <h2 id="similar-heading" class="mt-2 display-title text-xl sm:text-2xl">{{ __('marketplace.detail.similar_title') }}</h2>
                            <p class="mt-1.5 text-sm text-stone">{{ __('marketplace.detail.similar_subtitle') }}</p>
                        </div>
                        @if ($item->category)
                            <a href="{{ route('marketplace.index', ['category' => $item->category->parent_id ?? $item->category->id]) }}" class="text-sm font-semibold text-forest transition hover:text-forest-deep">
                                {{ __('marketplace.detail.view_category') }}
                            </a>
                        @endif
                    </div>

                    <div class="mt-7 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                        @foreach ($similarItems as $similarItem)
                            <x-marketplace.item-card :item="$similarItem" />
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
    </div>
</x-public-layout>
