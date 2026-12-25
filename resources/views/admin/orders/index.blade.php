<x-admin-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="eyebrow">{{ __('admin.eyebrow') }}</p>
                <h2 class="mt-1.5 display-title text-2xl sm:text-[1.75rem]">{{ __('payments.title.admin_orders') }}</h2>
                <p class="mt-1 text-sm text-stone">{{ __('payments.subtitle.admin_orders') }}</p>
            </div>
            <a href="{{ route('admin.orders.index', ['status' => \App\Models\Order::STATUS_DISPUTED]) }}" class="btn-secondary">
                {{ __('payments.status.disputed') }}
                <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-bold text-amber-800">{{ $stats['disputed'] }}</span>
            </a>
        </div>
    </x-slot>

    <div class="animate-fade-up space-y-6">
        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ([
                ['status' => \App\Models\Order::STATUS_PAID_HELD, 'count' => $stats['held'], 'class' => 'text-blue-700'],
                ['status' => \App\Models\Order::STATUS_DISPUTED, 'count' => $stats['disputed'], 'class' => 'text-amber-700'],
                ['status' => \App\Models\Order::STATUS_COMPLETED, 'count' => $stats['completed'], 'class' => 'text-emerald-700'],
                ['status' => \App\Models\Order::STATUS_REFUNDED, 'count' => $stats['refunded'], 'class' => 'text-purple-700'],
            ] as $card)
                <a
                    href="{{ route('admin.orders.index', ['status' => $card['status']]) }}"
                    @class([
                        'card card-pad transition hover:border-forest/25',
                        'ring-1 ring-forest/20' => $status === $card['status'],
                    ])
                >
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-stone">{{ __('payments.status.'.$card['status']) }}</p>
                    <p class="mt-3 font-display text-3xl font-extrabold {{ $card['class'] }}">{{ $card['count'] }}</p>
                </a>
            @endforeach
        </section>

        <div class="card card-pad">
            <form method="GET" action="{{ route('admin.orders.index') }}" class="flex flex-wrap items-end gap-3">
                <div>
                    <label for="admin-order-status" class="field-label text-xs">{{ __('payments.labels.status') }}</label>
                    <select id="admin-order-status" name="status" class="input-sm mt-1 w-56">
                        <option value="">{{ __('payments.labels.all_statuses') }}</option>
                        @foreach ($statuses as $option)
                            <option value="{{ $option }}" @selected($status === $option)>{{ __('payments.status.'.$option) }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn-primary !py-2">{{ __('payments.labels.apply') }}</button>
                @if ($status)
                    <a href="{{ route('admin.orders.index') }}" class="btn-secondary !py-2">{{ __('payments.labels.reset') }}</a>
                @endif
            </form>
        </div>

        <section class="card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                <h3 class="font-display text-base font-semibold text-ink">{{ __('payments.labels.orders') }}</h3>
                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-stone">{{ number_format($orders->total()) }}</span>
            </div>

            @if ($orders->isEmpty())
                <div class="px-6 py-14 text-center">
                    <p class="text-sm text-stone">{{ __('payments.labels.empty_orders') }}</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>{{ __('payments.labels.order') }}</th>
                                <th>{{ __('payments.labels.item') }}</th>
                                <th>{{ __('payments.labels.buyer') }} / {{ __('payments.labels.seller') }}</th>
                                <th class="text-right">{{ __('payments.labels.amount') }}</th>
                                <th>{{ __('payments.labels.status') }}</th>
                                <th>{{ __('payments.labels.date') }}</th>
                                <th class="text-right">{{ __('admin.common.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($orders as $order)
                                <tr>
                                    <td class="font-mono text-xs font-semibold text-ink">#{{ $order->id }}</td>
                                    <td class="font-semibold text-ink">{{ $order->item?->title ?? __('payments.labels.item') }}</td>
                                    <td class="text-xs text-stone">
                                        <span class="block">{{ $order->buyer?->name }}</span>
                                        <span class="block">{{ $order->seller?->name }}</span>
                                    </td>
                                    <td class="text-right font-bold text-ink">{{ number_format((float) $order->amount, 2) }} {{ $order->currency }}</td>
                                    <td><x-payment.status-badge :status="$order->status" /></td>
                                    <td class="whitespace-nowrap text-xs text-stone">{{ $order->created_at?->translatedFormat('M j, Y · H:i') }}</td>
                                    <td class="text-right">
                                        <a href="{{ route('admin.orders.show', $order) }}" class="text-xs font-semibold text-forest hover:text-forest-deep">{{ __('admin.common.view') }}</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        @if ($orders->isNotEmpty())
            <div>{{ $orders->links() }}</div>
        @endif
    </div>
</x-admin-layout>
