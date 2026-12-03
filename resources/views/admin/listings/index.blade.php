@php
    $statusStyles = [
        \App\Enums\ItemStatus::Pending->value => 'bg-saffron/15 text-forest-deep',
        \App\Enums\ItemStatus::Active->value => 'bg-forest/10 text-forest',
        \App\Enums\ItemStatus::Sold->value => 'bg-mist text-stone',
        \App\Enums\ItemStatus::Rejected->value => 'bg-red-100 text-red-700',
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-medium uppercase tracking-wider text-forest-soft">{{ __('admin.eyebrow') }}</p>
                <h2 class="mt-1 font-display text-2xl font-bold leading-tight text-ink">{{ __('admin.listings.heading') }}</h2>
                <p class="mt-1 text-sm text-stone">{{ __('admin.listings.subheading') }}</p>
            </div>
            <a href="{{ route('admin.listings.pending') }}" class="text-sm font-semibold text-forest transition hover:text-forest-deep">{{ __('admin.nav.pending') }}</a>
        </div>
    </x-slot>

    <div class="py-10 sm:py-12">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @include('admin.partials.nav')

            <x-auth-session-status :status="session('status')" />

            <form method="GET" action="{{ route('admin.listings.index') }}" class="rounded-panel border border-forest/10 bg-white/90 p-4 shadow-soft sm:p-5">
                <div class="grid gap-4 lg:grid-cols-12">
                    <div class="lg:col-span-8">
                        <label for="listing-search" class="block text-xs font-semibold uppercase tracking-wider text-stone">{{ __('admin.common.search') }}</label>
                        <input
                            id="listing-search"
                            type="search"
                            name="q"
                            value="{{ $filters['q'] }}"
                            maxlength="100"
                            placeholder="{{ __('admin.listings.search_placeholder') }}"
                            class="mt-1.5 w-full rounded-xl border-forest/15 bg-white py-2.5 text-sm text-ink focus:border-forest focus:ring-forest"
                        >
                    </div>

                    <div class="lg:col-span-4">
                        <label for="listing-status" class="block text-xs font-semibold uppercase tracking-wider text-stone">{{ __('admin.listings.filter_status') }}</label>
                        <select id="listing-status" name="status" class="mt-1.5 w-full rounded-xl border-forest/15 bg-white py-2.5 text-sm text-ink focus:border-forest focus:ring-forest">
                            <option value="">{{ __('admin.common.all_statuses') }}</option>
                            @foreach ($statuses as $status)
                                <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>{{ __('listings.status.'.$status->value) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="mt-4 flex flex-wrap gap-2">
                    <x-primary-button>{{ __('admin.common.apply') }}</x-primary-button>
                    <a href="{{ route('admin.listings.index') }}" class="inline-flex items-center justify-center rounded-xl border border-forest/15 bg-white px-5 py-2.5 text-sm font-semibold text-stone transition hover:border-forest/30 hover:text-ink">
                        {{ __('admin.common.reset') }}
                    </a>
                </div>
            </form>

            <div class="overflow-hidden rounded-panel border border-forest/10 bg-white/90 shadow-soft">
                @if ($items->isEmpty())
                    <p class="p-8 text-center text-sm text-stone">{{ __('admin.listings.empty') }}</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-forest/10 text-sm">
                            <thead class="bg-fog/70 text-left text-xs font-semibold uppercase tracking-wider text-stone">
                                <tr>
                                    <th class="px-4 py-3">{{ __('listings.fields.title') }}</th>
                                    <th class="px-4 py-3">{{ __('listings.fields.seller') }}</th>
                                    <th class="px-4 py-3">{{ __('listings.fields.price') }}</th>
                                    <th class="px-4 py-3">{{ __('admin.common.status') }}</th>
                                    <th class="px-4 py-3">{{ __('admin.listings.reports_count') }}</th>
                                    <th class="px-4 py-3">{{ __('admin.common.created') }}</th>
                                    <th class="px-4 py-3 text-right">{{ __('admin.common.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-forest/10">
                                @foreach ($items as $item)
                                    <tr class="align-middle transition hover:bg-fog/40">
                                        <td class="px-4 py-3">
                                            <div class="flex items-center gap-3">
                                                @if ($item->primaryImage)
                                                    <img src="{{ $item->primaryImage->url }}" alt="" class="h-10 w-10 shrink-0 rounded-lg object-cover">
                                                @else
                                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-fog text-[10px] text-stone">{{ __('listings.fields.images') }}</span>
                                                @endif
                                                <div class="min-w-0">
                                                    <a href="{{ route('admin.listings.show', $item) }}" class="block max-w-xs truncate font-semibold text-ink hover:text-forest">{{ $item->title }}</a>
                                                    <p class="mt-0.5 text-xs text-stone">{{ $item->category?->translatedName() }} · {{ $item->area?->translatedName() }}</p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 text-stone">{{ $item->user?->name }}</td>
                                        <td class="px-4 py-3 font-semibold text-forest">{{ number_format((float) $item->price, 2) }} ETB</td>
                                        <td class="px-4 py-3">
                                            <span class="rounded-lg px-2.5 py-1 text-xs font-semibold {{ $statusStyles[$item->status->value] ?? 'bg-mist text-stone' }}">
                                                {{ __('listings.status.'.$item->status->value) }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-stone">{{ number_format($item->reports_count) }}</td>
                                        <td class="px-4 py-3 text-stone">{{ $item->created_at?->translatedFormat('M j, Y') }}</td>
                                        <td class="px-4 py-3">
                                            <div class="flex flex-col items-end gap-2">
                                                <a href="{{ route('admin.listings.show', $item) }}" class="text-xs font-semibold text-forest hover:text-forest-deep">{{ __('admin.common.view') }}</a>

                                                @can('remove', $item)
                                                    <form method="POST" action="{{ route('admin.listings.destroy', $item) }}" onsubmit="return confirm(@js(__('admin.listings.confirm_remove')))">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="text-xs font-semibold text-red-600 hover:text-red-700">{{ __('admin.listings.remove') }}</button>
                                                    </form>
                                                @endcan
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            @if ($items->isNotEmpty())
                <div>{{ $items->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
