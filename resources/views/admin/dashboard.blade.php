@php
    $statCards = [
        ['label' => __('admin.dashboard.stats.total_users'), 'value' => (int) $userStats->total, 'href' => route('admin.users.index')],
        ['label' => __('admin.dashboard.stats.active_users'), 'value' => (int) $userStats->active, 'href' => route('admin.users.index', ['status' => \App\Models\User::STATUS_ACTIVE])],
        ['label' => __('admin.dashboard.stats.suspended_users'), 'value' => (int) $userStats->suspended, 'href' => route('admin.users.index', ['status' => \App\Models\User::STATUS_SUSPENDED])],
        ['label' => __('admin.dashboard.stats.banned_users'), 'value' => (int) $userStats->banned, 'href' => route('admin.users.index', ['status' => \App\Models\User::STATUS_BANNED])],
        ['label' => __('admin.dashboard.stats.total_listings'), 'value' => (int) $itemStats->total, 'href' => route('admin.listings.index')],
        ['label' => __('admin.dashboard.stats.pending_listings'), 'value' => (int) $itemStats->pending, 'href' => route('admin.listings.pending')],
        ['label' => __('admin.dashboard.stats.active_listings'), 'value' => (int) $itemStats->active, 'href' => route('admin.listings.index', ['status' => \App\Enums\ItemStatus::Active->value])],
        ['label' => __('admin.dashboard.stats.sold_listings'), 'value' => (int) $itemStats->sold, 'href' => route('admin.listings.index', ['status' => \App\Enums\ItemStatus::Sold->value])],
        ['label' => __('admin.dashboard.stats.pending_reports'), 'value' => $pendingReports, 'href' => route('admin.reports.index', ['status' => \App\Models\Report::STATUS_PENDING])],
        ['label' => __('admin.dashboard.stats.pending_exchanges'), 'value' => $pendingExchanges, 'href' => route('admin.exchanges.index', ['status' => \App\Models\ExchangeOffer::STATUS_PENDING])],
        ['label' => __('payments.status.paid_held'), 'value' => (int) $orderStats->held, 'href' => route('admin.orders.index', ['status' => \App\Models\Order::STATUS_PAID_HELD])],
        ['label' => __('payments.status.disputed'), 'value' => (int) $orderStats->disputed, 'href' => route('admin.orders.index', ['status' => \App\Models\Order::STATUS_DISPUTED])],
    ];

    $userStatusStyles = [
        \App\Models\User::STATUS_ACTIVE => 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/10',
        \App\Models\User::STATUS_SUSPENDED => 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/10',
        \App\Models\User::STATUS_BANNED => 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/10',
    ];

    $listingStatusStyles = [
        \App\Enums\ItemStatus::Pending->value => 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/10',
        \App\Enums\ItemStatus::Active->value => 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/10',
        \App\Enums\ItemStatus::Sold->value => 'bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-500/10',
        \App\Enums\ItemStatus::Rejected->value => 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/10',
    ];

    $reportStatusStyles = [
        \App\Models\Report::STATUS_PENDING => 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/10',
        \App\Models\Report::STATUS_REVIEWED => 'bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-500/10',
        \App\Models\Report::STATUS_RESOLVED => 'bg-blue-50 text-blue-700 ring-1 ring-inset ring-blue-600/10',
        \App\Models\Report::STATUS_DISMISSED => 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/10',
    ];
@endphp

