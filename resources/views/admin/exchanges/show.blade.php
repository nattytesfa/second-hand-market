@php
    $statusStyles = [
        'pending' => 'bg-amber-50 text-amber-800 ring-amber-200',
        'accepted' => 'bg-emerald-50 text-emerald-800 ring-emerald-200',
        'declined' => 'bg-rose-50 text-rose-700 ring-rose-200',
        'cancelled' => 'bg-slate-100 text-slate-700 ring-slate-200',
    ];
@endphp

<x-admin-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="flex flex-wrap items-center gap-3">
                <h2 class="mt-1.5 display-title text-2xl sm:text-[1.75rem]">#{{ $offer->id }} · {{ __('admin.exchanges.heading') }}</h2>
                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 {{ $statusStyles[$offer->status] ?? 'bg-slate-100 text-slate-700 ring-slate-200' }}">
                    {{ __('exchanges.status.'.$offer->status) }}
                </span>
            </div>
            <a href="{{ route('admin.exchanges.index') }}" class="btn-secondary">{{ __('admin.exchanges.back_to_exchanges') }}</a>
        </div>
    </x-slot>

    <div class="animate-fade-up space-y-6">
        <div class="grid gap-6 lg:grid-cols-2">
            @foreach ([
                ['label' => __('admin.exchanges.requested_item'), 'item' => $offer->requestedItem, 'user' => $offer->receiver],
                ['label' => __('admin.exchanges.offered_item'), 'item' => $offer->offeredItem, 'user' => $offer->requester],
            ] as $side)
                <section class="card card-pad sm:p-6">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-stone">{{ $side['label'] }}</p>
                    @if ($side['item'])
                        <div class="mt-4 flex flex-wrap items-start gap-4">
                            @if ($side['item']->primaryImage)
                                <img src="{{ $side['item']->primaryImage->url }}" alt="" class="h-20 w-20 rounded-xl object-cover ring-1 ring-slate-200">
                            @else
                                <span class="flex h-20 w-20 items-center justify-center rounded-xl bg-slate-100 text-xs text-stone">{{ __('listings.fields.images') }}</span>
                            @endif
                            <div class="min-w-0 flex-1">
                                <a href="{{ route('admin.listings.show', $side['item']) }}" class="block font-semibold text-ink hover:text-forest">{{ $side['item']->title }}</a>
                                <p class="mt-1 text-sm text-stone">{{ __('listings.status.'.$side['item']->status->value) }} · {{ number_format((float) $side['item']->price, 2) }} ETB</p>
                                <p class="mt-1 text-xs text-stone">{{ $side['user']?->name ?? __('admin.common.not_available') }} · {{ $side['user']?->phone }}</p>
                                @if ($side['user'])
                                    <a href="{{ route('admin.users.show', $side['user']) }}" class="mt-2 inline-block text-xs font-semibold text-forest hover:text-forest-deep">{{ __('admin.exchanges.view_account') }} &rarr;</a>
                                @endif
                            </div>
                        </div>
                    @else
                        <p class="mt-4 text-sm text-stone">{{ __('exchanges.labels.deleted_item') }}</p>
                    @endif
                </section>
            @endforeach
        </div>

        <section class="card card-pad sm:p-6">
            <h3 class="font-display text-base font-semibold text-ink">{{ __('admin.exchanges.details') }}</h3>
            <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                <div class="rounded-xl bg-slate-50/80 px-4 py-3">
                    <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone">{{ __('admin.common.status') }}</dt>
                    <dd class="mt-1 font-semibold text-ink">{{ __('exchanges.status.'.$offer->status) }}</dd>
                </div>
                <div class="rounded-xl bg-slate-50/80 px-4 py-3">
                    <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone">{{ __('admin.common.created') }}</dt>
                    <dd class="mt-1 font-semibold text-ink">{{ $offer->created_at?->translatedFormat('M j, Y H:i') }}</dd>
                </div>
                @if ($offer->responded_at)
                    <div class="rounded-xl bg-slate-50/80 px-4 py-3">
                        <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone">{{ __('admin.exchanges.responded_at') }}</dt>
                        <dd class="mt-1 font-semibold text-ink">{{ $offer->responded_at->translatedFormat('M j, Y H:i') }}</dd>
                    </div>
                @endif
            </dl>

            <h3 class="mt-6 font-display text-sm font-semibold text-ink">{{ __('exchanges.labels.message') }}</h3>
            <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-stone">{{ $offer->message ?: __('admin.reports.no_description') }}</p>
        </section>

        @if ($offer->isPending())
            <section class="rounded-2xl border border-amber-200 bg-amber-50/70 p-5">
                <h3 class="font-display text-base font-semibold text-amber-900">{{ __('admin.exchanges.moderation') }}</h3>
                <p class="mt-2 text-xs leading-relaxed text-amber-800">{{ __('admin.exchanges.cancel_help') }}</p>
                <form method="POST" action="{{ route('admin.exchanges.cancel', $offer) }}" class="mt-4" onsubmit="return confirm(@js(__('admin.exchanges.confirm_cancel')))">
                    @csrf
                    <button type="submit" class="btn-danger">
                        {{ __('admin.exchanges.cancel_offer') }}
                    </button>
                </form>
            </section>
        @endif
    </div>
</x-admin-layout>
