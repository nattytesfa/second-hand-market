@php
    $statusStyles = [
        \App\Models\Report::STATUS_PENDING => 'bg-saffron/15 text-forest-deep',
        \App\Models\Report::STATUS_REVIEWED => 'bg-mist text-stone',
        \App\Models\Report::STATUS_RESOLVED => 'bg-forest/10 text-forest',
        \App\Models\Report::STATUS_DISMISSED => 'bg-red-100 text-red-700',
    ];
    $item = $report->item;
    $reportedUser = $report->reportedUser;
    $conversation = $report->conversation;
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-medium uppercase tracking-wider text-forest-soft">{{ __('admin.reports.heading') }}</p>
                <h2 class="mt-1 font-display text-2xl font-bold leading-tight text-ink">#{{ $report->id }} · {{ __('reports.reasons.'.$report->reason) }}</h2>
                <p class="mt-1 text-sm text-stone">{{ $report->created_at?->translatedFormat('M j, Y H:i') }}</p>
            </div>
            <a href="{{ route('admin.reports.index') }}" class="text-sm font-semibold text-stone transition hover:text-ink">{{ __('admin.reports.back_to_reports') }}</a>
        </div>
    </x-slot>

    <div class="py-10 sm:py-12">
        <div class="mx-auto max-w-6xl space-y-6 px-4 sm:px-6 lg:px-8">
            @include('admin.partials.nav')

            <x-auth-session-status :status="session('status')" />

            @if ($errors->any())
                <div class="rounded-panel border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <div class="grid gap-6 lg:grid-cols-3">
                <section class="space-y-6 lg:col-span-2">
                    <div class="rounded-panel border border-forest/10 bg-white/90 p-6 shadow-soft sm:p-8">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-lg px-2.5 py-1 text-xs font-semibold {{ $statusStyles[$report->status] ?? 'bg-mist text-stone' }}">
                                {{ __('admin.reports.statuses.'.$report->status) }}
                            </span>
                            <span class="text-xs text-stone">{{ __('admin.reports.submitted') }}: {{ $report->created_at?->translatedFormat('M j, Y H:i') }}</span>
                        </div>

                        <h3 class="mt-5 font-display text-lg font-bold text-ink">{{ __('admin.reports.details') }}</h3>
                        <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
                            <div class="rounded-xl bg-fog/70 px-4 py-3">
                                <dt class="text-xs font-semibold uppercase tracking-wider text-stone">{{ __('admin.reports.reason') }}</dt>
                                <dd class="mt-1 font-semibold text-ink">{{ __('reports.reasons.'.$report->reason) }}</dd>
                            </div>
                            <div class="rounded-xl bg-fog/70 px-4 py-3">
                                <dt class="text-xs font-semibold uppercase tracking-wider text-stone">{{ __('admin.reports.reporter') }}</dt>
                                <dd class="mt-1 font-semibold text-ink">{{ $report->reporter?->name }}</dd>
                                <dd class="mt-0.5 text-xs text-stone">{{ $report->reporter?->phone }}</dd>
                            </div>
                        </dl>

                        <h3 class="mt-6 font-display text-lg font-bold text-ink">{{ __('admin.reports.description') }}</h3>
                        <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-stone">
                            {{ $report->description ?: __('admin.reports.no_description') }}
                        </p>
                    </div>

                    <div class="rounded-panel border border-forest/10 bg-white/90 p-6 shadow-soft sm:p-8">
                        <h3 class="font-display text-lg font-bold text-ink">{{ __('admin.reports.target') }}</h3>

                        @if ($item)
                            <div class="mt-4 flex flex-wrap items-start gap-4">
                                @if ($item->primaryImage)
                                    <img src="{{ $item->primaryImage->url }}" alt="" class="h-20 w-20 rounded-xl object-cover">
                                @else
                                    <span class="flex h-20 w-20 items-center justify-center rounded-xl bg-fog text-xs text-stone">{{ __('listings.fields.images') }}</span>
                                @endif
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs font-semibold uppercase tracking-wider text-stone">{{ __('admin.reports.reported_item') }}</p>
                                    <a href="{{ route('admin.listings.show', $item) }}" class="mt-1 block font-semibold text-ink hover:text-forest">{{ $item->title }}</a>
                                    <p class="mt-1 text-sm text-stone">{{ __('listings.status.'.$item->status->value) }} · {{ number_format((float) $item->price, 2) }} ETB</p>
                                    <p class="mt-1 text-xs text-stone">{{ $item->user?->name }} · {{ $item->created_at?->translatedFormat('M j, Y') }}</p>
                                </div>
                            </div>
                        @elseif ($reportedUser)
                            <div class="mt-4">
                                <p class="text-xs font-semibold uppercase tracking-wider text-stone">{{ __('admin.reports.reported_user') }}</p>
                                <a href="{{ route('admin.users.show', $reportedUser) }}" class="mt-1 block font-semibold text-ink hover:text-forest">{{ $reportedUser->name }}</a>
                                <p class="mt-1 text-sm text-stone">{{ $reportedUser->phone }} · {{ __('admin.users.statuses.'.$reportedUser->status) }}</p>
                            </div>
                        @elseif ($conversation)
                            <div class="mt-4">
                                <p class="text-xs font-semibold uppercase tracking-wider text-stone">{{ __('admin.reports.participants') }}</p>
                                <p class="mt-1 font-semibold text-ink">
                                    {{ __('admin.reports.conversation_between', [
                                        'buyer' => $conversation->buyer?->name ?? __('admin.common.not_available'),
                                        'seller' => $conversation->seller?->name ?? __('admin.common.not_available'),
                                    ]) }}
                                </p>
                                @if ($conversation->item)
                                    <a href="{{ route('admin.listings.show', $conversation->item) }}" class="mt-2 block text-sm font-semibold text-forest hover:text-forest-deep">
                                        {{ $conversation->item->title }}
                                    </a>
                                @endif
                                <div class="mt-4 grid gap-2 sm:grid-cols-2">
                                    @foreach ([[__('admin.reports.buyer'), $conversation->buyer], [__('admin.reports.seller'), $conversation->seller]] as [$role, $participant])
                                        @if ($participant)
                                            <a href="{{ route('admin.users.show', $participant) }}" class="rounded-xl bg-fog/70 px-4 py-3 transition hover:bg-mist">
                                                <span class="block text-xs font-semibold uppercase tracking-wider text-stone">{{ $role }}</span>
                                                <span class="mt-1 block text-sm font-semibold text-ink">{{ $participant->name }}</span>
                                            </a>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        @else
                            <p class="mt-3 text-sm text-stone">{{ __('admin.reports.no_target') }}</p>
                        @endif
                    </div>
                </section>

                <aside class="space-y-6">
                    <div class="rounded-panel border border-forest/10 bg-white/90 p-6 shadow-soft">
                        <h3 class="font-display text-base font-semibold text-ink">{{ __('admin.reports.review_actions') }}</h3>

                        <form method="POST" action="{{ route('admin.reports.status', $report) }}" class="mt-4 space-y-3">
                            @csrf
                            @method('PATCH')
                            <label for="report-status" class="block text-sm font-medium text-ink">{{ __('admin.reports.filter_status') }}</label>
                            <select id="report-status" name="status" required class="block w-full rounded-xl border-forest/20 bg-white text-sm text-ink shadow-sm focus:border-forest focus:ring-forest">
                                @foreach (\App\Models\Report::REVIEW_STATUSES as $status)
                                    <option value="{{ $status }}" @selected($report->status === $status)>{{ __('admin.reports.statuses.'.$status) }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('status')" />
                            <x-primary-button class="w-full justify-center">{{ __('admin.reports.update_status') }}</x-primary-button>
                        </form>
                    </div>

                    @if ($item)
                        @can('remove', $item)
                            <div class="rounded-panel border border-red-200 bg-red-50/70 p-6 shadow-soft">
                                <h3 class="font-display text-base font-semibold text-red-800">{{ __('admin.reports.listing_actions') }}</h3>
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
                    @endif

                    @if ($reportedUser && auth()->user()->can('manageStatus', $reportedUser))
                        <div class="rounded-panel border border-forest/10 bg-white/90 p-6 shadow-soft">
                            <h3 class="font-display text-base font-semibold text-ink">{{ __('admin.reports.user_actions') }}</h3>
                            <div class="mt-4">
                                @include('admin.partials.user-status-actions', ['user' => $reportedUser])
                            </div>
                        </div>
                    @endif
                </aside>
            </div>
        </div>
    </div>
</x-app-layout>
