@php
    $statusStyles = [
        \App\Enums\ItemStatus::Pending->value => 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/10',
        \App\Enums\ItemStatus::Active->value => 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/10',
        \App\Enums\ItemStatus::Sold->value => 'bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-500/10',
        \App\Enums\ItemStatus::Rejected->value => 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/10',
    ];
@endphp

<x-admin-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="eyebrow">{{ __('admin.eyebrow') }}</p>
                <h2 class="mt-1.5 display-title text-2xl sm:text-[1.75rem]">{{ __('admin.listings.heading') }}</h2>
                <p class="mt-1 text-sm text-stone">{{ __('admin.listings.subheading') }}</p>
            </div>
            <a href="{{ route('admin.listings.pending') }}" class="btn-secondary">{{ __('admin.nav.pending') }}</a>
        </div>
    </x-slot>

    <div class="animate-fade-up space-y-6">

        <x-auth-session-status :status="session('status')" />

        <form method="GET" action="{{ route('admin.listings.index') }}" class="card card-pad">
            <div class="flex items-center gap-2">
                <span class="rounded-lg bg-slate-100 p-1.5 text-stone">
                    <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 1 1-3 0m3 0a1.5 1.5 0 1 0-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-9.75 0h9.75" />
                    </svg>
                </span>
                <h3 class="font-display text-base font-semibold text-ink">{{ __('admin.common.filter') }}</h3>
            </div>

            <div class="mt-4 grid gap-4 lg:grid-cols-12">
                <div class="lg:col-span-8">
                    <label for="listing-search" class="field-label">{{ __('admin.common.search') }}</label>
                    <input
                        id="listing-search"
                        type="search"
                        name="q"
                        value="{{ $filters['q'] }}"
                        maxlength="100"
                        placeholder="{{ __('admin.listings.search_placeholder') }}"
                        class="input mt-1.5"
                    >
                </div>

                <div class="lg:col-span-4">
                    <label for="listing-status" class="field-label">{{ __('admin.listings.filter_status') }}</label>
                    <select id="listing-status" name="status" class="input mt-1.5">
                        <option value="">{{ __('admin.common.all_statuses') }}</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>{{ __('listings.status.'.$status->value) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="mt-4 flex flex-wrap gap-2">
                <x-primary-button>{{ __('admin.common.apply') }}</x-primary-button>
                <a href="{{ route('admin.listings.index') }}" class="btn-secondary">{{ __('admin.common.reset') }}</a>
            </div>
        </form>

        <div class="card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                <h3 class="font-display text-base font-semibold text-ink">{{ __('admin.nav.listings') }}</h3>
                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-stone">{{ number_format($items->total()) }}</span>
            </div>

            @if ($items->isEmpty())
                <div class="px-6 py-14 text-center">
                    <p class="text-sm text-stone">{{ __('admin.listings.empty') }}</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>{{ __('listings.fields.title') }}</th>
                                <th>{{ __('listings.fields.seller') }}</th>
                                <th>{{ __('listings.fields.price') }}</th>
                                <th>{{ __('admin.common.status') }}</th>
                                <th>{{ __('admin.listings.reports_count') }}</th>
                                <th>{{ __('admin.common.created') }}</th>
                                <th class="text-right">{{ __('admin.common.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($items as $item)
                                <tr>
                                    <td>
                                        <div class="flex items-center gap-3">
                                            @if ($item->primaryImage)
                                                <img src="{{ $item->primaryImage->url }}" alt="" class="h-10 w-10 shrink-0 rounded-lg object-cover ring-1 ring-slate-200">
                                            @else
                                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-[10px] text-stone">{{ __('listings.fields.images') }}</span>
                                            @endif
                                            <div class="min-w-0">
                                                <a href="{{ route('admin.listings.show', $item) }}" class="block max-w-xs truncate font-semibold text-ink hover:text-forest">{{ $item->title }}</a>
                                                <p class="mt-0.5 text-xs text-stone">{{ $item->category?->translatedName() }} · {{ $item->area?->translatedName() }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-stone">{{ $item->user?->name }}</td>
                                    <td class="whitespace-nowrap font-semibold text-forest">{{ number_format((float) $item->price, 2) }} ETB</td>
                                    <td>
                                        <span class="badge {{ $statusStyles[$item->status->value] ?? 'bg-slate-100 text-slate-600' }}">
                                            {{ __('listings.status.'.$item->status->value) }}
                                        </span>
                                    </td>
                                    <td class="text-stone">{{ number_format($item->reports_count) }}</td>
                                    <td class="whitespace-nowrap text-stone">{{ $item->created_at?->translatedFormat('M j, Y') }}</td>
                                    <td>
                                        <div class="flex flex-col items-end gap-2">
                                            <a href="{{ route('admin.listings.show', $item) }}" class="text-xs font-semibold text-forest hover:text-forest-deep">{{ __('admin.common.view') }}</a>

                                            @can('remove', $item)
                                                <form method="POST" action="{{ route('admin.listings.destroy', $item) }}" onsubmit="return confirm(@js(__('admin.listings.confirm_remove')))">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-xs font-semibold text-rose-600 hover:text-rose-700">{{ __('admin.listings.remove') }}</button>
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
</x-admin-layout>
