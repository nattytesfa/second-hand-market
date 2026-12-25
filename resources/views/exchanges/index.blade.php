<x-app-layout :title="__('exchanges.page.title')">
    <x-slot name="header">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="eyebrow">{{ __('exchanges.page.eyebrow') }}</p>
                <h1 class="mt-2 display-title text-xl sm:text-2xl">{{ __('exchanges.page.heading') }}</h1>
                <p class="mt-2 max-w-2xl text-sm text-stone">{{ __('exchanges.page.subtitle') }}</p>
            </div>
        </div>
    </x-slot>

    <div class="space-y-6">
        <div class="card card-pad">
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('exchanges.index', ['direction' => 'received', 'status' => $status]) }}"
                   @class(['btn-secondary px-4 py-2 text-sm', 'bg-primary text-white border-primary hover:bg-primary-dark hover:text-white' => $direction === 'received'])>
                    {{ __('exchanges.tabs.received') }}
                </a>
                <a href="{{ route('exchanges.index', ['direction' => 'sent', 'status' => $status]) }}"
                   @class(['btn-secondary px-4 py-2 text-sm', 'bg-primary text-white border-primary hover:bg-primary-dark hover:text-white' => $direction === 'sent'])>
                    {{ __('exchanges.tabs.sent') }}
                </a>
            </div>

            <form method="GET" action="{{ route('exchanges.index') }}" class="mt-4 flex flex-wrap items-end gap-3">
                <input type="hidden" name="direction" value="{{ $direction }}">
                <div>
                    <label for="exchange-status" class="field-label text-xs">{{ __('exchanges.fields.status') }}</label>
                    <select id="exchange-status" name="status" class="input-sm mt-1 min-w-[180px]">
                        <option value="">{{ __('exchanges.filters.all_statuses') }}</option>
                        @foreach ($statuses as $s)
                            <option value="{{ $s }}" @selected($status === $s)>{{ __('exchanges.status.'.$s) }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn-secondary px-4 py-2 text-sm">{{ __('exchanges.actions.filter') }}</button>
            </form>
        </div>

        @if ($offers->isEmpty())
            <div class="card card-pad text-center">
                <p class="font-semibold text-ink">{{ __('exchanges.empty.title') }}</p>
                <p class="mt-2 text-sm text-stone">{{ $direction === 'sent' ? __('exchanges.empty.sent') : __('exchanges.empty.received') }}</p>
                <a href="{{ route('marketplace.index') }}" class="btn-primary mt-4">{{ __('marketplace.actions.browse') }}</a>
            </div>
        @else
            <div class="space-y-4">
                @foreach ($offers as $offer)
                    @php
                        $isReceiver = $offer->receiver_id === auth()->id();
                        $otherUser = $isReceiver ? $offer->requester : $offer->receiver;
                        $statusStyles = [
                            'pending' => 'bg-amber-50 text-amber-800 ring-amber-200',
                            'accepted' => 'bg-emerald-50 text-emerald-800 ring-emerald-200',
                            'declined' => 'bg-red-50 text-red-700 ring-red-200',
                            'cancelled' => 'bg-slate-100 text-slate-700 ring-slate-200',
                        ];
                    @endphp
                    <article class="card card-pad">
                        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 {{ $statusStyles[$offer->status] ?? 'bg-slate-100 text-slate-700 ring-slate-200' }}">
                                        {{ __('exchanges.status.'.$offer->status) }}
                                    </span>
                                    <span class="text-xs text-stone">{{ $offer->created_at?->diffForHumans() }}</span>
                                </div>

                                <p class="mt-3 text-sm text-stone">
                                    <span class="font-semibold text-ink">{{ $isReceiver ? __('exchanges.labels.from') : __('exchanges.labels.to') }}:</span>
                                    {{ $otherUser?->name ?? __('exchanges.labels.user') }}
                                </p>

                                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                                    <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-3">
                                        <p class="text-[11px] font-semibold uppercase tracking-wide text-stone">{{ __('exchanges.labels.their_item_wanted') }}</p>
                                        @if($offer->requestedItem)
                                            <a href="{{ route('items.show', ['item' => $offer->requestedItem, 'slug' => $offer->requestedItem->publicSlug()]) }}" class="mt-1 block text-sm font-semibold text-ink hover:text-primary">
                                                {{ $offer->requestedItem->title }}
                                            </a>
                                        @else
                                            <p class="mt-1 block text-sm font-semibold text-stone">{{ __('exchanges.labels.deleted_item') }}</p>
                                        @endif
                                        <p class="mt-1 text-xs text-stone">{{ $offer->requestedItem ? number_format((float) $offer->requestedItem->price).' '.config('marketplace.currency', 'ETB') : '' }}</p>
                                    </div>
                                    <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-3">
                                        <p class="text-[11px] font-semibold uppercase tracking-wide text-stone">{{ __('exchanges.labels.item_offered') }}</p>
                                        @if($offer->offeredItem)
                                            <a href="{{ route('items.show', ['item' => $offer->offeredItem, 'slug' => $offer->offeredItem->publicSlug()]) }}" class="mt-1 block text-sm font-semibold text-ink hover:text-primary">
                                                {{ $offer->offeredItem->title }}
                                            </a>
                                        @else
                                            <p class="mt-1 block text-sm font-semibold text-stone">{{ __('exchanges.labels.deleted_item') }}</p>
                                        @endif
                                        <p class="mt-1 text-xs text-stone">{{ $offer->offeredItem ? number_format((float) $offer->offeredItem->price).' '.config('marketplace.currency', 'ETB') : '' }}</p>
                                    </div>
                                </div>

                                @if ($offer->message)
                                    <div class="mt-3 rounded-xl bg-white border border-slate-100 px-3 py-2.5">
                                        <p class="text-[11px] font-semibold uppercase tracking-wide text-stone">{{ __('exchanges.labels.message') }}</p>
                                        <p class="mt-1 text-sm text-ink whitespace-pre-line">{{ $offer->message }}</p>
                                    </div>
                                @endif
                            </div>

                            <div class="flex shrink-0 flex-wrap gap-2 lg:flex-col lg:items-stretch">
                                @if ($offer->isPending() && $isReceiver)
                                    <form method="POST" action="{{ route('exchange-offers.accept', $offer) }}">
                                        @csrf
                                        <button type="submit" class="btn-primary w-full px-4 py-2 text-sm">{{ __('exchanges.actions.accept') }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('exchange-offers.decline', $offer) }}">
                                        @csrf
                                        <button type="submit" class="btn-secondary w-full px-4 py-2 text-sm">{{ __('exchanges.actions.decline') }}</button>
                                    </form>
                                @elseif ($offer->isPending() && ! $isReceiver)
                                    <form method="POST" action="{{ route('exchange-offers.cancel', $offer) }}">
                                        @csrf
                                        <button type="submit" class="btn-secondary w-full px-4 py-2 text-sm">{{ __('exchanges.actions.cancel') }}</button>
                                    </form>
                                @else
                                    <span class="text-xs text-stone">
                                        {{ $offer->responded_at ? __('exchanges.labels.responded_at', ['time' => $offer->responded_at->diffForHumans()]) : '' }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="mt-4">
                {{ $offers->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
