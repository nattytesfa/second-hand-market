<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm font-medium uppercase tracking-wider text-forest-soft">{{ __('listings.new_listing') }}</p>
            <h2 class="mt-1 font-display text-2xl font-bold leading-tight text-ink">{{ __('listings.create') }}</h2>
        </div>
    </x-slot>

    <div class="py-10 sm:py-12">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
            <p class="mb-6 text-sm text-stone">{{ __('listings.pending_notice') }}</p>

            <div class="overflow-hidden rounded-panel border border-forest/10 bg-white/90 p-6 shadow-soft sm:p-8">
                <form method="POST" action="{{ route('listings.store') }}" enctype="multipart/form-data" class="space-y-8">
                    @csrf
                    @include('listings.partials.form')

                    <div class="flex flex-wrap gap-3">
                        <x-primary-button>{{ __('listings.save') }}</x-primary-button>
                        <a href="{{ route('listings.index') }}" class="inline-flex items-center rounded-xl px-4 py-2.5 text-sm font-semibold text-stone hover:text-ink">{{ __('common.actions.cancel') }}</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
