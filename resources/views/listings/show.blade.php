<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-medium uppercase tracking-wider text-forest-soft">{{ __('listings.status.'.$item->status->value) }}</p>
                <h2 class="mt-1 font-display text-2xl font-bold leading-tight text-ink">{{ $item->title }}</h2>
            </div>
            <a href="{{ route('listings.index') }}" class="text-sm font-semibold text-stone hover:text-ink">{{ __('listings.back_to_list') }}</a>
        </div>
    </x-slot>

    <div class="py-10 sm:py-12">
        <div class="mx-auto max-w-5xl space-y-6 px-4 sm:px-6 lg:px-8">
            <x-auth-session-status :status="session('status')" />

            <div class="overflow-hidden rounded-panel border border-forest/10 bg-white/90 shadow-soft">
                <div class="grid gap-0 lg:grid-cols-2">
                    <div class="bg-fog p-4">
                        <div class="grid grid-cols-2 gap-3">
                            @forelse ($item->images as $image)
                                <div class="relative overflow-hidden rounded-xl">
                                    <img src="{{ $image->url }}" alt="" class="aspect-square w-full object-cover">
                                    @if ($image->is_primary)
                                        <span class="absolute bottom-2 left-2 rounded-lg bg-forest px-2 py-1 text-xs font-semibold text-white">{{ __('listings.fields.primary') }}</span>
                                    @endif
                                </div>
                            @empty
                                <div class="col-span-2 flex aspect-video items-center justify-center text-sm text-stone">{{ __('listings.fields.images') }}</div>
                            @endforelse
                        </div>
                    </div>

                    <div class="space-y-4 p-6 sm:p-8">
                        <div>
                            <p class="text-2xl font-bold text-forest">{{ number_format((float) $item->price, 2) }} ETB</p>
                            @if ($item->is_negotiable)
                                <p class="mt-1 text-sm text-stone">{{ __('listings.fields.negotiable') }}</p>
                            @endif
                        </div>

                        <dl class="grid gap-3 text-sm">
                            <div class="flex justify-between gap-4 border-b border-forest/10 pb-2">
                                <dt class="text-stone">{{ __('listings.fields.status') }}</dt>
                                <dd class="font-medium text-ink">{{ __('listings.status.'.$item->status->value) }}</dd>
                            </div>
                            <div class="flex justify-between gap-4 border-b border-forest/10 pb-2">
                                <dt class="text-stone">{{ __('listings.fields.category') }}</dt>
                                <dd class="font-medium text-ink">{{ $item->category?->translatedName() }}</dd>
                            </div>
                            <div class="flex justify-between gap-4 border-b border-forest/10 pb-2">
                                <dt class="text-stone">{{ __('listings.fields.area') }}</dt>
                                <dd class="font-medium text-ink">{{ $item->area?->translatedName() }}</dd>
                            </div>
                            <div class="flex justify-between gap-4 border-b border-forest/10 pb-2">
                                <dt class="text-stone">{{ __('listings.fields.condition') }}</dt>
                                <dd class="font-medium text-ink">{{ __('listings.condition.'.$item->condition->value) }}</dd>
                            </div>
                            @if ($item->purchase_year)
                                <div class="flex justify-between gap-4 border-b border-forest/10 pb-2">
                                    <dt class="text-stone">{{ __('listings.fields.purchase_year') }}</dt>
                                    <dd class="font-medium text-ink">{{ $item->purchase_year }}</dd>
                                </div>
                            @endif
                        </dl>

                        <div>
                            <h3 class="font-display text-base font-semibold text-ink">{{ __('listings.fields.description') }}</h3>
                            <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-stone">{{ $item->description }}</p>
                        </div>

                        @if ($item->reason_for_selling)
                            <div>
                                <h3 class="font-display text-base font-semibold text-ink">{{ __('listings.fields.reason_for_selling') }}</h3>
                                <p class="mt-2 text-sm text-stone">{{ $item->reason_for_selling }}</p>
                            </div>
                        @endif

                        @if (! empty($item->attributes))
                            <div>
                                <h3 class="font-display text-base font-semibold text-ink">{{ __('listings.fields.attributes') }}</h3>
                                <dl class="mt-2 grid gap-2 text-sm">
                                    @foreach ($item->attributes as $key => $value)
                                        <div class="flex justify-between gap-4">
                                            <dt class="text-stone">{{ __('listings.attributes.'.$key) }}</dt>
                                            <dd class="font-medium text-ink">{{ $value }}</dd>
                                        </div>
                                    @endforeach
                                </dl>
                            </div>
                        @endif

                        @if ($item->status->value === 'rejected' && $item->rejection_reason)
                            <div class="rounded-xl bg-red-50 p-4 text-sm text-red-800">
                                <p class="font-semibold">{{ __('listings.rejection_reason') }}</p>
                                <p class="mt-1">{{ $item->rejection_reason }}</p>
                            </div>
                        @endif

                        <div class="flex flex-wrap gap-3 pt-2">
                            @if ($item->status === \App\Enums\ItemStatus::Active)
                                <a href="{{ route('items.show', ['item' => $item, 'slug' => $item->publicSlug()]) }}" class="inline-flex rounded-xl border border-forest/20 bg-white px-4 py-2.5 text-sm font-semibold text-forest hover:bg-fog">{{ __('listings.view_public') }}</a>
                            @endif

                            @can('update', $item)
                                <a href="{{ route('listings.edit', $item) }}" class="inline-flex rounded-xl bg-forest px-4 py-2.5 text-sm font-semibold text-white hover:bg-forest-deep">{{ __('common.actions.edit') }}</a>
                            @endcan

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
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