<x-admin-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-3">
                    <h2 class="mt-1.5 display-title text-2xl sm:text-[1.75rem]">{{ __('admin.dashboard.heading') }}</h2>
                    @if ($pendingReports > 0)
                        <a href="{{ route('admin.reports.index', ['status' => \App\Models\Report::STATUS_PENDING]) }}" class="mt-1.5 inline-flex items-center gap-1.5 rounded-full bg-rose-50 px-3 py-1 text-xs font-semibold text-rose-700 ring-1 ring-inset ring-rose-600/10 transition hover:bg-rose-100">
                            <span class="relative flex h-1.5 w-1.5">
                                <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-rose-400 opacity-75"></span>
                                <span class="relative inline-flex h-1.5 w-1.5 rounded-full bg-rose-500"></span>
                            </span>
                            {{ number_format($pendingReports) }} {{ __('admin.dashboard.stats.pending_reports') }}
                        </a>
                    @endif
                    @if ($pendingExchanges > 0)
                        <a href="{{ route('admin.exchanges.index', ['status' => \App\Models\ExchangeOffer::STATUS_PENDING]) }}" class="mt-1.5 inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-800 ring-1 ring-inset ring-amber-600/10 transition hover:bg-amber-100">
                            <span class="relative flex h-1.5 w-1.5">
                                <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-amber-400 opacity-75"></span>
                                <span class="relative inline-flex h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                            </span>
                            {{ number_format($pendingExchanges) }} {{ __('admin.dashboard.stats.pending_exchanges') }}
                        </a>
                    @endif
                </div>
                <p class="mt-1 text-sm text-stone">{{ __('admin.dashboard.subheading') }}</p>
            </div>
            <a href="{{ route('admin.listings.pending') }}" class="btn-secondary">
                {{ __('admin.nav.pending') }}
                <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-bold text-amber-700">{{ number_format((int) $itemStats->pending) }}</span>
            </a>
        </div>
    </x-slot>

    <div class="animate-fade-up space-y-6">

        <section class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($statCards as $card)
                <a href="{{ $card['href'] }}" class="card card-hover group p-5">
                    <div class="flex items-start justify-between gap-3">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-stone">{{ $card['label'] }}</p>
                        <span class="rounded-lg bg-slate-50 p-1.5 text-slate-400 transition group-hover:bg-forest/10 group-hover:text-forest">
                            <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                            </svg>
                        </span>
                    </div>
                    <p class="mt-3 font-display text-3xl font-extrabold tracking-tight text-ink">{{ number_format($card['value']) }}</p>
                </a>
            @endforeach
        </section>

        <section class="grid gap-4 sm:grid-cols-2">
            <a href="{{ route('admin.listings.pending') }}" class="card card-hover relative overflow-hidden p-5 sm:p-6">
                <span class="absolute inset-y-0 left-0 w-1 bg-amber-400" aria-hidden="true"></span>
                <div class="flex items-start justify-between gap-4 pl-2">
                    <div>
                        <p class="eyebrow text-amber-600">{{ __('admin.nav.pending') }}</p>
                        <p class="mt-2 font-display text-3xl font-extrabold tracking-tight text-ink">{{ number_format((int) $itemStats->pending) }}</p>
                        <p class="mt-1 text-sm text-stone">{{ __('admin.dashboard.stats.pending_listings') }}</p>
                    </div>
                    <span class="rounded-xl bg-amber-50 p-2.5 text-amber-600">
                        <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                    </span>
                </div>
                <p class="mt-4 pl-2 text-xs font-semibold text-forest transition group-hover:text-forest-deep">{{ __('moderation.review') }} &rarr;</p>
            </a>

            <a href="{{ route('admin.reports.index', ['status' => \App\Models\Report::STATUS_PENDING]) }}" @class([
                'card card-hover relative overflow-hidden p-5 sm:p-6',
                'ring-1 ring-rose-200/70' => $pendingReports > 0,
            ])>
                <span @class(['absolute inset-y-0 left-0 w-1', 'bg-rose-500' => $pendingReports > 0, 'bg-slate-300' => $pendingReports === 0]) aria-hidden="true"></span>
                <div class="flex items-start justify-between gap-4 pl-2">
                    <div>
                        <div class="flex items-center gap-2">
                            <p class="eyebrow {{ $pendingReports > 0 ? 'text-rose-600' : '' }}">{{ __('admin.nav.reports') }}</p>
                            @if ($pendingReports > 0)
                                <span class="inline-flex items-center gap-1 rounded-full bg-rose-50 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-rose-700 ring-1 ring-inset ring-rose-600/10">
                                    <span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span>
                                    {{ number_format($pendingReports) }}
                                </span>
                            @endif
                        </div>
                        <p class="mt-2 font-display text-3xl font-extrabold tracking-tight text-ink">{{ number_format($pendingReports) }}</p>
                        <p class="mt-1 text-sm text-stone">{{ __('admin.dashboard.stats.pending_reports') }}</p>
                    </div>
                    <span @class(['rounded-xl p-2.5', 'bg-rose-50 text-rose-600' => $pendingReports > 0, 'bg-blue-50 text-forest' => $pendingReports === 0])>
                        <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 3v1.5M3 21v-6m0 0 2.77-.693a9 9 0 0 1 6.208.682l.108.054a9 9 0 0 0 6.086.71l3.114-.732a48.524 48.524 0 0 1-.005-10.499l-3.11.732a9 9 0 0 1-6.085-.711l-.108-.054a9 9 0 0 0-6.208-.682L3 4.5M3 15V4.5" />
                        </svg>
                    </span>
                </div>
                <p class="mt-4 pl-2 text-xs font-semibold {{ $pendingReports > 0 ? 'text-rose-700' : 'text-forest' }} transition group-hover:text-forest-deep">{{ __('admin.common.view') }} &rarr;</p>
            </a>
        </section>

        <div class="grid gap-6 xl:grid-cols-3">
            <section class="card card-pad">
                <div class="flex items-center justify-between gap-3">
                    <h3 class="font-display text-lg font-bold text-ink">{{ __('admin.dashboard.recent_users') }}</h3>
                    <a href="{{ route('admin.users.index') }}" class="text-xs font-semibold text-forest hover:text-forest-deep">{{ __('admin.dashboard.view_all') }}</a>
                </div>

                @if ($recentUsers->isEmpty())
                    <p class="mt-4 text-sm text-stone">{{ __('admin.dashboard.empty_users') }}</p>
                @else
                    <ul class="mt-4 divide-y divide-slate-100">
                        @foreach ($recentUsers as $user)
                            <li class="flex items-center justify-between gap-3 py-3">
                                <div class="flex min-w-0 items-center gap-3">
                                    <x-user-avatar :user="$user" size="md" tone="ink" ring="ring-2 ring-white" />
                                    <div class="min-w-0">
                                        <a href="{{ route('admin.users.show', $user) }}" class="block truncate text-sm font-semibold text-ink hover:text-forest">{{ $user->name }}</a>
                                        <p class="mt-0.5 text-xs text-stone">{{ $user->phone }}</p>
                                    </div>
                                </div>
                                <span class="shrink-0 rounded-full bg-slate-100 px-2 py-1 text-[11px] font-semibold text-slate-600">
                                    {{ __('admin.users.roles.'.$user->role) }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section class="card card-pad">
                <div class="flex items-center justify-between gap-3">
                    <h3 class="font-display text-lg font-bold text-ink">{{ __('admin.dashboard.recent_listings') }}</h3>
                    <a href="{{ route('admin.listings.index') }}" class="text-xs font-semibold text-forest hover:text-forest-deep">{{ __('admin.dashboard.view_all') }}</a>
                </div>

                @if ($recentListings->isEmpty())
                    <p class="mt-4 text-sm text-stone">{{ __('admin.dashboard.empty_listings') }}</p>
                @else
                    <ul class="mt-4 divide-y divide-slate-100">
                        @foreach ($recentListings as $item)
                            <li class="flex items-center gap-3 py-3">
                                @if ($item->primaryImage)
                                    <img src="{{ $item->primaryImage->url }}" alt="" class="h-10 w-10 shrink-0 rounded-lg object-cover ring-1 ring-slate-200">
                                @else
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-[10px] text-stone">{{ __('listings.fields.images') }}</span>
                                @endif
                                <div class="min-w-0 flex-1">
                                    <a href="{{ route('admin.listings.show', $item) }}" class="block truncate text-sm font-semibold text-ink hover:text-forest">{{ $item->title }}</a>
                                    <p class="mt-0.5 truncate text-xs text-stone">{{ $item->user?->name }}</p>
                                </div>
                                <span class="badge shrink-0 {{ $listingStatusStyles[$item->status->value] ?? 'bg-slate-100 text-slate-600' }}">
                                    {{ __('listings.status.'.$item->status->value) }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section class="card card-pad">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <h3 class="font-display text-lg font-bold text-ink">{{ __('admin.dashboard.recent_reports') }}</h3>
                        @if ($pendingReports > 0)
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-50 px-2 py-0.5 text-[11px] font-bold text-rose-700 ring-1 ring-inset ring-rose-600/10">
                                <span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span>
                                {{ number_format($pendingReports) }}
                            </span>
                        @endif
                    </div>
                    <a href="{{ route('admin.reports.index') }}" class="text-xs font-semibold text-forest hover:text-forest-deep">{{ __('admin.dashboard.view_all') }}</a>
                </div>

                @if ($recentReports->isEmpty())
                    <p class="mt-4 text-sm text-stone">{{ __('admin.dashboard.empty_reports') }}</p>
                @else
                    <ul class="mt-4 divide-y divide-slate-100">
                        @foreach ($recentReports as $report)
                            <li class="py-3">
                                <a href="{{ route('admin.reports.show', $report) }}" class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-ink">{{ __('reports.reasons.'.$report->reason) }}</p>
                                        <p class="mt-0.5 truncate text-xs text-stone">
                                            {{ $report->item?->title ?? $report->reportedUser?->name ?? __('admin.reports.targets.conversation') }}
                                        </p>
                                    </div>
                                    <span class="badge shrink-0 {{ $reportStatusStyles[$report->status] ?? 'bg-slate-100 text-slate-600' }}">
                                        {{ __('admin.reports.statuses.'.$report->status) }}
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>

        <section class="card card-pad">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h3 class="font-display text-base font-semibold text-ink">{{ __('admin.title') }}</h3>
                <a href="{{ route('admin.settings.edit') }}" class="text-xs font-semibold text-forest hover:text-forest-deep">{{ __('admin.nav.settings') }}</a>
            </div>
            <div class="mt-4 flex flex-wrap gap-2">
                <a href="{{ route('admin.users.index') }}" class="chip hover:border-slate-300 hover:text-ink">{{ __('admin.nav.users') }}</a>
                <a href="{{ route('admin.listings.index') }}" class="chip hover:border-slate-300 hover:text-ink">{{ __('admin.nav.listings') }}</a>
                <a href="{{ route('admin.listings.pending') }}" class="chip hover:border-slate-300 hover:text-ink">{{ __('admin.nav.pending') }}</a>
                <a href="{{ route('admin.reports.index') }}" class="chip hover:border-slate-300 hover:text-ink">{{ __('admin.nav.reports') }}</a>
                <a href="{{ route('admin.orders.index') }}" class="chip hover:border-slate-300 hover:text-ink">{{ __('admin.nav.orders') }}</a>
                <a href="{{ route('admin.settings.edit') }}" class="chip hover:border-slate-300 hover:text-ink">{{ __('admin.nav.settings') }}</a>
                <a href="{{ route('marketplace.index') }}" class="chip ms-auto hover:border-slate-300 hover:text-ink">{{ __('admin.nav.marketplace') }}</a>
            </div>
        </section>
    </div>
</x-admin-layout>
