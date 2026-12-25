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

    $pendingExchangeCount = \App\Models\ExchangeOffer::query()
        ->where('receiver_id', $user->id)
        ->where('status', \App\Models\ExchangeOffer::STATUS_PENDING)
        ->count();
    $sentExchangeCount = \App\Models\ExchangeOffer::query()
        ->where('requester_id', $user->id)
        ->where('status', \App\Models\ExchangeOffer::STATUS_PENDING)
        ->count();

    $metrics = [
        [
            'label' => __('navigation.my_listings'),
            'value' => $listingCount,
            'href' => route('listings.index'),
            'icon' => 'M20.25 7.5l-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z',
            'icon_wrap' => 'bg-forest/10 text-forest',
            'meta' => $pendingListingCount > 0 ? $pendingListingCount.' '.__('listings.status.pending') : __('listings.status.active').': '.$activeListingCount,
        ],
        [
            'label' => __('navigation.exchanges'),
            'value' => $pendingExchangeCount,
            'href' => route('exchanges.index'),
            'icon' => 'M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5',
            'icon_wrap' => 'bg-emerald-50 text-emerald-600',
            'meta' => $sentExchangeCount > 0 ? __('exchanges.dashboard.sent_pending', ['count' => $sentExchangeCount]) : __('exchanges.dashboard.received_pending'),
        ],
        [
            'label' => __('navigation.favorites'),
            'value' => $favoriteCount,
            'href' => route('favorites.index'),
            'icon' => 'M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z',
            'icon_wrap' => 'bg-rose-50 text-rose-500',
            'meta' => __('favorites.browse'),
        ],
        [
            'label' => __('navigation.inbox'),
            'value' => $unreadMessageCount,
            'href' => route('conversations.index'),
            'icon' => 'M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z',
            'icon_wrap' => 'bg-amber-50 text-amber-600',
            'meta' => __('chat.unread'),
        ],
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="min-w-0">
            <p class="eyebrow">{{ __('navigation.dashboard') }}</p>
            <h1 class="display-title mt-1.5 text-2xl leading-tight sm:text-[1.9rem]">
                {{ __('messages.dashboard_welcome') }}, {{ $user->name }}
            </h1>
            <p class="mt-2 max-w-2xl text-sm leading-relaxed text-stone">{{ __('messages.dashboard_hint') }}</p>
        </div>
    </x-slot>

    <div class="space-y-6">
        @unless ($user->isPhoneVerified())
            <div class="animate-fade-up rounded-2xl border border-amber-200/80 bg-amber-50/70 p-4 shadow-soft sm:p-5">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-start gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-amber-600 ring-1 ring-amber-200/70">
                            <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 0 0 6 3.75v16.5a2.25 2.25 0 0 0 2.25 2.25h7.5A2.25 2.25 0 0 0 18 20.25V3.75a2.25 2.25 0 0 0-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 8.25h3m-3 3.75h3" />
                            </svg>
                        </span>
                        <div>
                            <p class="text-sm font-semibold text-amber-950">{{ __('profile.phone_verification') }}</p>
                            <p class="mt-1 text-sm leading-relaxed text-amber-800/90">{{ __('phone.instructions') }}</p>
                        </div>
                    </div>
                    <a href="{{ route('otp.create') }}" class="btn-primary shrink-0">{{ __('navigation.verify_phone') }}</a>
                </div>
            </div>
        @endunless

        <section aria-label="{{ __('navigation.dashboard') }}" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($metrics as $index => $metric)
                <a href="{{ $metric['href'] }}" class="group card card-hover animate-fade-up p-5 delay-{{ min($index + 1, 4) }}">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-sm font-medium text-stone">{{ $metric['label'] }}</p>
                            <p class="mt-3 font-display text-3xl font-extrabold tracking-tight text-ink">{{ number_format($metric['value']) }}</p>
                        </div>
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ $metric['icon_wrap'] }}">
                            <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $metric['icon'] }}" />
                            </svg>
                        </span>
                    </div>
                    <div class="mt-4 flex items-center justify-between gap-3 border-t border-slate-100 pt-3">
                        <p class="text-xs font-medium text-stone">{{ $metric['meta'] }}</p>
                        <span class="inline-flex items-center gap-1 text-xs font-semibold text-forest transition group-hover:translate-x-0.5">
                            {{ __('common.actions.view') }}
                            <svg class="h-3.5 w-3.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                            </svg>
                        </span>
                    </div>
                </a>
            @endforeach
        </section>
    </div>
</x-app-layout>
