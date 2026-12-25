@php
    $canResolve = in_array($order->status, [\App\Models\Order::STATUS_PAID_HELD, \App\Models\Order::STATUS_DISPUTED], true);
@endphp

<x-admin-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="eyebrow">{{ __('payments.title.admin_orders') }}</p>
                <h2 class="mt-1.5 display-title text-2xl sm:text-[1.75rem]">{{ __('payments.title.admin_order', ['id' => $order->id]) }}</h2>
                <p class="mt-1 text-sm text-stone">{{ $order->created_at?->translatedFormat('M j, Y · H:i') }}</p>
            </div>
            <a href="{{ route('admin.orders.index') }}" class="btn-secondary">{{ __('admin.nav.orders') }}</a>
        </div>
    </x-slot>

    <div class="animate-fade-up space-y-6">
        <div class="grid gap-6 lg:grid-cols-3">
            <section class="space-y-6 lg:col-span-2">
                <div class="card card-pad sm:p-8">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-payment.status-badge :status="$order->status" />
                        @if ($order->escrow)
                            <span class="badge {{ \App\Support\PaymentPresentation::escrowStatusClass($order->escrow->status) }}">
                                {{ __('payments.labels.escrow') }}: {{ __('payments.escrow_status.'.$order->escrow->status) }}
                            </span>
                        @endif
                    </div>

                    <div class="mt-5 flex items-center gap-4">
                        <a href="{{ $order->item ? route('items.show', $order->item) : '#' }}" class="h-16 w-16 shrink-0 overflow-hidden rounded-xl bg-fog">
                            @if ($order->item?->primaryImage)
                                <img src="{{ $order->item->primaryImage->url }}" alt="" class="h-full w-full object-cover">
                            @else
                                <span class="flex h-full w-full items-center justify-center text-[10px] text-stone">{{ __('listings.fields.images') }}</span>
                            @endif
                        </a>
                        <div class="min-w-0">
                            <p class="truncate font-display text-lg font-bold text-ink">{{ $order->item?->title ?? __('payments.labels.item') }}</p>
                            <p class="mt-0.5 text-sm font-bold text-forest">{{ number_format((float) $order->amount, 2) }} {{ $order->currency }}</p>
                        </div>
                    </div>

                    <dl class="mt-6 grid gap-3 text-sm sm:grid-cols-2">
                        <div class="rounded-xl bg-slate-50/80 px-4 py-3">
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone">{{ __('payments.labels.buyer') }}</dt>
                            <dd class="mt-1 font-semibold text-ink">{{ $order->buyer?->name }}</dd>
                            <dd class="mt-0.5 text-xs text-stone">{{ $order->buyer?->phone }}</dd>
                        </div>
                        <div class="rounded-xl bg-slate-50/80 px-4 py-3">
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone">{{ __('payments.labels.seller') }}</dt>
                            <dd class="mt-1 font-semibold text-ink">{{ $order->seller?->name }}</dd>
                            <dd class="mt-0.5 text-xs text-stone">{{ $order->seller?->phone }}</dd>
                        </div>
                        <div class="rounded-xl bg-slate-50/80 px-4 py-3">
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone">{{ __('payments.labels.payment_reference') }}</dt>
                            <dd class="mt-1 break-all font-mono text-xs font-semibold text-ink">{{ $order->payment_reference }}</dd>
                        </div>
                        <div class="rounded-xl bg-slate-50/80 px-4 py-3">
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone">{{ __('payments.labels.chapa_reference') }}</dt>
                            <dd class="mt-1 break-all font-mono text-xs font-semibold text-ink">{{ $order->provider_transaction_id ?? __('payments.labels.no_note') }}</dd>
                        </div>
                    </dl>

                    <h3 class="mt-6 font-display text-lg font-bold text-ink">{{ __('payments.labels.details') }}</h3>
                    <dl class="mt-3 grid gap-0 text-sm">
                        @foreach ([
                            'created' => $order->created_at,
                            'expires_at' => $order->payment_expires_at,
                            'paid_at' => $order->paid_at,
                            'confirmed_at' => $order->buyer_confirmed_at,
                            'released_at' => $order->released_at,
                            'refunded_at' => $order->refunded_at,
                            'cancelled_at' => $order->cancelled_at,
                        ] as $label => $timestamp)
                            @if ($timestamp)
                                <div class="flex justify-between gap-4 border-b border-slate-100 py-2.5">
                                    <dt class="text-stone">{{ __('payments.labels.'.$label) }}</dt>
                                    <dd class="font-semibold text-ink">{{ $timestamp->translatedFormat('M j, Y · H:i') }}</dd>
                                </div>
                            @endif
                        @endforeach
                        @if ($order->resolution_note)
                            <div class="flex justify-between gap-4 border-b border-slate-100 py-2.5">
                                <dt class="text-stone">{{ __('payments.labels.resolution_note') }}</dt>
                                <dd class="max-w-sm text-right font-semibold text-ink">{{ $order->resolution_note }}</dd>
                            </div>
                        @endif
                        @if ($order->resolvedByAdmin)
                            <div class="flex justify-between gap-4 py-2.5">
                                <dt class="text-stone">{{ __('payments.labels.resolved_by') }}</dt>
                                <dd class="font-semibold text-ink">{{ $order->resolvedByAdmin->name }}</dd>
                            </div>
                        @endif
                    </dl>
                </div>
            </section>

            <aside class="space-y-6">
                <div class="card card-pad">
                    <h3 class="font-display text-base font-semibold text-ink">{{ __('admin.reports.review_actions') }}</h3>
                    <p class="mt-2 text-xs leading-relaxed text-stone">{{ __('payments.help.guarantee') }}</p>

                    @if ($order->status === \App\Models\Order::STATUS_PAID_HELD)
                        <form method="POST" action="{{ route('admin.orders.dispute', $order) }}" class="mt-4">
                            @csrf
                            <button type="submit" class="btn-secondary w-full">{{ __('payments.actions.mark_disputed') }}</button>
                        </form>
                    @endif

                    @if ($canResolve)
                        <form method="POST" action="{{ route('admin.orders.release', $order) }}" class="mt-4 space-y-3 border-t border-slate-100 pt-4">
                            @csrf
                            <div>
                                <label for="release-note" class="field-label text-xs">{{ __('payments.labels.note') }}</label>
                                <textarea id="release-note" name="note" rows="2" class="input mt-1.5 text-sm" placeholder="{{ __('payments.labels.note_placeholder') }}">{{ old('note') }}</textarea>
                                <x-input-error :messages="$errors->get('note')" />
                            </div>
                            <button type="submit" class="btn-primary w-full">{{ __('payments.actions.release_to_seller') }}</button>
                        </form>

                        <form method="POST" action="{{ route('admin.orders.refund', $order) }}" class="mt-4 space-y-3 border-t border-slate-100 pt-4" onsubmit="return confirm(@json(__('payments.help.refund_prompt')));">
                            @csrf
                            <div>
                                <label for="refund-note" class="field-label text-xs">{{ __('payments.labels.note') }}</label>
                                <textarea id="refund-note" name="note" rows="2" class="input mt-1.5 text-sm" placeholder="{{ __('payments.labels.note_placeholder') }}">{{ old('note') }}</textarea>
                                <x-input-error :messages="$errors->get('note')" />
                            </div>
                            <button type="submit" class="btn-danger w-full">{{ __('payments.actions.refund_buyer') }}</button>
                        </form>
                    @else
                        <p class="mt-4 rounded-xl bg-slate-50 px-3.5 py-3 text-xs font-medium text-stone">
                            {{ __('payments.status.'.$order->status) }}
                        </p>
                    @endif
                </div>
            </aside>
        </div>
    </div>
</x-admin-layout>
