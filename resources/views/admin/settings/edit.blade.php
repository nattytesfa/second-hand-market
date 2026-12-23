@php
    $maxDuration = (int) config('marketplace.featured.max_duration_days', 365);
@endphp

<x-admin-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="eyebrow">{{ __('admin.eyebrow') }}</p>
                <h2 class="mt-1.5 display-title text-2xl sm:text-[1.75rem]">{{ __('admin.settings.heading') }}</h2>
                <p class="mt-1 text-sm text-stone">{{ __('admin.settings.subheading') }}</p>
            </div>
        </div>
    </x-slot>

    <div class="animate-fade-up space-y-6">

        <x-auth-session-status :status="session('status')" />

        <form method="POST" action="{{ route('admin.settings.update') }}" class="grid gap-6 lg:grid-cols-3">
            @csrf
            @method('PATCH')

            <div class="space-y-6 lg:col-span-2">
                <div class="card overflow-hidden">
                    <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/60 px-6 py-4 sm:px-8">
                        <span class="rounded-lg bg-white p-2 text-forest shadow-sm ring-1 ring-inset ring-slate-200">
                            <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m11.48 3.499a.562.562 0 0 1 1.04 0l2.125 5.111a.563.563 0 0 0 .475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 0 0-.182.557l1.285 5.385a.562.562 0 0 1-.84.61l-4.725-2.885a.562.562 0 0 0-.586 0L6.982 20.54a.562.562 0 0 1-.84-.61l1.285-5.386a.562.562 0 0 0-.182-.557l-4.204-3.602a.562.562 0 0 1 .321-.988l5.518-.442a.563.563 0 0 0 .475-.345L11.48 3.5Z" />
                            </svg>
                        </span>
                        <div>
                            <h3 class="font-display text-base font-semibold text-ink">{{ __('admin.settings.featured_title') }}</h3>
                            <p class="text-xs text-stone">{{ __('admin.settings.featured_help') }}</p>
                        </div>
                    </div>

                    <div class="card-pad sm:p-8">
                        <div class="grid gap-5 sm:grid-cols-2">
                            <div>
                                <label for="featured-listing-price" class="field-label">{{ __('admin.settings.price') }}</label>
                                <input
                                    id="featured-listing-price"
                                    type="number"
                                    name="featured_listing_price"
                                    value="{{ old('featured_listing_price', $settings->featured_listing_price) }}"
                                    min="0"
                                    step="0.01"
                                    required
                                    inputmode="decimal"
                                    class="input mt-1.5"
                                >
                                <p class="mt-1 text-xs text-stone">{{ __('admin.settings.price_help') }}</p>
                                <x-input-error :messages="$errors->get('featured_listing_price')" class="mt-2" />
                            </div>

                            <div>
                                <label for="featured-listing-duration" class="field-label">{{ __('admin.settings.duration') }}</label>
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
                                    class="input mt-1.5"
                                >
                                <p class="mt-1 text-xs text-stone">{{ __('admin.settings.duration_help', ['max' => $maxDuration]) }}</p>
                                <x-input-error :messages="$errors->get('featured_listing_duration_days')" class="mt-2" />
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-3 border-t border-slate-100 bg-slate-50/40 px-6 py-4 sm:px-8">
                        <p class="text-xs text-stone">{{ __('admin.settings.duration_help', ['max' => $maxDuration]) }}</p>
                        <x-primary-button>{{ __('admin.settings.save') }}</x-primary-button>
                    </div>
                </div>
            </div>

            <aside class="space-y-6">
                <div class="card card-pad">
                    <h3 class="font-display text-base font-semibold text-ink">{{ __('admin.settings.heading') }}</h3>
                    <dl class="mt-4 space-y-4 text-sm">
                        <div>
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone">{{ __('admin.settings.featured_title') }}</dt>
                            <dd class="mt-1 leading-relaxed text-stone">{{ __('admin.settings.featured_help') }}</dd>
                        </div>
                        <div class="border-t border-slate-100 pt-4">
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone">{{ __('admin.settings.price') }}</dt>
                            <dd class="mt-1 leading-relaxed text-stone">{{ __('admin.settings.price_help') }}</dd>
                        </div>
                        <div class="border-t border-slate-100 pt-4">
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone">{{ __('admin.settings.duration') }}</dt>
                            <dd class="mt-1 leading-relaxed text-stone">{{ __('admin.settings.duration_help', ['max' => $maxDuration]) }}</dd>
                        </div>
                    </dl>
                </div>

                <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-soft">
                    <p class="text-xs leading-relaxed text-stone">{{ __('admin.settings.subheading') }}</p>
                </div>
            </aside>
        </form>
    </div>
</x-admin-layout>
