@php
    $maxDuration = (int) config('marketplace.featured.max_duration_days', 365);
@endphp

<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm font-medium uppercase tracking-wider text-forest-soft">{{ __('admin.eyebrow') }}</p>
            <h2 class="mt-1 font-display text-2xl font-bold leading-tight text-ink">{{ __('admin.settings.heading') }}</h2>
            <p class="mt-1 text-sm text-stone">{{ __('admin.settings.subheading') }}</p>
        </div>
    </x-slot>

    <div class="py-10 sm:py-12">
        <div class="mx-auto max-w-3xl space-y-6 px-4 sm:px-6 lg:px-8">
            @include('admin.partials.nav')

            <x-auth-session-status :status="session('status')" />

            <form method="POST" action="{{ route('admin.settings.update') }}" class="rounded-panel border border-forest/10 bg-white/90 p-6 shadow-soft sm:p-8">
                @csrf
                @method('PATCH')

                <div>
                    <h3 class="font-display text-lg font-bold text-ink">{{ __('admin.settings.featured_title') }}</h3>
                    <p class="mt-1 text-sm text-stone">{{ __('admin.settings.featured_help') }}</p>
                </div>

                <div class="mt-6 grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="featured-listing-price" class="block text-sm font-medium text-ink">{{ __('admin.settings.price') }}</label>
                        <input
                            id="featured-listing-price"
                            type="number"
                            name="featured_listing_price"
                            value="{{ old('featured_listing_price', $settings->featured_listing_price) }}"
                            min="0"
                            step="0.01"
                            required
                            inputmode="decimal"
                            class="mt-1.5 block w-full rounded-xl border-forest/20 bg-white text-sm text-ink shadow-sm focus:border-forest focus:ring-forest"
                        >
                        <p class="mt-1 text-xs text-stone">{{ __('admin.settings.price_help') }}</p>
                        <x-input-error :messages="$errors->get('featured_listing_price')" class="mt-2" />
                    </div>

                    <div>
                        <label for="featured-listing-duration" class="block text-sm font-medium text-ink">{{ __('admin.settings.duration') }}</label>
                        <input
                            id="featured-listing-duration"
                            type="number"
                            name="featured_listing_duration_days"
                            value="{{ old('featured_listing_duration_days', $settings->featured_listing_duration_days) }}"
                            min="1"
                            max="{{ $maxDuration }}"
                            step="1"
                            required
                            inputmode="numeric"
                            class="mt-1.5 block w-full rounded-xl border-forest/20 bg-white text-sm text-ink shadow-sm focus:border-forest focus:ring-forest"
                        >
                        <p class="mt-1 text-xs text-stone">{{ __('admin.settings.duration_help', ['max' => $maxDuration]) }}</p>
                        <x-input-error :messages="$errors->get('featured_listing_duration_days')" class="mt-2" />
                    </div>
                </div>

                <div class="mt-6 flex items-center justify-end border-t border-forest/10 pt-5">
                    <x-primary-button>{{ __('admin.settings.save') }}</x-primary-button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
