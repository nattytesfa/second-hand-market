<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-medium uppercase tracking-wider text-forest-soft">{{ __('moderation.area') }}</p>
                <h2 class="mt-1 font-display text-2xl font-bold leading-tight text-ink">{{ __('moderation.pending_queue') }}</h2>
            </div>
            <p class="text-sm text-stone">{{ __('moderation.pending_queue_help') }}</p>
        </div>
    </x-slot>

    <div class="py-10 sm:py-12">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @include('admin.partials.nav')

            <x-auth-session-status :status="session('status')" />

            @if ($items->isEmpty())
                <div class="rounded-panel border border-forest/10 bg-white/90 p-8 text-center shadow-soft">
                    <p class="text-ink">{{ __('moderation.no_pending') }}</p>
                </div>
            @else
                <div class="overflow-hidden rounded-panel border border-forest/10 bg-white/90 shadow-soft">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-forest/10 text-sm">
                            <thead class="bg-fog/70 text-left text-xs font-semibold uppercase tracking-wider text-stone">
                                <tr>
                                    <th class="px-4 py-3">{{ __('listings.fields.images') }}</th>
                                    <th class="px-4 py-3">{{ __('listings.fields.title') }}</th>
                                    <th class="px-4 py-3">{{ __('listings.fields.seller') }}</th>
                                    <th class="px-4 py-3">{{ __('listings.fields.category') }}</th>
                                    <th class="px-4 py-3">{{ __('listings.fields.area') }}</th>
                                    <th class="px-4 py-3 text-right">{{ __('listings.fields.price') }}</th>
                                    <th class="px-4 py-3">{{ __('moderation.submitted_at') }}</th>
                                    <th class="px-4 py-3"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-forest/10">
                                @foreach ($items as $item)
                                    <tr class="align-middle transition hover:bg-fog/40">
                                        <td class="px-4 py-3">
                                            @if ($item->primaryImage)
                                                <img src="{{ $item->primaryImage->url }}" alt="" class="h-12 w-12 rounded-lg object-cover">
                                            @else
                                                <span class="flex h-12 w-12 items-center justify-center rounded-lg bg-fog text-xs text-stone">{{ __('listings.fields.images') }}</span>
                                            @endif
                                        </td>
                                        <td class="max-w-xs px-4 py-3">
                                            <a href="{{ route('admin.listings.show', $item) }}" class="font-semibold text-ink hover:text-forest">{{ $item->title }}</a>
                                            <p class="mt-1 text-xs text-stone">{{ __('listings.condition.'.$item->condition->value) }}</p>
                                        </td>
                                        <td class="px-4 py-3 text-stone">{{ $item->user?->name }}</td>
                                        <td class="px-4 py-3 text-stone">{{ $item->category?->translatedName() }}</td>
                                        <td class="px-4 py-3 text-stone">{{ $item->area?->translatedName() }}</td>
                                        <td class="px-4 py-3 text-right font-semibold text-forest">{{ number_format((float) $item->price, 2) }} ETB</td>
                                        <td class="px-4 py-3 text-stone">{{ $item->created_at?->translatedFormat('M j, Y') }}</td>
                                        <td class="px-4 py-3 text-right">
                                            <a href="{{ route('admin.listings.show', $item) }}" class="inline-flex rounded-lg bg-forest px-3 py-2 text-xs font-semibold text-white transition hover:bg-forest-deep">
                                                {{ __('moderation.review') }}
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
    </div>
</x-app-layout>
