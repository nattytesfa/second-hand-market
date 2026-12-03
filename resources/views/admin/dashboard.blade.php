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
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm font-medium uppercase tracking-wider text-forest-soft">{{ __('admin.eyebrow') }}</p>
            <h2 class="mt-1 font-display text-2xl font-bold leading-tight text-ink">{{ __('admin.dashboard.heading') }}</h2>
            <p class="mt-1 text-sm text-stone">{{ __('admin.dashboard.subheading') }}</p>
        </div>
    </x-slot>

    <div class="py-10 sm:py-12">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @include('admin.partials.nav')

            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($statCards as $card)
                    <a href="{{ $card['href'] }}" class="group rounded-panel border border-forest/10 bg-white/90 p-5 shadow-soft transition hover:-translate-y-0.5 hover:border-forest/25">
                        <p class="text-xs font-semibold uppercase tracking-wider text-stone">{{ $card['label'] }}</p>
                        <p class="mt-3 font-display text-3xl font-extrabold text-forest">{{ number_format($card['value']) }}</p>
                    </a>
                @endforeach
            </div>

            <div class="grid gap-6 xl:grid-cols-3">
                <section class="rounded-panel border border-forest/10 bg-white/90 p-5 shadow-soft sm:p-6">
                    <div class="flex items-center justify-between gap-3">
                        <h3 class="font-display text-lg font-bold text-ink">{{ __('admin.dashboard.recent_users') }}</h3>
                        <a href="{{ route('admin.users.index') }}" class="text-xs font-semibold text-forest hover:text-forest-deep">{{ __('admin.dashboard.view_all') }}</a>
                    </div>

                    @if ($recentUsers->isEmpty())
                        <p class="mt-4 text-sm text-stone">{{ __('admin.dashboard.empty_users') }}</p>
                    @else
                        <ul class="mt-4 divide-y divide-forest/10">
                            @foreach ($recentUsers as $user)
                                <li class="flex items-center justify-between gap-3 py-3">
                                    <div class="min-w-0">
                                        <a href="{{ route('admin.users.show', $user) }}" class="block truncate text-sm font-semibold text-ink hover:text-forest">{{ $user->name }}</a>
                                        <p class="mt-0.5 text-xs text-stone">{{ $user->phone }}</p>
                                    </div>
                                    <span class="shrink-0 rounded-lg bg-mist px-2 py-1 text-[11px] font-semibold text-stone">
                                        {{ __('admin.users.roles.'.$user->role) }}
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                <section class="rounded-panel border border-forest/10 bg-white/90 p-5 shadow-soft sm:p-6">
                    <div class="flex items-center justify-between gap-3">
                        <h3 class="font-display text-lg font-bold text-ink">{{ __('admin.dashboard.recent_listings') }}</h3>
                        <a href="{{ route('admin.listings.index') }}" class="text-xs font-semibold text-forest hover:text-forest-deep">{{ __('admin.dashboard.view_all') }}</a>
                    </div>

                    @if ($recentListings->isEmpty())
                        <p class="mt-4 text-sm text-stone">{{ __('admin.dashboard.empty_listings') }}</p>
                    @else
                        <ul class="mt-4 divide-y divide-forest/10">
                            @foreach ($recentListings as $item)
                                <li class="flex items-center gap-3 py-3">
                                    @if ($item->primaryImage)
                                        <img src="{{ $item->primaryImage->url }}" alt="" class="h-10 w-10 shrink-0 rounded-lg object-cover">
                                    @else
                                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-fog text-[10px] text-stone">{{ __('listings.fields.images') }}</span>
                                    @endif
                                    <div class="min-w-0 flex-1">
                                        <a href="{{ route('admin.listings.show', $item) }}" class="block truncate text-sm font-semibold text-ink hover:text-forest">{{ $item->title }}</a>
                                        <p class="mt-0.5 truncate text-xs text-stone">{{ $item->user?->name }} · {{ __('listings.status.'.$item->status->value) }}</p>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                <section class="rounded-panel border border-forest/10 bg-white/90 p-5 shadow-soft sm:p-6">
                    <div class="flex items-center justify-between gap-3">
                        <h3 class="font-display text-lg font-bold text-ink">{{ __('admin.dashboard.recent_reports') }}</h3>
                        <a href="{{ route('admin.reports.index') }}" class="text-xs font-semibold text-forest hover:text-forest-deep">{{ __('admin.dashboard.view_all') }}</a>
                    </div>

                    @if ($recentReports->isEmpty())
                        <p class="mt-4 text-sm text-stone">{{ __('admin.dashboard.empty_reports') }}</p>
                    @else
                        <ul class="mt-4 divide-y divide-forest/10">
                            @foreach ($recentReports as $report)
                                <li class="py-3">
                                    <a href="{{ route('admin.reports.show', $report) }}" class="flex items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-semibold text-ink">{{ __('reports.reasons.'.$report->reason) }}</p>
                                            <p class="mt-0.5 truncate text-xs text-stone">
                                                {{ $report->item?->title ?? $report->reportedUser?->name ?? __('admin.reports.targets.conversation') }}
                                            </p>
                                        </div>
                                        <span class="shrink-0 rounded-lg bg-mist px-2 py-1 text-[11px] font-semibold text-stone">
                                            {{ __('admin.reports.statuses.'.$report->status) }}
                                        </span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            </div>
        </div>
    </div>
</x-app-layout>
