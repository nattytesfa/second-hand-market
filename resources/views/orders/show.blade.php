@php
    $user = Auth::user();
    $isBuyer = (int) $order->buyer_id === (int) $user->id;
    $isSeller = (int) $order->seller_id === (int) $user->id;
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <a href="{{ route('orders.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-forest transition hover:text-forest-deep">
                    <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                    </svg>
                    {{ __('payments.labels.my_orders') }}
                </a>
                <h2 class="display-title mt-1.5 text-2xl leading-tight sm:text-[1.75rem]">
                    {{ __('payments.title.order', ['id' => $order->id]) }}
                </h2>
                <p class="mt-1 text-sm text-stone">{{ $order->created_at?->translatedFormat('M j, Y · H:i') }}</p>
            </div>
            <x-payment.status-badge :status="$order->status" />
        </div>
    </x-slot>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)] lg:items-start">
        <div class="space-y-6">
            <section class="card card-pad animate-fade-up">
                <p class="eyebrow">{{ __('payments.labels.item') }}</p>
                <div class="mt-4 flex items-center gap-4">
                    <a href="{{ $order->item ? route('items.show', $order->item) : '#' }}" class="h-16 w-16 shrink-0 overflow-hidden rounded-xl bg-fog">
                        @if ($order->item?->primaryImage)
                            <img src="{{ $order->item->primaryImage->url }}" alt="" class="h-full w-full object-cover">
                        @else
                            <span class="flex h-full w-full items-center justify-center text-[10px] text-stone">{{ __('listings.fields.images') }}</span>
                        @endif
                    </a>
                    <div class="min-w-0">
                        <p class="truncate font-display text-lg font-bold text-ink">{{ $order->item?->title ?? __('payments.labels.item') }}</p>
                        <p class="mt-0.5 text-sm font-bold text-forest">
                            {{ number_format((float) $order->amount, 2) }} {{ $order->currency }}
                        </p>
                    </div>
                </div>

                <dl class="mt-6 grid gap-0 text-sm">
                    <div class="flex justify-between gap-4 border-b border-slate-100 py-3">
                        <dt class="text-stone">{{ __('payments.labels.buyer') }}</dt>
                        <dd class="font-semibold text-ink">{{ $order->buyer?->name }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 border-b border-slate-100 py-3">
                        <dt class="text-stone">{{ __('payments.labels.seller') }}</dt>
                        <dd class="font-semibold text-ink">{{ $order->seller?->name }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 border-b border-slate-100 py-3">
                        <dt class="text-stone">{{ __('payments.labels.payment_provider') }}</dt>
                        <dd class="font-semibold text-ink">{{ __('payments.provider') }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 border-b border-slate-100 py-3">
                        <dt class="text-stone">{{ __('payments.labels.payment_reference') }}</dt>
                        <dd class="font-mono text-xs font-semibold text-ink">{{ $order->payment_reference }}</dd>
                    </div>
                    @if ($order->provider_transaction_id)
                        <div class="flex justify-between gap-4 border-b border-slate-100 py-3">
                            <dt class="text-stone">{{ __('payments.labels.chapa_reference') }}</dt>
                            <dd class="font-mono text-xs font-semibold text-ink">{{ $order->provider_transaction_id }}</dd>
                        </div>
                    @endif
                    <div class="flex justify-between gap-4 py-3">
                        <dt class="text-stone">{{ __('payments.labels.escrow') }}</dt>
                        <dd>
                            @if ($order->escrow)
                                <span class="badge {{ \App\Support\PaymentPresentation::escrowStatusClass($order->escrow->status) }}">
                                    {{ __('payments.escrow_status.'.$order->escrow->status) }}
                                </span>
                                <span class="ms-2 font-semibold text-ink">{{ number_format((float) $order->escrow->amount, 2) }} {{ $order->currency }}</span>
                            @else
                                <span class="text-stone">{{ __('payments.labels.no_note') }}</span>
                            @endif
                        </dd>
                    </div>
                </dl>
            </section>

            <section class="card card-pad animate-fade-up delay-1">
                <h3 class="font-display text-base font-semibold text-ink">{{ __('payments.labels.details') }}</h3>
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
                            <dd class="max-w-xs text-right font-semibold text-ink">{{ $order->resolution_note }}</dd>
                        </div>
                    @endif
                    @if ($order->resolvedByAdmin)
                        <div class="flex justify-between gap-4 py-2.5">
                            <dt class="text-stone">{{ __('payments.labels.resolved_by') }}</dt>
                            <dd class="font-semibold text-ink">{{ $order->resolvedByAdmin->name }}</dd>
                        </div>
                    @endif
                </dl>
            </section>
        </div>

        <aside class="space-y-5">
            <section class="card card-pad animate-fade-up delay-2">
                <p class="eyebrow">{{ __('payments.provider') }}</p>
                <p class="mt-3 font-display text-3xl font-extrabold text-ink">
                    {{ number_format((float) $order->amount, 2) }} <span class="text-base font-bold text-stone">{{ $order->currency }}</span>
                </p>
                <p class="mt-2 text-xs leading-relaxed text-stone">{{ __('payments.help.guarantee') }}</p>

                <div class="mt-5 space-y-2.5">
                    @if ($isBuyer && $order->status === \App\Models\Order::STATUS_PENDING_PAYMENT)
                        @if ($order->provider_checkout_url)
                            <a href="{{ $order->provider_checkout_url }}" class="btn-primary w-full">{{ __('payments.actions.continue_payment') }}</a>
                        @endif
                        <form method="POST" action="{{ route('orders.cancel', $order) }}">
                            @csrf
                            <button type="submit" class="btn-secondary w-full">{{ __('payments.actions.cancel_order') }}</button>
                        </form>
                    @elseif ($isBuyer && $order->status === \App\Models\Order::STATUS_PAID_HELD)
                        <p class="text-xs font-medium text-stone">{{ __('payments.help.confirm_prompt') }}</p>
                        <form method="POST" action="{{ route('orders.confirm-receipt', $order) }}" onsubmit="return confirm(@json(__('payments.help.confirm_prompt')));">
                            @csrf
                            <button type="submit" class="btn-primary w-full">{{ __('payments.actions.confirm_receipt') }}</button>
                        </form>
                    @elseif ($context === 'admin')
                        <a href="{{ route('admin.orders.show', $order) }}" class="btn-primary w-full">{{ __('admin.nav.orders') }}</a>
                    @elseif ($order->status === \App\Models\Order::STATUS_PAID_HELD)
                        <p class="rounded-xl bg-blue-50 px-3.5 py-3 text-xs font-medium text-blue-800">{{ __('payments.help.waiting_confirmation') }}</p>
                    @elseif ($order->status === \App\Models\Order::STATUS_DISPUTED)
                        <p class="rounded-xl bg-amber-50 px-3.5 py-3 text-xs font-medium text-amber-800">{{ __('payments.help.dispute_review') }}</p>
                    @endif
                </div>
            </section>
        </aside>
    </div>
</x-app-layout>
