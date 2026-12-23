@php
    $statusStyles = [
        \App\Enums\ItemStatus::Pending->value => 'bg-amber-50 text-amber-700',
        \App\Enums\ItemStatus::Active->value => 'bg-forest/10 text-forest',
        \App\Enums\ItemStatus::Sold->value => 'bg-slate-100 text-slate-600',
        \App\Enums\ItemStatus::Rejected->value => 'bg-red-50 text-red-700',
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="eyebrow">{{ __('navigation.my_listings') }}</p>
                <h2 class="display-title mt-1.5 text-2xl leading-tight sm:text-[1.75rem]">{{ __('listings.my_listings') }}</h2>
                <p class="mt-1.5 text-sm text-stone">{{ __('listings.pending_notice') }}</p>
            </div>
            <a href="{{ route('listings.create') }}" class="btn-primary">
                <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                {{ __('listings.create') }}
            </a>
        </div>
    </x-slot>

    <div class="space-y-5">
        <x-auth-session-status :status="session('status')" />

        @if ($items->isEmpty())
            <div class="animate-fade-up rounded-panel border border-dashed border-slate-300 bg-white/80 p-8 text-center shadow-soft sm:p-14">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-fog text-slate-400">
                    <svg class="h-7 w-7" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.4" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5m6 4.125l2.25 2.25m0 0 2.25-2.25m-2.25 2.25V6.375M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z" />
                    </svg>
                </span>
                <h3 class="mt-4 font-display text-xl font-bold text-ink">{{ __('listings.empty') }}</h3>
                <p class="mx-auto mt-2 max-w-xl text-sm leading-relaxed text-stone">{{ __('listings.pending_notice') }}</p>
                <a href="{{ route('listings.create') }}" class="btn-primary mt-5">{{ __('listings.create') }}</a>
            </div>
        @else
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200/80 bg-white px-4 py-3 shadow-soft sm:px-5">
                <p class="text-sm font-semibold text-ink">
                    {{ number_format($items->total()) }} <span class="font-normal text-stone">{{ __('navigation.my_listings') }}</span>
                </p>
                <div class="flex flex-wrap items-center gap-2 text-xs text-stone">
                    @foreach ($statusStyles as $status => $classes)
                        @php($statusCount = $items->getCollection()->filter(fn ($item) => $item->status->value === $status)->count())
                        @if ($statusCount > 0)
                            <span class="badge {{ $classes }}">{{ __('listings.status.'.$status) }} {{ $statusCount }}</span>
                        @endif
                    @endforeach
                </div>
            </div>

            <div class="space-y-3">
                @foreach ($items as $item)
                    <article class="card card-hover animate-fade-up overflow-hidden">
                        <div class="flex flex-col gap-4 p-4 sm:flex-row sm:items-center sm:gap-5 sm:p-5">
                            <a href="{{ route('listings.show', $item) }}" class="relative block h-40 w-full shrink-0 overflow-hidden rounded-xl bg-fog sm:h-20 sm:w-24">
                                @if ($item->primaryImage)
                                    <img src="{{ $item->primaryImage->url }}" alt="" class="h-full w-full object-cover" loading="lazy">
                                @else
                                    <span class="flex h-full w-full items-center justify-center text-xs text-stone">{{ __('listings.fields.images') }}</span>
                                @endif
                                @if ($item->is_negotiable)
                                    <span class="absolute left-2 top-2 rounded-md bg-ink/70 px-1.5 py-0.5 text-[10px] font-semibold text-white backdrop-blur">{{ __('listings.fields.negotiable') }}</span>
                                @endif
                            </a>

                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <a href="{{ route('listings.show', $item) }}" class="block break-words font-display text-base font-bold leading-snug text-ink transition hover:text-forest">
                                            {{ $item->title }}
                                        </a>
                                        <p class="mt-1 truncate text-xs text-stone">
                                            {{ $item->category?->translatedName() }} &middot; {{ $item->area?->translatedName() }}
                                        </p>
                                    </div>
                                    <span class="badge shrink-0 {{ $statusStyles[$item->status->value] ?? 'bg-slate-100 text-slate-600' }}">
                                        {{ __('listings.status.'.$item->status->value) }}
                                    </span>
                                </div>

                                <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1.5">
                                    <p class="font-display text-lg font-extrabold text-forest">{{ number_format((float) $item->price, 2) }} <span class="text-xs font-bold">ETB</span></p>
                                    <p class="text-xs text-stone">{{ __('listings.fields.published') }} {{ $item->created_at?->translatedFormat('M j, Y') }}</p>
                                    <p class="text-xs text-stone">{{ __('listings.condition.'.$item->condition->value) }}</p>
                                </div>

                                <div class="mt-4 flex flex-wrap items-center gap-2 sm:hidden">
                                    <a href="{{ route('listings.show', $item) }}" class="btn-secondary px-3.5 py-2 text-xs">{{ __('common.actions.view') }}</a>
                                    @can('update', $item)
                                        <a href="{{ route('listings.edit', $item) }}" class="btn-secondary px-3.5 py-2 text-xs">{{ __('common.actions.edit') }}</a>
                                    @endcan
                                    @can('delete', $item)
                                        <form method="POST" action="{{ route('listings.destroy', $item) }}" onsubmit="return confirm(@js(__('listings.confirm_delete')))">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-danger px-3.5 py-2 text-xs">{{ __('listings.delete') }}</button>
                                        </form>
                                    @endcan
                                </div>
                            </div>

                            <div class="hidden shrink-0 items-center gap-2 sm:flex">
                                <a href="{{ route('listings.show', $item) }}" class="btn-secondary px-3.5 py-2 text-xs">{{ __('common.actions.view') }}</a>
                                @can('update', $item)
                                    <a href="{{ route('listings.edit', $item) }}" class="btn-secondary px-3.5 py-2 text-xs">{{ __('common.actions.edit') }}</a>
                                @endcan
                                @can('delete', $item)
                                    <form method="POST" action="{{ route('listings.destroy', $item) }}" onsubmit="return confirm(@js(__('listings.confirm_delete')))">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-danger px-3.5 py-2 text-xs">{{ __('listings.delete') }}</button>
                                    </form>
                                @endcan
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="pt-2">
                {{ $items->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
