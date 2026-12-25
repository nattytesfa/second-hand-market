<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <a href="{{ route('wallet.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-forest transition hover:text-forest-deep">
                    <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                    </svg>
                    {{ __('navigation.wallet') }}
                </a>
                <h2 class="display-title mt-1.5 text-2xl leading-tight sm:text-[1.75rem]">{{ __('payments.title.transactions') }}</h2>
                <p class="mt-1 text-sm text-stone">{{ __('payments.subtitle.transactions') }}</p>
            </div>
            <div class="rounded-xl border border-forest/15 bg-forest/5 px-4 py-2 text-right">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-stone">{{ __('payments.labels.balance') }}</p>
                <p class="font-display text-lg font-extrabold text-ink">{{ number_format((float) $wallet->balance, 2) }} {{ $wallet->currency }}</p>
            </div>
        </div>
    </x-slot>

    <div class="card animate-fade-up overflow-hidden">
        @if ($transactions->isEmpty())
            <p class="px-6 py-12 text-center text-sm text-stone">{{ __('payments.labels.empty_transactions') }}</p>
        @else
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>{{ __('payments.labels.date') }}</th>
                            <th>{{ __('payments.labels.description') }}</th>
                            <th>{{ __('payments.labels.reference') }}</th>
                            <th class="text-right">{{ __('payments.labels.amount') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($transactions as $transaction)
                            <tr>
                                <td class="whitespace-nowrap text-xs text-stone">
                                    {{ $transaction->created_at?->translatedFormat('M j, Y · H:i') }}
                                </td>
                                <td>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="badge {{ \App\Support\PaymentPresentation::transactionTypeClass($transaction->type) }}">
                                            {{ __('payments.tx_type.'.$transaction->type) }}
                                        </span>
                                        @if ($transaction->order)
                                            <a href="{{ route('orders.show', $transaction->order) }}" class="text-xs font-semibold text-forest hover:text-forest-deep">
                                                #{{ $transaction->order_id }} · {{ $transaction->order->item?->title }}
                                            </a>
                                        @else
                                            <span class="text-xs text-stone">{{ $transaction->description }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="font-mono text-[11px] text-stone">{{ $transaction->reference }}</td>
                                <td class="whitespace-nowrap text-right font-bold text-ink">
                                    {{ number_format((float) $transaction->amount, 2) }} {{ $transaction->currency }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    @if ($transactions->hasPages())
        <div class="mt-6">{{ $transactions->links() }}</div>
    @endif
</x-app-layout>
