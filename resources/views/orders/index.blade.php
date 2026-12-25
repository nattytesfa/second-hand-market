@php
    $user = Auth::user();
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="eyebrow">{{ __('navigation.orders') }}</p>
                <h2 class="display-title mt-1.5 text-2xl leading-tight sm:text-[1.75rem]">{{ __('payments.title.orders') }}</h2>
                <p class="mt-1 text-sm text-stone">{{ __('payments.subtitle.orders') }}</p>
            </div>
            <a href="{{ route('wallet.index') }}" class="btn-secondary">
                {{ __('navigation.wallet') }}
                <span class="font-bold text-forest">{{ number_format((float) $wallet->balance, 2) }} {{ $wallet->currency }}</span>
            </a>
        </div>
    </x-slot>

    <div class="space-y-5">
        <div class="card card-pad">
            <form method="GET" action="{{ route('orders.index') }}" class="flex flex-wrap items-end gap-3">
                <div>
                    <label for="orders-role" class="field-label text-xs">{{ __('payments.labels.role') }}</label>
                    <select id="orders-role" name="role" class="input-sm mt-1 w-40">
                        <option value="">{{ __('payments.labels.all') }}</option>
                        <option value="buying" @selected($role === 'buying')>{{ __('payments.labels.buying') }}</option>
                        <option value="selling" @selected($role === 'selling')>{{ __('payments.labels.selling') }}</option>
                    </select>
                </div>
                <div>
                    <label for="orders-status" class="field-label text-xs">{{ __('payments.labels.status') }}</label>
                    <select id="orders-status" name="status" class="input-sm mt-1 w-52">
                        <option value="">{{ __('payments.labels.all_statuses') }}</option>
                        @foreach ($statuses as $option)
                            <option value="{{ $option }}" @selected($status === $option)>{{ __('payments.status.'.$option) }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn-primary !py-2">{{ __('payments.labels.apply') }}</button>
                @if ($role || $status)
                    <a href="{{ route('orders.index') }}" class="btn-ghost !py-2">{{ __('payments.labels.reset') }}</a>
                @endif
            </form>
        </div>

        <section class="card overflow-hidden animate-fade-up">
            @if ($orders->isEmpty())
                <div class="px-6 py-14 text-center">
                    <p class="text-sm font-semibold text-ink">{{ __('payments.labels.empty_orders') }}</p>
                    <a href="{{ route('marketplace.index') }}" class="btn-primary mt-4">{{ __('marketplace.nav.browse') }}</a>
                </div>
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($orders as $order)
                        @php
                            $isBuyer = (int) $order->buyer_id === (int) $user->id;
                        @endphp
                        <li class="p-5 transition hover:bg-slate-50/60 sm:px-6">
                            <div class="flex flex-wrap items-start justify-between gap-4">
                                <div class="flex min-w-0 items-start gap-3.5">
                                    <a href="{{ route('orders.show', $order) }}" class="h-14 w-14 shrink-0 overflow-hidden rounded-xl bg-fog">
                                        @if ($order->item?->primaryImage)
                                            <img src="{{ $order->item->primaryImage->url }}" alt="" class="h-full w-full object-cover" loading="lazy">
                                        @else
                                            <span class="flex h-full w-full items-center justify-center text-[10px] text-stone">{{ __('listings.fields.images') }}</span>
                                        @endif
                                    </a>
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <a href="{{ route('orders.show', $order) }}" class="truncate text-sm font-bold text-ink hover:text-forest">
                                                #{{ $order->id }} · {{ $order->item?->title ?? __('payments.labels.item') }}
                                            </a>
                                            <span class="badge bg-slate-100 text-slate-600">
                                                {{ $isBuyer ? __('payments.labels.buying') : __('payments.labels.selling') }}
                                            </span>
                                            <x-payment.status-badge :status="$order->status" />
                                        </div>
                                        <p class="mt-1 text-xs text-stone">
                                            {{ __('payments.labels.buyer') }}: {{ $order->buyer?->name }} &middot;
                                            {{ __('payments.labels.seller') }}: {{ $order->seller?->name }} &middot;
                                            {{ $order->created_at?->translatedFormat('M j, Y') }}
                                        </p>
                                        @if ($order->escrow)
                                            <p class="mt-1 text-xs font-medium text-forest">
                                                {{ __('payments.labels.escrow') }}:
                                                {{ __('payments.escrow_status.'.$order->escrow->status) }}
                                                ({{ number_format((float) $order->escrow->amount, 2) }} {{ $order->currency }})
                                            </p>
                                        @endif
                                    </div>
                                </div>

                                <div class="flex shrink-0 flex-col items-end gap-2">
                                    <p class="font-display text-lg font-extrabold text-ink">{{ number_format((float) $order->amount, 2) }} <span class="text-xs font-bold text-stone">{{ $order->currency }}</span></p>
                                    <div class="flex flex-wrap items-center justify-end gap-2">
                                        <a href="{{ route('orders.show', $order) }}" class="btn-secondary !px-3 !py-1.5 !text-xs">{{ __('payments.labels.details') }}</a>

                                        @if ($isBuyer && $order->status === \App\Models\Order::STATUS_PENDING_PAYMENT)
                                            @if ($order->provider_checkout_url)
                                                <a href="{{ $order->provider_checkout_url }}" class="btn-primary !px-3 !py-1.5 !text-xs">{{ __('payments.actions.continue_payment') }}</a>
                                            @endif
                                            <form method="POST" action="{{ route('orders.cancel', $order) }}">
                                                @csrf
                                                <button type="submit" class="btn-ghost !px-3 !py-1.5 !text-xs">{{ __('payments.actions.cancel_order') }}</button>
                                            </form>
                                        @elseif ($isBuyer && $order->status === \App\Models\Order::STATUS_PAID_HELD)
                                            <form method="POST" action="{{ route('orders.confirm-receipt', $order) }}" onsubmit="return confirm(@json(__('payments.help.confirm_prompt')));">
                                                @csrf
                                                <button type="submit" class="btn-primary !px-3 !py-1.5 !text-xs">{{ __('payments.actions.confirm_receipt') }}</button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        @if ($orders->hasPages())
            <div>{{ $orders->links() }}</div>
        @endif
    </div>
</x-app-layout>
