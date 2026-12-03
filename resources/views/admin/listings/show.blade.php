@php
    $seller = $item->user;
    $parentCategory = $item->category?->parent;
    $canAct = $item->status === \App\Enums\ItemStatus::Pending && ! $item->isOwnedBy(Auth::user());
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-medium uppercase tracking-wider text-forest-soft">{{ __('moderation.review') }}</p>
                <h2 class="mt-1 font-display text-2xl font-bold leading-tight text-ink">{{ $item->title }}</h2>
            </div>
            <div class="flex flex-wrap gap-4">
                <a href="{{ route('admin.listings.index') }}" class="text-sm font-semibold text-stone transition hover:text-ink">{{ __('admin.listings.back_to_listings') }}</a>
                <a href="{{ route('admin.listings.pending') }}" class="text-sm font-semibold text-stone transition hover:text-ink">{{ __('moderation.back_to_queue') }}</a>
            </div>
        </div>
    </x-slot>

    <div class="py-10 sm:py-12">
        <div class="mx-auto max-w-6xl space-y-6 px-4 sm:px-6 lg:px-8">
            @include('admin.partials.nav')

            <x-auth-session-status :status="session('status')" />

            <div class="grid gap-6 lg:grid-cols-3">
                <section class="space-y-6 lg:col-span-2">
                    <div class="rounded-panel border border-forest/10 bg-white/90 p-6 shadow-soft sm:p-8">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-lg bg-mist px-2.5 py-1 text-xs font-semibold text-stone">{{ __('listings.status.'.$item->status->value) }}</span>
                            @if ($item->is_featured)
                                <span class="rounded-lg bg-saffron px-2.5 py-1 text-xs font-semibold text-forest-deep">{{ __('listings.fields.featured') }}</span>
                            @endif
                            <span class="text-xs text-stone">{{ __('moderation.submitted_at') }}: {{ $item->created_at?->translatedFormat('M j, Y H:i') }}</span>
                        </div>

                        <h3 class="mt-5 font-display text-xl font-semibold text-ink">{{ __('listings.fields.description') }}</h3>
                        <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-stone">{{ $item->description }}</p>

                        @if ($item->reason_for_selling)
                            <h3 class="mt-6 font-display text-lg font-semibold text-ink">{{ __('listings.fields.reason_for_selling') }}</h3>
                            <p class="mt-2 text-sm text-stone">{{ $item->reason_for_selling }}</p>
                        @endif

                        @if (! empty($item->attributes))
                            <h3 class="mt-6 font-display text-lg font-semibold text-ink">{{ __('listings.fields.attributes') }}</h3>
                            <dl class="mt-3 grid gap-2 text-sm sm:grid-cols-2">
                                @foreach ($item->attributes as $key => $value)
                                    <div class="flex justify-between gap-4 rounded-lg bg-fog/70 px-3 py-2">
                                        <dt class="text-stone">{{ __('listings.attributes.'.$key) }}</dt>
                                        <dd class="text-right font-medium text-ink">{{ $value }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        @endif

                        <h3 class="mt-6 font-display text-lg font-semibold text-ink">{{ __('listings.fields.images') }}</h3>
                        <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3">
                            @forelse ($item->images as $image)
                                <div class="relative overflow-hidden rounded-xl bg-fog">
                                    <img src="{{ $image->url }}" alt="{{ $item->title }}" class="aspect-square w-full object-cover">
                                    @if ($image->is_primary)
                                        <span class="absolute bottom-2 left-2 rounded-lg bg-forest px-2 py-1 text-xs font-semibold text-white">{{ __('listings.fields.primary') }}</span>
                                    @endif
                                </div>
                            @empty
                                <p class="text-sm text-stone">{{ __('listings.fields.images') }}</p>
                            @endforelse
                        </div>
                    </div>
                </section>

                <aside class="space-y-6">
                    <div class="rounded-panel border border-forest/10 bg-white/90 p-6 shadow-soft">
                        <h3 class="font-display text-base font-semibold text-ink">{{ __('listings.fields.price') }}</h3>
                        <p class="mt-1 font-display text-2xl font-bold text-forest">{{ number_format((float) $item->price, 2) }} ETB</p>
                        <p class="mt-1 text-sm text-stone">{{ $item->is_negotiable ? __('listings.public.negotiable') : __('listings.public.fixed_price') }}</p>
                    </div>

                    <div class="rounded-panel border border-forest/10 bg-white/90 p-6 shadow-soft">
                        <h3 class="font-display text-base font-semibold text-ink">{{ __('listings.details') }}</h3>
                        <dl class="mt-3 grid gap-3 text-sm">
                            <div class="flex justify-between gap-4 border-b border-forest/10 pb-2">
                                <dt class="text-stone">{{ __('listings.fields.condition') }}</dt>
                                <dd class="font-medium text-ink">{{ __('listings.condition.'.$item->condition->value) }}</dd>
                            </div>
                            <div class="flex justify-between gap-4 border-b border-forest/10 pb-2">
                                <dt class="text-stone">{{ __('listings.fields.category') }}</dt>
                                <dd class="text-right font-medium text-ink">
                                    {{ $parentCategory?->translatedName() ?? $item->category?->translatedName() }}
                                    @if ($parentCategory && $item->category && $parentCategory->id !== $item->category->id)
                                        <span class="block text-xs text-stone">{{ $item->category->translatedName() }}</span>
                                    @endif
                                </dd>
                            </div>
                            <div class="flex justify-between gap-4 border-b border-forest/10 pb-2">
                                <dt class="text-stone">{{ __('listings.fields.area') }}</dt>
                                <dd class="text-right font-medium text-ink">{{ $item->area?->translatedName() }}</dd>
                            </div>
                            @if ($item->purchase_year)
                                <div class="flex justify-between gap-4">
                                    <dt class="text-stone">{{ __('listings.fields.purchase_year') }}</dt>
                                    <dd class="font-medium text-ink">{{ $item->purchase_year }}</dd>
                                </div>
                            @endif
                        </dl>
                    </div>

                    <div class="rounded-panel border border-forest/10 bg-white/90 p-6 shadow-soft">
                        <h3 class="font-display text-base font-semibold text-ink">{{ __('listings.fields.seller') }}</h3>
                        <div class="mt-3 flex items-center gap-3">
                            @if ($seller?->avatar_url)
                                <img src="{{ $seller->avatar_url }}" alt="" class="h-11 w-11 rounded-full object-cover ring-2 ring-forest/10">
                            @else
                                <span class="flex h-11 w-11 items-center justify-center rounded-full bg-forest text-sm font-bold text-white ring-2 ring-forest/10">
                                    {{ strtoupper(substr($seller?->name ?? '?', 0, 1)) }}
                                </span>
                            @endif
                            <div class="min-w-0">
                                <p class="truncate font-semibold text-ink">{{ $seller?->name }}</p>
                                <p class="text-xs text-stone">{{ $seller?->phone }}</p>
                            </div>
                        </div>
                        <div class="mt-3 space-y-1 text-xs text-stone">
                            <p>{{ __('profile.account_status') }}: <span class="font-medium text-ink">{{ __('profile.status.'.$seller?->status) }}</span></p>
                            <p>{{ $seller?->isPhoneVerified() ? __('listings.public.phone_verified') : __('listings.public.phone_unverified') }}</p>
                        </div>
                    </div>

                    @if ($item->status === \App\Enums\ItemStatus::Pending)
                        @if ($canAct)
                            <div class="rounded-panel border border-forest/10 bg-white/90 p-6 shadow-soft">
                                <h3 class="font-display text-base font-semibold text-ink">{{ __('moderation.actions') }}</h3>

                                <form method="POST" action="{{ route('admin.listings.approve', $item) }}" class="mt-4">
                                    @csrf
                                    @method('PATCH')
                                    <x-primary-button class="w-full justify-center">{{ __('moderation.approve') }}</x-primary-button>
                                </form>

                                <form method="POST" action="{{ route('admin.listings.reject', $item) }}" class="mt-5 space-y-2">
                                    @csrf
                                    @method('PATCH')
                                    <label for="reason" class="block text-sm font-medium text-ink">{{ __('moderation.rejection_reason') }}</label>
                                    <textarea id="reason" name="reason" rows="4" required class="block w-full rounded-xl border-forest/20 bg-white text-sm text-ink shadow-sm focus:border-forest focus:ring-forest" placeholder="{{ __('moderation.rejection_reason_placeholder') }}">{{ old('reason') }}</textarea>
                                    <p class="text-xs text-stone">{{ __('moderation.rejection_reason_help') }}</p>
                                    <x-input-error :messages="$errors->get('reason')" />
                                    <x-danger-button type="submit" class="w-full justify-center">{{ __('moderation.reject') }}</x-danger-button>
                                </form>
                            </div>
                        @else
                            <div class="rounded-panel border border-saffron/40 bg-saffron/10 p-5 text-sm text-forest-deep shadow-soft">
                                {{ __('moderation.owner_cannot_moderate') }}
                            </div>
                        @endif
                    @else
                        <div class="rounded-panel border border-forest/10 bg-white/90 p-5 text-sm text-stone shadow-soft">
                            {{ __('moderation.not_pending') }}
                        </div>
                    @endif

                    @can('remove', $item)
                        <div class="rounded-panel border border-red-200 bg-red-50/70 p-6 shadow-soft">
                            <h3 class="font-display text-base font-semibold text-red-800">{{ __('admin.listings.remove') }}</h3>
                            <p class="mt-2 text-xs leading-relaxed text-red-700">{{ __('admin.listings.remove_help') }}</p>
                            <form method="POST" action="{{ route('admin.listings.destroy', $item) }}" class="mt-4" onsubmit="return confirm(@js(__('admin.listings.confirm_remove')))">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex w-full items-center justify-center rounded-xl bg-red-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-red-500">
                                    {{ __('admin.listings.remove') }}
                                </button>
                            </form>
                        </div>
                    @endcan
                </aside>
            </div>
        </div>
    </div>
</x-app-layout>
