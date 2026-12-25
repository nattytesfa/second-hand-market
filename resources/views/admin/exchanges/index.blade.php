<x-admin-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h2 class="mt-1.5 display-title text-2xl sm:text-[1.75rem]">{{ __('admin.exchanges.heading') }}</h2>
                <p class="mt-1 text-sm text-stone">{{ __('admin.exchanges.subheading') }}</p>
            </div>
            @if ($stats['pending'] > 0)
                <a href="{{ route('admin.exchanges.index', ['status' => \App\Models\ExchangeOffer::STATUS_PENDING]) }}" class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-800 ring-1 ring-inset ring-amber-600/10">
                    <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                    {{ number_format($stats['pending']) }} {{ __('exchanges.status.pending') }}
                </a>
            @endif
        </div>
    </x-slot>

    <div class="animate-fade-up space-y-6">
        @if ($notices->isNotEmpty())
            <section class="rounded-2xl border border-blue-200 bg-blue-50/70 p-4 sm:p-5">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-blue-700">{{ __('admin.exchanges.recent_activity') }}</p>
                <ul class="mt-2 space-y-1.5 text-sm text-blue-950">
                    @foreach ($notices as $notice)
                        @php
                            $data = $notice->data;
                            $event = $data['event'] ?? 'created';
                        @endphp
                        <li class="flex flex-wrap items-center gap-2">
                            <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-blue-500"></span>
                            <span>{{ __('admin.exchanges.notifications.'.$event, $data) }}</span>
                            @if (! empty($data['exchange_offer_id']))
                                <a href="{{ route('admin.exchanges.show', $data['exchange_offer_id']) }}" class="text-xs font-semibold text-blue-700 hover:text-blue-900">{{ __('admin.common.view') }} &rarr;</a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ([
                'pending' => 'text-amber-700',
                'accepted' => 'text-emerald-700',
                'declined' => 'text-rose-700',
                'cancelled' => 'text-slate-600',
            ] as $option => $class)
                <a
                    href="{{ route('admin.exchanges.index', ['status' => $option]) }}"
                    @class(['card card-pad transition hover:border-forest/25', 'ring-1 ring-forest/20' => $status === $option])
                >
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-stone">{{ __('exchanges.status.'.$option) }}</p>
                    <p class="mt-3 font-display text-3xl font-extrabold {{ $class }}">{{ number_format($stats[$option]) }}</p>
                </a>
            @endforeach
        </section>

        <div class="card card-pad">
            <form method="GET" action="{{ route('admin.exchanges.index') }}" class="flex flex-wrap items-end gap-3">
                <div class="min-w-[220px] flex-1">
                    <label for="admin-exchange-q" class="field-label text-xs">{{ __('admin.common.search') }}</label>
                    <input id="admin-exchange-q" type="search" name="q" value="{{ $q }}" maxlength="100"
                           placeholder="{{ __('admin.exchanges.search_placeholder') }}" class="input-sm mt-1 w-full">
                </div>
                <div>
                    <label for="admin-exchange-status" class="field-label text-xs">{{ __('admin.common.status') }}</label>
                    <select id="admin-exchange-status" name="status" class="input-sm mt-1 w-52">
                        <option value="">{{ __('admin.common.all_statuses') }}</option>
                        @foreach ($statuses as $option)
                            <option value="{{ $option }}" @selected($status === $option)>{{ __('exchanges.status.'.$option) }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn-primary !py-2">{{ __('admin.common.apply') }}</button>
                @if ($q || $status)
                    <a href="{{ route('admin.exchanges.index') }}" class="btn-secondary !py-2">{{ __('admin.common.reset') }}</a>
                @endif
            </form>
        </div>

        <section class="card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                <h3 class="font-display text-base font-semibold text-ink">{{ __('admin.exchanges.offers') }}</h3>
                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-stone">{{ number_format($offers->total()) }}</span>
            </div>

            @if ($offers->isEmpty())
                <div class="px-6 py-14 text-center">
                    <p class="text-sm text-stone">{{ __('admin.exchanges.empty') }}</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>{{ __('admin.exchanges.offer') }}</th>
                                <th>{{ __('admin.exchanges.requested_item') }}</th>
                                <th>{{ __('admin.exchanges.offered_item') }}</th>
                                <th>{{ __('admin.exchanges.participants') }}</th>
                                <th>{{ __('admin.common.status') }}</th>
                                <th>{{ __('admin.common.created') }}</th>
                                <th class="text-right">{{ __('admin.common.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($offers as $offer)
                                <tr>
                                    <td class="font-mono text-xs font-semibold text-ink">#{{ $offer->id }}</td>
                                    <td class="font-semibold text-ink">{{ $offer->requestedItem?->title ?? __('exchanges.labels.deleted_item') }}</td>
                                    <td class="font-semibold text-ink">{{ $offer->offeredItem?->title ?? __('exchanges.labels.deleted_item') }}</td>
                                    <td class="text-xs text-stone">
                                        <span class="block">{{ __('exchanges.labels.from') }}: {{ $offer->requester?->name ?? __('admin.common.not_available') }}</span>
                                        <span class="block">{{ __('exchanges.labels.to') }}: {{ $offer->receiver?->name ?? __('admin.common.not_available') }}</span>
                                    </td>
                                    <td>
                                        <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $offer->status === 'pending' ? 'bg-amber-50 text-amber-800' : ($offer->status === 'accepted' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600') }}">
                                            {{ __('exchanges.status.'.$offer->status) }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap text-xs text-stone">{{ $offer->created_at?->translatedFormat('M j, Y · H:i') }}</td>
                                    <td class="text-right">
                                        <a href="{{ route('admin.exchanges.show', $offer) }}" class="text-xs font-semibold text-forest hover:text-forest-deep">{{ __('admin.common.view') }}</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        @if ($offers->isNotEmpty())
            <div>{{ $offers->links() }}</div>
        @endif
    </div>
</x-admin-layout>
