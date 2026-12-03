<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm font-medium uppercase tracking-wider text-forest-soft">{{ __('listings.fields.status') }}: {{ __('listings.status.'.$item->status->value) }}</p>
            <h2 class="mt-1 font-display text-2xl font-bold leading-tight text-ink">{{ __('listings.edit') }}</h2>
        </div>
    </x-slot>

    <div class="py-10 sm:py-12">
        <div class="mx-auto max-w-3xl space-y-6 px-4 sm:px-6 lg:px-8">
            <x-auth-session-status :status="session('status')" />
            <p class="text-sm text-stone">{{ __('listings.reapproval_notice') }}</p>

            <div class="overflow-hidden rounded-panel border border-forest/10 bg-white/90 p-6 shadow-soft sm:p-8">
                <form method="POST" action="{{ route('listings.update', $item) }}" enctype="multipart/form-data" class="space-y-8">
                    @csrf
                    @method('PUT')
                    @include('listings.partials.form', ['item' => $item])

                    <div class="flex flex-wrap gap-3">
                        <x-primary-button>{{ __('listings.update') }}</x-primary-button>
                        <a href="{{ route('listings.show', $item) }}" class="inline-flex items-center rounded-xl px-4 py-2.5 text-sm font-semibold text-stone hover:text-ink">{{ __('common.actions.cancel') }}</a>
                    </div>
                </form>
            </div>

            <div class="overflow-hidden rounded-panel border border-forest/10 bg-white/90 p-6 shadow-soft sm:p-8">
                <h3 class="font-display text-lg font-bold text-ink">{{ __('listings.fields.images') }}</h3>

                <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                    @foreach ($item->images as $image)
                        <div class="overflow-hidden rounded-xl border border-forest/10 bg-fog">
                            <img src="{{ $image->url }}" alt="" class="aspect-square w-full object-cover">
                            <div class="space-y-2 p-2">
                                @if ($image->is_primary)
                                    <span class="block text-center text-xs font-semibold text-forest">{{ __('listings.fields.primary') }}</span>
                                @else
                                    <form method="POST" action="{{ route('listings.images.primary', [$item, $image]) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="w-full rounded-lg bg-mist px-2 py-1.5 text-xs font-semibold text-ink hover:bg-forest/10">{{ __('listings.fields.set_primary') }}</button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('listings.images.destroy', [$item, $image]) }}" onsubmit="return confirm(@js(__('listings.fields.remove_image') . '?'))">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="w-full rounded-lg bg-white px-2 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-50">{{ __('listings.fields.remove_image') }}</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>

                <form method="POST" action="{{ route('listings.images.store', $item) }}" enctype="multipart/form-data" class="mt-6 space-y-3">
                    @csrf
                    <x-input-label for="more_images" :value="__('listings.fields.add_images')" />
                    <input id="more_images" name="images[]" type="file" accept="image/jpeg,image/png,image/webp" multiple required class="block w-full text-sm text-stone file:me-3 file:rounded-lg file:border-0 file:bg-mist file:px-3 file:py-2 file:text-sm file:font-semibold file:text-ink">
                    <x-input-error :messages="$errors->get('images')" class="mt-2" />
                    <x-input-error :messages="collect($errors->get('images.*'))->flatten()->all()" class="mt-2" />
                    <x-secondary-button type="submit">{{ __('listings.fields.add_images') }}</x-secondary-button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
