<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="eyebrow">
                    {{ __('listings.fields.status') }}: {{ __('listings.status.'.$item->status->value) }}
                </p>
                <h2 class="display-title mt-1.5 text-2xl leading-tight sm:text-[1.75rem]">{{ __('listings.edit') }}</h2>
                <p class="mt-1.5 max-w-2xl text-sm leading-relaxed text-stone">{{ __('listings.reapproval_notice') }}</p>
            </div>
            <a href="{{ route('listings.show', $item) }}" class="btn-ghost">{{ __('common.actions.cancel') }}</a>
        </div>
    </x-slot>

    <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="min-w-0 space-y-6">
            <x-auth-session-status :status="session('status')" />

            <form method="POST" action="{{ route('listings.update', $item) }}" enctype="multipart/form-data" class="space-y-6">
                @csrf
                @method('PUT')

                @include('listings.partials.form', ['item' => $item])

                <div class="card card-pad flex flex-wrap items-center justify-between gap-3">
                    <p class="text-sm text-stone">{{ __('listings.reapproval_notice') }}</p>
                    <div class="flex flex-wrap items-center gap-3">
                        <a href="{{ route('listings.show', $item) }}" class="btn-ghost">{{ __('common.actions.cancel') }}</a>
                        <x-primary-button>{{ __('listings.update') }}</x-primary-button>
                    </div>
                </div>
            </form>

            <section class="card overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
                    <div>
                        <h3 class="font-display text-base font-bold text-ink">{{ __('listings.fields.images') }}</h3>
                        <p class="mt-0.5 text-xs text-stone">{{ __('listings.help.images', ['max' => $maxImages]) }}</p>
                    </div>
                    <span class="badge bg-slate-100 text-slate-600">{{ $item->images->count() }}</span>
                </div>

                <div class="card-pad space-y-6">
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        @foreach ($item->images as $image)
                            <div class="overflow-hidden rounded-xl border border-slate-200/80 bg-fog">
                                <img src="{{ $image->url }}" alt="" class="aspect-square w-full object-cover">
                                <div class="space-y-2 p-2">
                                    @if ($image->is_primary)
                                        <span class="block rounded-md bg-forest/10 py-1.5 text-center text-xs font-semibold text-forest">{{ __('listings.fields.primary') }}</span>
                                    @else
                                        <form method="POST" action="{{ route('listings.images.primary', [$item, $image]) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn-secondary w-full px-2 py-1.5 text-xs">{{ __('listings.fields.set_primary') }}</button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('listings.images.destroy', [$item, $image]) }}" onsubmit="return confirm(@js(__('listings.fields.remove_image') . '?'))">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-danger w-full px-2 py-1.5 text-xs">{{ __('listings.fields.remove_image') }}</button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <form method="POST" action="{{ route('listings.images.store', $item) }}" enctype="multipart/form-data" class="space-y-3 rounded-xl border border-dashed border-slate-300 bg-slate-50/60 p-4">
                        @csrf
                        <x-input-label for="more_images" :value="__('listings.fields.add_images')" />
                        <input id="more_images" name="images[]" type="file" accept="image/jpeg,image/png,image/webp" multiple required class="input text-xs file:me-3 file:rounded-lg file:border-0 file:bg-forest file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white hover:file:bg-forest-deep">
                        <x-input-error :messages="$errors->get('images')" class="mt-2" />
                        <x-input-error :messages="collect($errors->get('images.*'))->flatten()->all()" class="mt-2" />
                        <x-secondary-button type="submit">{{ __('listings.fields.add_images') }}</x-secondary-button>
                    </form>
                </div>
            </section>
        </div>

        <aside class="space-y-4 xl:sticky xl:top-24">
            <section class="card card-pad">
                <p class="eyebrow">{{ __('listings.fields.status') }}</p>
                <p class="mt-3 font-display text-lg font-bold text-ink">{{ __('listings.status.'.$item->status->value) }}</p>
                <p class="mt-1 text-xs text-stone">{{ __('listings.fields.published') }} {{ $item->created_at?->translatedFormat('M j, Y') }}</p>
            </section>

            <section class="card card-pad space-y-4">
                <div>
                    <h3 class="font-display text-sm font-bold text-ink">{{ __('listings.edit') }}</h3>
                    <p class="mt-1 text-xs leading-relaxed text-stone">{{ __('listings.reapproval_notice') }}</p>
                </div>
                <div class="border-t border-slate-100 pt-4">
                    <h3 class="font-display text-sm font-bold text-ink">{{ __('listings.fields.images') }}</h3>
                    <p class="mt-1 text-xs leading-relaxed text-stone">{{ __('listings.help.images', ['max' => $maxImages]) }}</p>
                </div>
                <div class="border-t border-slate-100 pt-4">
                    <h3 class="font-display text-sm font-bold text-ink">{{ __('listings.fields.attributes') }}</h3>
                    <p class="mt-1 text-xs leading-relaxed text-stone">{{ __('listings.help.category_attributes') }}</p>
                </div>
            </section>
        </aside>
    </div>
</x-app-layout>
