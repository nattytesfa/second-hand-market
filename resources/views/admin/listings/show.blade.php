@php
    $seller = $item->user;
    $parentCategory = $item->category?->parent;
    $canAct = $item->status === \App\Enums\ItemStatus::Pending && ! $item->isOwnedBy(Auth::user());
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
                <p class="eyebrow">{{ __('moderation.review') }}</p>
                <h2 class="mt-1.5 display-title text-2xl sm:text-[1.75rem]">{{ $item->title }}</h2>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.listings.index') }}" class="btn-secondary">{{ __('admin.listings.back_to_listings') }}</a>
                <a href="{{ route('admin.listings.pending') }}" class="btn-secondary">{{ __('moderation.back_to_queue') }}</a>
            </div>
        </div>
    </x-slot>

    <div class="animate-fade-up space-y-6">

        <x-auth-session-status :status="session('status')" />

        <div class="grid gap-6 lg:grid-cols-3">
            <section class="space-y-6 lg:col-span-2">
                <div class="card card-pad sm:p-8">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="badge {{ $statusStyles[$item->status->value] ?? 'bg-slate-100 text-slate-600' }}">{{ __('listings.status.'.$item->status->value) }}</span>
                        @if ($item->is_featured)
                            <span class="badge bg-saffron/15 text-amber-700 ring-1 ring-inset ring-amber-600/20">{{ __('listings.fields.featured') }}</span>
                        @endif
                        <span class="text-xs text-stone">{{ __('moderation.submitted_at') }}: {{ $item->created_at?->translatedFormat('M j, Y H:i') }}</span>
                    </div>

                    <h3 class="mt-5 font-display text-lg font-bold text-ink">{{ __('listings.fields.description') }}</h3>
                    <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-stone">{{ $item->description }}</p>

                    @if ($item->reason_for_selling)
                        <h3 class="mt-6 font-display text-lg font-bold text-ink">{{ __('listings.fields.reason_for_selling') }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-stone">{{ $item->reason_for_selling }}</p>
                    @endif

                    @if (! empty($item->attributes))
                        <h3 class="mt-6 font-display text-lg font-bold text-ink">{{ __('listings.fields.attributes') }}</h3>
                        <dl class="mt-3 grid gap-2 text-sm sm:grid-cols-2">
                            @foreach ($item->attributes as $key => $value)
                                <div class="flex justify-between gap-4 rounded-xl bg-slate-50/80 px-3.5 py-2.5">
                                    <dt class="text-stone">{{ __('listings.attributes.'.$key) }}</dt>
                                    <dd class="text-right font-medium text-ink">{{ $value }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    @endif

                    <h3 class="mt-6 font-display text-lg font-bold text-ink">{{ __('listings.fields.images') }}</h3>
                    <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3">
                        @forelse ($item->images as $image)
                            <div class="relative overflow-hidden rounded-xl bg-slate-100 ring-1 ring-slate-200">
                                <img src="{{ $image->url }}" alt="{{ $item->title }}" class="aspect-square w-full object-cover">
                                @if ($image->is_primary)
                                    <span class="absolute bottom-2 left-2 rounded-lg bg-slate-900/90 px-2 py-1 text-[11px] font-semibold text-white">{{ __('listings.fields.primary') }}</span>
                                @endif
                            </div>
                        @empty
                            <p class="text-sm text-stone">{{ __('listings.fields.images') }}</p>
                        @endforelse
                    </div>
                </div>
            </section>

            <aside class="space-y-6">
                <div class="card card-pad">
                    <h3 class="font-display text-base font-semibold text-ink">{{ __('listings.fields.price') }}</h3>
                    <p class="mt-1 font-display text-2xl font-extrabold tracking-tight text-ink">{{ number_format((float) $item->price, 2) }} ETB</p>
                    <p class="mt-1 text-sm text-stone">{{ $item->is_negotiable ? __('listings.public.negotiable') : __('listings.public.fixed_price') }}</p>
                </div>

                <div class="card card-pad">
                    <h3 class="font-display text-base font-semibold text-ink">{{ __('listings.details') }}</h3>
                    <dl class="mt-3 grid gap-3 text-sm">
                        <div class="flex justify-between gap-4 border-b border-slate-100 pb-2.5">
                            <dt class="text-stone">{{ __('listings.fields.condition') }}</dt>
                            <dd class="font-medium text-ink">{{ __('listings.condition.'.$item->condition->value) }}</dd>
                        </div>
                        <div class="flex justify-between gap-4 border-b border-slate-100 pb-2.5">
                            <dt class="text-stone">{{ __('listings.fields.category') }}</dt>
                            <dd class="text-right font-medium text-ink">
                                {{ $parentCategory?->translatedName() ?? $item->category?->translatedName() }}
                                @if ($parentCategory && $item->category && $parentCategory->id !== $item->category->id)
                                    <span class="block text-xs text-stone">{{ $item->category->translatedName() }}</span>
                                @endif
                            </dd>
                        </div>
                        <div class="flex justify-between gap-4 border-b border-slate-100 pb-2.5">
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

                <div class="card card-pad">
                    <h3 class="font-display text-base font-semibold text-ink">{{ __('listings.fields.seller') }}</h3>
                    <div class="mt-3 flex items-center gap-3">
                        <x-user-avatar :user="$seller" size="lg" tone="ink" />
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
                        <div class="card card-pad">
                            <h3 class="font-display text-base font-semibold text-ink">{{ __('moderation.actions') }}</h3>

                            <form method="POST" action="{{ route('admin.listings.approve', $item) }}" class="mt-4">
                                @csrf
                                @method('PATCH')
                                <x-primary-button class="w-full justify-center">{{ __('moderation.approve') }}</x-primary-button>
                            </form>

                            <form method="POST" action="{{ route('admin.listings.reject', $item) }}" class="mt-5 space-y-2">
                                @csrf
                                @method('PATCH')
                                <label for="reason" class="field-label">{{ __('moderation.rejection_reason') }}</label>
                                <textarea id="reason" name="reason" rows="4" required class="input" placeholder="{{ __('moderation.rejection_reason_placeholder') }}">{{ old('reason') }}</textarea>
                                <p class="text-xs leading-relaxed text-stone">{{ __('moderation.rejection_reason_help') }}</p>
                                <x-input-error :messages="$errors->get('reason')" />
                                <x-danger-button type="submit" class="w-full justify-center">{{ __('moderation.reject') }}</x-danger-button>
                            </form>
                        </div>
                    @else
                        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm leading-relaxed text-amber-800 shadow-soft">
                            {{ __('moderation.owner_cannot_moderate') }}
                        </div>
                    @endif
                @else
                    <div class="card p-5 text-sm text-stone">
                        {{ __('moderation.not_pending') }}
                    </div>
                @endif

                @can('remove', $item)
                    <div class="rounded-2xl border border-rose-200 bg-rose-50/70 p-5 shadow-soft">
                        <h3 class="font-display text-base font-semibold text-rose-800">{{ __('admin.listings.remove') }}</h3>
                        <p class="mt-2 text-xs leading-relaxed text-rose-700">{{ __('admin.listings.remove_help') }}</p>
                        <form method="POST" action="{{ route('admin.listings.destroy', $item) }}" class="mt-4" onsubmit="return confirm(@js(__('admin.listings.confirm_remove')))">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-danger w-full">
                                {{ __('admin.listings.remove') }}
                            </button>
                        </form>
                    </div>
                @endcan
            </aside>
        </div>
    </div>
</x-admin-layout>
