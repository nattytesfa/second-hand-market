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
            <div class="min-w-0">
                <p class="eyebrow flex items-center gap-2">
                    <span>{{ __('listings.fields.status') }}</span>
                    <span class="badge {{ $statusStyles[$item->status->value] ?? 'bg-slate-100 text-slate-600' }}">
                        {{ __('listings.status.'.$item->status->value) }}
                    </span>
                </p>
                <h2 class="display-title mt-1.5 truncate text-2xl leading-tight sm:text-[1.75rem]">{{ $item->title }}</h2>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('listings.index') }}" class="btn-ghost">{{ __('listings.back_to_list') }}</a>
                @can('update', $item)
                    <a href="{{ route('listings.edit', $item) }}" class="btn-secondary">{{ __('common.actions.edit') }}</a>
                @endcan
            </div>
        </div>
    </x-slot>

    <div class="space-y-6">
        <x-auth-session-status :status="session('status')" />

        <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)]">
            <section class="card animate-fade-up overflow-hidden">
                <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <div class="flex items-center gap-3">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-slate-500">
                            <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Zm10.5-11.25h.008v.008h-.008V8.25Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" />
                            </svg>
                        </span>
                        <div>
                            <h3 class="font-display text-base font-bold text-ink">{{ __('listings.fields.images') }}</h3>
                            <p class="text-xs text-stone">{{ $item->images->count() }}</p>
                        </div>
                    </div>
                    @if ($item->images->isNotEmpty() && $item->images->contains('is_primary', true))
                        <span class="badge bg-forest/10 text-forest">{{ __('listings.fields.primary') }}</span>
                    @endif
                </div>

                <div class="p-4 sm:p-5">
                    <div class="grid grid-cols-2 gap-3">
                        @forelse ($item->images as $image)
                            <div @class([
                                'relative overflow-hidden rounded-xl bg-fog',
                                'col-span-2' => $loop->first,
                            ])>
                                <img
                                    src="{{ $image->url }}"
                                    alt=""
                                    class="{{ $loop->first ? 'aspect-[16/10] w-full object-cover' : 'aspect-square w-full object-cover' }}"
                                >
                                @if ($image->is_primary)
                                    <span class="absolute bottom-2 left-2 rounded-lg bg-forest px-2 py-1 text-[11px] font-semibold text-white shadow-soft">{{ __('listings.fields.primary') }}</span>
                                @endif
                            </div>
                        @empty
                            <div class="col-span-2 flex aspect-video items-center justify-center rounded-xl border border-dashed border-slate-300 bg-fog text-sm text-stone">
                                {{ __('listings.fields.images') }}
                            </div>
                        @endforelse
                    </div>
                </div>
            </section>

            <div class="space-y-6">
                <section class="card animate-fade-up p-5 delay-1 sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-stone">{{ __('listings.fields.price') }}</p>
                            <p class="mt-1 font-display text-3xl font-extrabold tracking-tight text-forest">
                                {{ number_format((float) $item->price, 2) }} <span class="text-base font-bold">ETB</span>
                            </p>
                            @if ($item->is_negotiable)
                                <p class="mt-1 text-sm text-stone">{{ __('listings.fields.negotiable') }}</p>
                            @endif
                        </div>
                        <span class="badge {{ $statusStyles[$item->status->value] ?? 'bg-slate-100 text-slate-600' }}">
                            {{ __('listings.status.'.$item->status->value) }}
                        </span>
                    </div>

                    <dl class="mt-5 grid gap-3 text-sm sm:grid-cols-2">
                        <div class="rounded-xl bg-slate-50/70 px-3.5 py-2.5">
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone">{{ __('listings.fields.category') }}</dt>
                            <dd class="mt-0.5 font-medium text-ink">{{ $item->category?->translatedName() }}</dd>
                        </div>
                        <div class="rounded-xl bg-slate-50/70 px-3.5 py-2.5">
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone">{{ __('listings.fields.area') }}</dt>
                            <dd class="mt-0.5 font-medium text-ink">{{ $item->area?->translatedName() }}</dd>
                        </div>
                        <div class="rounded-xl bg-slate-50/70 px-3.5 py-2.5">
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone">{{ __('listings.fields.condition') }}</dt>
                            <dd class="mt-0.5 font-medium text-ink">{{ __('listings.condition.'.$item->condition->value) }}</dd>
                        </div>
                        @if ($item->purchase_year)
                            <div class="rounded-xl bg-slate-50/70 px-3.5 py-2.5">
                                <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone">{{ __('listings.fields.purchase_year') }}</dt>
                                <dd class="mt-0.5 font-medium text-ink">{{ $item->purchase_year }}</dd>
                            </div>
                        @endif
                    </dl>

                    <div class="mt-5">
                        <h3 class="font-display text-base font-bold text-ink">{{ __('listings.fields.description') }}</h3>
                        <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-stone">{{ $item->description }}</p>
                    </div>

                    @if ($item->reason_for_selling)
                        <div class="mt-5">
                            <h3 class="font-display text-base font-bold text-ink">{{ __('listings.fields.reason_for_selling') }}</h3>
                            <p class="mt-2 text-sm text-stone">{{ $item->reason_for_selling }}</p>
                        </div>
                    @endif

                    @if (! empty($item->attributes))
                        <div class="mt-5">
                            <h3 class="font-display text-base font-bold text-ink">{{ __('listings.fields.attributes') }}</h3>
                            <dl class="mt-2 divide-y divide-slate-100">
                                @foreach ($item->attributes as $key => $value)
                                    <div class="flex justify-between gap-4 py-2 text-sm">
                                        <dt class="text-stone">{{ __('listings.attributes.'.$key) }}</dt>
                                        <dd class="text-right font-medium text-ink">{{ $value }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        </div>
                    @endif

                    @if ($item->status->value === 'rejected' && $item->rejection_reason)
                        <div class="mt-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                            <p class="font-semibold">{{ __('listings.rejection_reason') }}</p>
                            <p class="mt-1">{{ $item->rejection_reason }}</p>
                        </div>
                    @endif
                </section>

                <section class="card animate-fade-up p-5 delay-2 sm:p-6">
                    <h3 class="font-display text-base font-bold text-ink">{{ __('listings.details') }}</h3>
                    <div class="mt-4 flex flex-wrap gap-2.5">
                        @if ($item->status === \App\Enums\ItemStatus::Active)
                            <a href="{{ route('items.show', ['item' => $item, 'slug' => $item->publicSlug()]) }}" class="btn-secondary">
                                {{ __('listings.view_public') }}
                            </a>
                        @endif

                        @can('markSold', $item)
                            <form method="POST" action="{{ route('listings.sold', $item) }}" onsubmit="return confirm(@js(__('listings.confirm_sold')))">
                                @csrf
                                <x-secondary-button type="submit">{{ __('listings.mark_sold') }}</x-secondary-button>
                            </form>
                        @endcan

                        @can('delete', $item)
                            <form method="POST" action="{{ route('listings.destroy', $item) }}" onsubmit="return confirm(@js(__('listings.confirm_delete')))">
                                @csrf
                                @method('DELETE')
                                <x-danger-button type="submit">{{ __('listings.delete') }}</x-danger-button>
                            </form>
                        @endcan
                    </div>
                </section>
            </div>
        </div>
    </div>
</x-app-layout>
