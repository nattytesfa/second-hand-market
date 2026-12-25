@php
    $user = Auth::user();

    $listingCount = $user->items()->count();
    $activeListingCount = $user->items()->where('status', \App\Enums\ItemStatus::Active)->count();
    $pendingListingCount = $user->items()->where('status', \App\Enums\ItemStatus::Pending)->count();
    $favoriteCount = $user->favorites()->count();
    $unreadMessageCount = \App\Models\Message::query()
        ->unreadFor($user)
        ->whereHas('conversation', fn ($query) => $query->forParticipant($user))
        ->count();

    $recentListings = $user->items()
        ->with(['category', 'area', 'primaryImage'])
        ->latest()
        ->limit(4)
        ->get();

    $recentConversations = \App\Models\Conversation::query()
        ->forParticipant($user)
        ->with(['item.primaryImage', 'buyer', 'seller', 'latestMessage'])
        ->withCount([
            'messages as unread_count' => fn ($query) => $query
                ->where('sender_id', '!=', $user->getKey())
                ->whereNull('read_at'),
        ])
        ->orderByRaw('COALESCE(conversations.last_message_at, conversations.created_at) DESC')
        ->orderByDesc('conversations.id')
        ->limit(4)
        ->get();

    $statusStyles = [
        \App\Enums\ItemStatus::Pending->value => 'bg-amber-50 text-amber-700',
        \App\Enums\ItemStatus::Active->value => 'bg-forest/10 text-forest',
        \App\Enums\ItemStatus::Sold->value => 'bg-slate-100 text-slate-600',
        \App\Enums\ItemStatus::Rejected->value => 'bg-red-50 text-red-700',
    ];

    $metrics = [
        [
            'label' => __('navigation.my_listings'),
            'value' => $listingCount,
            'href' => route('listings.index'),
            'accent' => 'bg-forest/10 text-forest',
        ],
        [
            'label' => __('listings.status.active'),
            'value' => $activeListingCount,
            'href' => route('listings.index'),
            'accent' => 'bg-emerald-50 text-emerald-700',
        ],
        [
            'label' => __('navigation.favorites'),
            'value' => $favoriteCount,
            'href' => route('favorites.index'),
            'accent' => 'bg-rose-50 text-rose-600',
        ],
        [
            'label' => __('navigation.inbox'),
            'value' => $unreadMessageCount,
            'href' => route('conversations.index'),
            'accent' => 'bg-saffron/15 text-amber-700',
        ],
    ];

    $quickActions = [
        [
            'label' => __('navigation.create_listing'),
            'hint' => __('listings.new_listing'),
            'href' => route('listings.create'),
            'icon' => 'M12 4.5v15m7.5-7.5h-15',
        ],
        [
            'label' => __('marketplace.nav.browse'),
            'hint' => __('favorites.browse'),
            'href' => route('marketplace.index'),
            'icon' => 'm21 21-4.35-4.35M19 11a8 8 0 1 1-16 0 8 8 0 0 1 16 0Z',
        ],
        [
            'label' => __('navigation.inbox'),
            'hint' => __('chat.latest'),
            'href' => route('conversations.index'),
            'icon' => 'M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z',
        ],
        [
            'label' => __('navigation.wallet'),
            'hint' => __('payments.labels.balance'),
            'href' => route('wallet.index'),
            'icon' => 'M21 12a2.25 2.25 0 0 0-2.25-2.25H15a3 3 0 1 1 0-6h5.25m-18 0v7.5A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V15m-18 0A2.25 2.25 0 0 1 5.25 12.75H15A2.25 2.25 0 0 1 17.25 15v3.75',
        ],
        [
            'label' => __('navigation.orders'),
            'hint' => __('payments.subtitle.orders'),
            'href' => route('orders.index'),
            'icon' => 'M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25Z',
        ],
        [
            'label' => __('navigation.profile'),
            'hint' => __('profile.account_information'),
            'href' => route('profile.edit'),
            'icon' => 'M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z',
        ],
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="eyebrow">{{ __('navigation.dashboard') }}</p>
                <h2 class="display-title mt-1.5 text-2xl leading-tight sm:text-[1.75rem]">
                    {{ __('messages.dashboard_welcome') }}, {{ $user->name }}
                </h2>
                <p class="mt-1.5 text-sm text-stone">{{ __('messages.logged_in') }}</p>
            </div>
            <a href="{{ route('listings.create') }}" class="btn-primary">
                <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                {{ __('navigation.create_listing') }}
            </a>
        </div>
    </x-slot>

    <div class="space-y-6">
        @unless ($user->isPhoneVerified())
            <div class="animate-fade-up rounded-2xl border border-amber-200 bg-amber-50/80 p-4 sm:p-5">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div class="flex items-start gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-amber-600 shadow-sm">
                            <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 0 0 6 3.75v16.5a2.25 2.25 0 0 0 2.25 2.25h7.5A2.25 2.25 0 0 0 18 20.25V3.75a2.25 2.25 0 0 0-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 8.25h3m-3 3.75h3" />
                            </svg>
                        </span>
                        <div>
                            <p class="text-sm font-semibold text-amber-900">{{ __('profile.phone_verification') }}</p>
                            <p class="mt-0.5 text-sm text-amber-800">{{ __('phone.instructions') }}</p>
                        </div>
                    </div>
                    <a href="{{ route('otp.create') }}" class="btn-primary">{{ __('navigation.verify_phone') }}</a>
                </div>
            </div>
        @endunless

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($metrics as $index => $metric)
                <a href="{{ $metric['href'] }}" class="card card-hover animate-fade-up p-5 delay-{{ min($index + 1, 4) }}">
                    <div class="flex items-start justify-between gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl {{ $metric['accent'] }}">
                            <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
                            </svg>
                        </span>
                        <svg class="h-4 w-4 text-slate-300 transition group-hover:text-slate-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                        </svg>
                    </div>
                    <p class="mt-4 font-display text-3xl font-extrabold tracking-tight text-ink">{{ number_format($metric['value']) }}</p>
                    <p class="mt-1 text-sm font-medium text-stone">{{ $metric['label'] }}</p>
                </a>
            @endforeach
        </div>

        <section class="card card-pad animate-fade-up delay-2">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h3 class="font-display text-lg font-bold text-ink">{{ __('messages.dashboard_welcome') }}</h3>
                    <p class="mt-1 text-sm text-stone">{{ __('messages.dashboard_hint') }}</p>
                </div>
                @if ($pendingListingCount > 0)
                    <a href="{{ route('listings.index') }}" class="badge bg-amber-50 text-amber-700">
                        <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                        {{ $pendingListingCount }} {{ __('listings.status.pending') }}
                    </a>
                @endif
            </div>

            <div class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($quickActions as $action)
                    <a href="{{ $action['href'] }}" class="group flex items-center gap-3 rounded-xl border border-slate-200/80 bg-slate-50/60 p-3.5 transition hover:border-forest/25 hover:bg-white hover:shadow-soft">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-white text-forest shadow-sm">
                            <svg class="h-4.5 w-4.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $action['icon'] }}" />
                            </svg>
                        </span>
                        <span class="min-w-0">
                            <span class="block truncate text-sm font-semibold text-ink group-hover:text-forest">{{ $action['label'] }}</span>
                            <span class="block truncate text-xs text-stone">{{ $action['hint'] }}</span>
                        </span>
                    </a>
                @endforeach
            </div>
        </section>

        <div class="grid gap-6 xl:grid-cols-3">
            <section class="card animate-fade-up delay-3 xl:col-span-2">
                <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
                    <div>
                        <h3 class="font-display text-lg font-bold text-ink">{{ __('navigation.my_listings') }}</h3>
                        <p class="mt-0.5 text-xs text-stone">{{ __('listings.back_to_list') }}</p>
                    </div>
                    <a href="{{ route('listings.index') }}" class="text-xs font-semibold text-forest transition hover:text-forest-deep">{{ __('common.actions.view') }}</a>
                </div>

                @if ($recentListings->isEmpty())
                    <div class="px-5 py-10 text-center sm:px-6">
                        <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-fog text-slate-400">
                            <svg class="h-6 w-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5m6 4.125l2.25 2.25m0 0 2.25-2.25m-2.25 2.25V6.375M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z" />
                            </svg>
                        </span>
                        <p class="mt-3 text-sm text-stone">{{ __('listings.empty') }}</p>
                        <a href="{{ route('listings.create') }}" class="btn-primary mt-4">{{ __('listings.create') }}</a>
                    </div>
                @else
                    <ul class="divide-y divide-slate-100">
                        @foreach ($recentListings as $item)
                            <li class="flex items-center gap-3 px-5 py-3.5 transition hover:bg-slate-50/70 sm:px-6">
                                <a href="{{ route('listings.show', $item) }}" class="h-12 w-12 shrink-0 overflow-hidden rounded-xl bg-fog">
                                    @if ($item->primaryImage)
                                        <img src="{{ $item->primaryImage->url }}" alt="" class="h-full w-full object-cover" loading="lazy">
                                    @else
                                        <span class="flex h-full w-full items-center justify-center text-[10px] text-stone">{{ __('listings.fields.images') }}</span>
                                    @endif
                                </a>

                                <div class="min-w-0 flex-1">
                                    <a href="{{ route('listings.show', $item) }}" class="block truncate text-sm font-semibold text-ink transition hover:text-forest">{{ $item->title }}</a>
                                    <p class="mt-0.5 truncate text-xs text-stone">
                                        {{ $item->category?->translatedName() }} &middot; {{ $item->area?->translatedName() }}
                                    </p>
                                </div>

                                <div class="shrink-0 text-right">
                                    <p class="text-sm font-bold text-forest">{{ number_format((float) $item->price, 2) }} ETB</p>
                                    <span class="badge mt-1 {{ $statusStyles[$item->status->value] ?? 'bg-slate-100 text-slate-600' }}">
                                        {{ __('listings.status.'.$item->status->value) }}
                                    </span>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section class="card animate-fade-up delay-4">
                <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
                    <div>
                        <h3 class="font-display text-lg font-bold text-ink">{{ __('navigation.inbox') }}</h3>
                        <p class="mt-0.5 text-xs text-stone">{{ __('chat.latest') }}</p>
                    </div>
                    <a href="{{ route('conversations.index') }}" class="text-xs font-semibold text-forest transition hover:text-forest-deep">{{ __('common.actions.view') }}</a>
                </div>

                @if ($recentConversations->isEmpty())
                    <div class="px-5 py-10 text-center sm:px-6">
                        <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-fog text-slate-400">
                            <svg class="h-6 w-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z" />
                            </svg>
                        </span>
                        <p class="mt-3 text-sm font-semibold text-ink">{{ __('chat.empty_title') }}</p>
                        <p class="mt-1 text-xs leading-relaxed text-stone">{{ __('chat.empty_body') }}</p>
                    </div>
                @else
                    <ul class="divide-y divide-slate-100">
                        @foreach ($recentConversations as $conversation)
                            @php
                                $other = $conversation->otherParticipant($user);
                                $preview = $conversation->latestMessage?->body;
                                $activity = $conversation->last_message_at ?? $conversation->created_at;
                            @endphp
                            <li>
                                <a href="{{ route('conversations.show', $conversation) }}" class="flex items-start gap-3 px-5 py-3.5 transition hover:bg-slate-50/70 sm:px-6">
                                    <x-user-avatar :user="$other" size="lg" tone="soft" ring="" />
                                    <span class="min-w-0 flex-1">
                                        <span class="flex items-start justify-between gap-2">
                                            <span class="truncate text-sm font-semibold text-ink">{{ $other?->name ?? __('chat.conversation') }}</span>
                                            <time class="shrink-0 text-[11px] text-stone" datetime="{{ $activity?->toIso8601String() }}">{{ $activity?->translatedFormat('M j') }}</time>
                                        </span>
                                        <span class="mt-0.5 block truncate text-xs text-stone">{{ $conversation->item?->title }}</span>
                                        <span class="mt-1 block truncate text-xs text-stone">
                                            {{ $preview ? \Illuminate\Support\Str::limit($preview, (int) config('chat.preview_limit', 90)) : __('chat.no_messages') }}
                                        </span>
                                    </span>
                                    @if ((int) $conversation->unread_count > 0)
                                        <span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-forest" title="{{ __('chat.unread') }}" aria-label="{{ __('chat.unread') }}: {{ $conversation->unread_count }}"></span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
