<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-medium uppercase tracking-wider text-forest-soft">{{ __('navigation.my_listings') }}</p>
                <h2 class="mt-1 font-display text-2xl font-bold leading-tight text-ink">{{ __('listings.my_listings') }}</h2>
            </div>
            <a href="{{ route('listings.create') }}" class="inline-flex items-center justify-center rounded-xl bg-forest px-4 py-2.5 text-sm font-semibold text-white shadow-soft hover:bg-forest-deep">
                {{ __('listings.create') }}
            </a>
        </div>
    </x-slot>

    <div class="py-10 sm:py-12">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <x-auth-session-status class="mb-6" :status="session('status')" />

            @if ($items->isEmpty())
                <div class="rounded-panel border border-forest/10 bg-white/90 p-8 text-center shadow-soft">
                    <p class="text-ink">{{ __('listings.empty') }}</p>
                    <a href="{{ route('listings.create') }}" class="mt-4 inline-flex rounded-xl bg-forest px-4 py-2.5 text-sm font-semibold text-white hover:bg-forest-deep">{{ __('listings.create') }}</a>
                </div>
            @else
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($items as $item)
                        <a href="{{ route('listings.show', $item) }}" class="overflow-hidden rounded-panel border border-forest/10 bg-white/90 shadow-soft transition hover:border-forest/25">
                            @if ($item->primaryImage)
                                <img src="{{ $item->primaryImage->url }}" alt="" class="aspect-[4/3] w-full object-cover">
                            @else
                                <div class="flex aspect-[4/3] items-center justify-center bg-fog text-sm text-stone">{{ __('listings.fields.images') }}</div>
                            @endif
                            <div class="p-4">
                                <div class="flex items-start justify-between gap-3">
                                    <h3 class="font-display text-lg font-semibold text-ink">{{ $item->title }}</h3>
                                    <span class="shrink-0 rounded-lg bg-mist px-2 py-1 text-xs font-medium text-stone">{{ __('listings.status.'.$item->status->value) }}</span>
                                </div>
                                <p class="mt-2 text-sm font-semibold text-forest">{{ number_format((float) $item->price, 2) }} ETB</p>
                                <p class="mt-1 text-sm text-stone">{{ $item->category?->translatedName() }} · {{ $item->area?->translatedName() }}</p>
                            </div>
                        </a>
                    @endforeach
                </div>

                <div class="mt-8">
                    {{ $items->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
