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
                <h2 class="mt-1.5 display-title text-2xl sm:text-[1.75rem]">{{ __('admin.listings.heading') }}</h2>
                <p class="mt-1 text-sm text-stone">{{ __('admin.listings.subheading') }}</p>
            </div>
            <a href="{{ route('admin.listings.pending') }}" class="btn-secondary">{{ __('admin.nav.pending') }}</a>
        </div>
    </x-slot>

    <div class="animate-fade-up space-y-6">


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
                                    <td class="whitespace-nowrap">
                                        <div class="flex items-center justify-end gap-2">
                                            <a href="{{ route('admin.listings.show', $item) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-sm transition hover:border-slate-300 hover:bg-slate-50 hover:text-ink">
                                                <svg class="h-3.5 w-3.5 text-slate-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                                </svg>
                                                {{ __('admin.common.view') }}
                                            </a>

                                            @can('remove', $item)
                                                <form method="POST" action="{{ route('admin.listings.destroy', $item) }}" onsubmit="return confirm(@js(__('admin.listings.confirm_remove')))">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 transition hover:border-rose-300 hover:bg-rose-100 hover:text-rose-800">
                                                        <svg class="h-3.5 w-3.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                                        </svg>
                                                        {{ __('admin.listings.remove') }}
                                                    </button>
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
