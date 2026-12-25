<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="eyebrow">{{ __('navigation.wallet') }}</p>
                <h2 class="display-title mt-1.5 text-2xl leading-tight sm:text-[1.75rem]">{{ __('payments.title.wallet') }}</h2>
                <p class="mt-1 text-sm text-stone">{{ __('payments.subtitle.wallet') }}</p>
            </div>
            <a href="{{ route('orders.index') }}" class="btn-secondary">{{ __('navigation.orders') }}</a>
        </div>
    </x-slot>

    <div class="space-y-6">
        <section class="grid gap-4 sm:grid-cols-3">
            <div class="card animate-fade-up p-5 sm:p-6">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-stone">{{ __('payments.labels.balance') }}</p>
                    <span class="rounded-lg bg-forest/10 p-2 text-forest">
                        <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 12a2.25 2.25 0 0 0-2.25-2.25H15a3 3 0 1 1 0-6h5.25m-18 0v7.5A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V15m-18 0A2.25 2.25 0 0 1 5.25 12.75H15A2.25 2.25 0 0 1 17.25 15v3.75" />
                        </svg>
                    </span>
                </div>
                <p class="mt-4 font-display text-3xl font-extrabold tracking-tight text-ink">
                    {{ number_format((float) $wallet->balance, 2) }} <span class="text-base font-bold text-stone">{{ $wallet->currency }}</span>
                </p>
                <p class="mt-2 text-xs text-stone">{{ __('payments.labels.wallet_id') }} #{{ $wallet->id }}</p>
            </div>

            <div class="card animate-fade-up delay-1 p-5 sm:p-6">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-stone">{{ __('payments.labels.held_escrow') }}</p>
                <p class="mt-4 font-display text-3xl font-extrabold tracking-tight text-blue-700">
                    {{ number_format($escrowHeld, 2) }} <span class="text-base font-bold text-stone">{{ $wallet->currency }}</span>
                </p>
                <p class="mt-2 text-xs text-stone">{{ __('payments.help.waiting_confirmation') }}</p>
            </div>

            <div class="card animate-fade-up delay-2 p-5 sm:p-6">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-stone">{{ __('payments.labels.released_total') }}</p>
                <p class="mt-4 font-display text-3xl font-extrabold tracking-tight text-emerald-700">
                    {{ number_format($releasedTotal, 2) }} <span class="text-base font-bold text-stone">{{ $wallet->currency }}</span>
                </p>
                <p class="mt-2 text-xs text-stone">{{ __('payments.help.release_notice') }}</p>
            </div>
        </section>

        <div class="grid gap-6 xl:grid-cols-2">
            <section class="card animate-fade-up delay-3">
                <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
                    <div>
                        <h3 class="font-display text-lg font-bold text-ink">{{ __('payments.labels.recent_orders') }}</h3>
                        <p class="mt-0.5 text-xs text-stone">{{ __('payments.subtitle.orders') }}</p>
                    </div>
                    <a href="{{ route('orders.index') }}" class="text-xs font-semibold text-forest transition hover:text-forest-deep">{{ __('payments.labels.view_all') }}</a>
                </div>

                @if ($orders->isEmpty())
                    <p class="px-5 py-10 text-center text-sm text-stone sm:px-6">{{ __('payments.labels.empty_orders') }}</p>
                @else
                    <ul class="divide-y divide-slate-100">
                        @foreach ($orders as $order)
                            <li class="flex items-center justify-between gap-3 px-5 py-3.5 transition hover:bg-slate-50/70 sm:px-6">
                                <div class="min-w-0">
                                    <a href="{{ route('orders.show', $order) }}" class="block truncate text-sm font-semibold text-ink hover:text-forest">
                                        #{{ $order->id }} · {{ $order->item?->title ?? __('payments.labels.item') }}
                                    </a>
                                    <p class="mt-0.5 text-xs text-stone">{{ __('payments.labels.seller') }}: {{ $order->seller?->name }}</p>
                                </div>
                                <div class="shrink-0 text-right">
                                    <p class="text-sm font-bold text-forest">{{ number_format((float) $order->amount, 2) }} {{ $order->currency }}</p>
                                    <div class="mt-1"><x-payment.status-badge :status="$order->status" /></div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section class="card animate-fade-up delay-4">
                <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
                    <div>
                        <h3 class="font-display text-lg font-bold text-ink">{{ __('payments.labels.recent_transactions') }}</h3>
                        <p class="mt-0.5 text-xs text-stone">{{ __('payments.subtitle.transactions') }}</p>
                    </div>
                    <a href="{{ route('wallet.transactions') }}" class="text-xs font-semibold text-forest transition hover:text-forest-deep">{{ __('payments.labels.view_all') }}</a>
                </div>

                @if ($transactions->isEmpty())
                    <p class="px-5 py-10 text-center text-sm text-stone sm:px-6">{{ __('payments.labels.empty_transactions') }}</p>
                @else
                    <ul class="divide-y divide-slate-100">
                        @foreach ($transactions as $transaction)
                            <li class="flex items-center justify-between gap-3 px-5 py-3.5 transition hover:bg-slate-50/70 sm:px-6">
                                <div class="min-w-0">
                                    <span class="badge {{ \App\Support\PaymentPresentation::transactionTypeClass($transaction->type) }}">
                                        {{ __('payments.tx_type.'.$transaction->type) }}
                                    </span>
                                    <p class="mt-1 truncate text-xs text-stone">{{ $transaction->description }}</p>
                                </div>
                                <div class="shrink-0 text-right">
                                    <p class="text-sm font-bold text-ink">{{ number_format((float) $transaction->amount, 2) }} {{ $transaction->currency }}</p>
                                    <p class="mt-0.5 text-[11px] text-stone">{{ $transaction->created_at?->translatedFormat('M j, Y') }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>

        <p class="text-xs text-stone">{{ __('payments.help.guarantee') }}</p>
    </div>
</x-app-layout>
