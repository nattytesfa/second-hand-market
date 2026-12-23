<x-app-layout>
    <form method="POST" action="{{ route('listings.store') }}" enctype="multipart/form-data" class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]">
        @csrf

        <div class="min-w-0 space-y-6">
            @include('listings.partials.form')

            <div class="card card-pad flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-stone">{{ __('listings.pending_notice') }}</p>
                <div class="flex flex-wrap items-center gap-3">
                    <a href="{{ route('listings.index') }}" class="btn-ghost">{{ __('common.actions.cancel') }}</a>
                    <x-primary-button>{{ __('listings.save') }}</x-primary-button>
                </div>
            </div>
        </div>

        <aside class="space-y-4 xl:sticky xl:top-24">
            <section class="card card-pad">
                <p class="eyebrow">{{ __('listings.details') }}</p>
                <ol class="mt-4 space-y-4">
                    @foreach ([
                        ['number' => '01', 'label' => __('listings.fields.title')],
                        ['number' => '02', 'label' => __('listings.fields.category')],
                        ['number' => '03', 'label' => __('listings.fields.price')],
                        ['number' => '04', 'label' => __('listings.fields.attributes')],
                        ['number' => '05', 'label' => __('listings.fields.images')],
                    ] as $step)
                        <li class="flex items-center gap-3">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-forest/10 text-[11px] font-bold text-forest">{{ $step['number'] }}</span>
                            <span class="text-sm font-medium text-ink">{{ $step['label'] }}</span>
                        </li>
                    @endforeach
                </ol>
            </section>

            <section class="card card-pad space-y-4">
                <div>
                    <h3 class="font-display text-sm font-bold text-ink">{{ __('listings.fields.images') }}</h3>
                    <p class="mt-1 text-xs leading-relaxed text-stone">{{ __('listings.help.images', ['max' => $maxImages]) }}</p>
                </div>
                <div class="border-t border-slate-100 pt-4">
                    <h3 class="font-display text-sm font-bold text-ink">{{ __('listings.fields.attributes') }}</h3>
                    <p class="mt-1 text-xs leading-relaxed text-stone">{{ __('listings.help.category_attributes') }}</p>
                </div>
                <div class="border-t border-slate-100 pt-4">
                    <h3 class="font-display text-sm font-bold text-ink">{{ __('listings.fields.area') }}</h3>
                    <p class="mt-1 text-xs leading-relaxed text-stone">{{ __('listings.help.area') }}</p>
                </div>
            </section>
        </aside>
    </form>
</x-app-layout>
