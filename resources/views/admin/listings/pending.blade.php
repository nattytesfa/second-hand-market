<x-admin-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="eyebrow">{{ __('moderation.area') }}</p>
                <h2 class="mt-1.5 display-title text-2xl sm:text-[1.75rem]">{{ __('moderation.pending_queue') }}</h2>
                <p class="mt-1 text-sm text-stone">{{ __('moderation.pending_queue_help') }}</p>
            </div>
            <a href="{{ route('admin.listings.index') }}" class="btn-secondary">{{ __('admin.listings.back_to_listings') }}</a>
        </div>
    </x-slot>

    <div class="animate-fade-up space-y-6">


        @if ($items->isEmpty())
            <div class="card px-6 py-16 text-center">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-stone">
                    <svg class="h-6 w-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                </span>
                <p class="mt-3 text-sm text-stone">{{ __('moderation.no_pending') }}</p>
            </div>
        @else
            <div class="card overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <h3 class="font-display text-base font-semibold text-ink">{{ __('moderation.pending_queue') }}</h3>
                    <span class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700 ring-1 ring-inset ring-amber-600/10">{{ number_format($items->total()) }}</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>{{ __('listings.fields.images') }}</th>
                                <th>{{ __('listings.fields.title') }}</th>
                                <th>{{ __('listings.fields.seller') }}</th>
                                <th>{{ __('listings.fields.category') }}</th>
                                <th>{{ __('listings.fields.area') }}</th>
                                <th class="text-right">{{ __('listings.fields.price') }}</th>
                                <th>{{ __('moderation.submitted_at') }}</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($items as $item)
                                <tr>
                                    <td>
                                        @if ($item->primaryImage)
                                            <img src="{{ $item->primaryImage->url }}" alt="" class="h-12 w-12 rounded-lg object-cover ring-1 ring-slate-200">
                                        @else
                                            <span class="flex h-12 w-12 items-center justify-center rounded-lg bg-slate-100 text-xs text-stone">{{ __('listings.fields.images') }}</span>
                                        @endif
                                    </td>
                                    <td class="max-w-xs">
                                        <a href="{{ route('admin.listings.show', $item) }}" class="font-semibold text-ink hover:text-forest">{{ $item->title }}</a>
                                        <p class="mt-1 text-xs text-stone">{{ __('listings.condition.'.$item->condition->value) }}</p>
                                    </td>
                                    <td class="text-stone">{{ $item->user?->name }}</td>
                                    <td class="text-stone">{{ $item->category?->translatedName() }}</td>
                                    <td class="text-stone">{{ $item->area?->translatedName() }}</td>
                                    <td class="whitespace-nowrap text-right font-semibold text-forest">{{ number_format((float) $item->price, 2) }} ETB</td>
                                    <td class="whitespace-nowrap text-stone">{{ $item->created_at?->translatedFormat('M j, Y') }}</td>
                                    <td class="text-right whitespace-nowrap">
                                        <a href="{{ route('admin.listings.show', $item) }}" class="inline-flex items-center gap-1.5 rounded-lg bg-forest px-3 py-1.5 text-xs font-semibold text-white shadow-sm transition hover:bg-forest-deep">
                                            {{ __('moderation.review') }}
                                            <svg class="h-3.5 w-3.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                                            </svg>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div>
                {{ $items->links() }}
            </div>
        @endif
    </div>
</x-admin-layout>
