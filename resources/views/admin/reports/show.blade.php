@php
    $statusStyles = [
        \App\Models\Report::STATUS_PENDING => 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/10',
        \App\Models\Report::STATUS_REVIEWED => 'bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-500/10',
        \App\Models\Report::STATUS_RESOLVED => 'bg-blue-50 text-blue-700 ring-1 ring-inset ring-blue-600/10',
        \App\Models\Report::STATUS_DISMISSED => 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/10',
    ];
    $item = $report->item;
    $reportedUser = $report->reportedUser;
    $conversation = $report->conversation;
@endphp

<x-admin-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="eyebrow">{{ __('admin.reports.heading') }}</p>
                <h2 class="mt-1.5 display-title text-2xl sm:text-[1.75rem]">#{{ $report->id }} · {{ __('reports.reasons.'.$report->reason) }}</h2>
                <p class="mt-1 text-sm text-stone">{{ $report->created_at?->translatedFormat('M j, Y H:i') }}</p>
            </div>
            <a href="{{ route('admin.reports.index') }}" class="btn-secondary">{{ __('admin.reports.back_to_reports') }}</a>
        </div>
    </x-slot>

    <div class="animate-fade-up space-y-6">


        @if ($errors->any())
            <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800" role="alert">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <div class="grid gap-6 lg:grid-cols-3">
            <section class="space-y-6 lg:col-span-2">
                <div class="card card-pad sm:p-8">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="badge {{ $statusStyles[$report->status] ?? 'bg-slate-100 text-slate-600' }}">
                            {{ __('admin.reports.statuses.'.$report->status) }}
                        </span>
                        <span class="text-xs text-stone">{{ __('admin.reports.submitted') }}: {{ $report->created_at?->translatedFormat('M j, Y H:i') }}</span>
                    </div>

                    <h3 class="mt-5 font-display text-lg font-bold text-ink">{{ __('admin.reports.details') }}</h3>
                    <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
                        <div class="rounded-xl bg-slate-50/80 px-4 py-3">
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone">{{ __('admin.reports.reason') }}</dt>
                            <dd class="mt-1 font-semibold text-ink">{{ __('reports.reasons.'.$report->reason) }}</dd>
                        </div>
                        <div class="rounded-xl bg-slate-50/80 px-4 py-3">
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone">{{ __('admin.reports.reporter') }}</dt>
                            <dd class="mt-1 font-semibold text-ink">{{ $report->reporter?->name }}</dd>
                            <dd class="mt-0.5 text-xs text-stone">{{ $report->reporter?->phone }}</dd>
                        </div>
                    </dl>

                    <h3 class="mt-6 font-display text-lg font-bold text-ink">{{ __('admin.reports.description') }}</h3>
                    <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-stone">
                        {{ $report->description ?: __('admin.reports.no_description') }}
                    </p>

                    @if ($report->admin_message)
                        <div class="mt-6 rounded-2xl border border-slate-200 bg-slate-50/80 p-4">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-stone">{{ __('admin.reports.message_to_reported_user') }}</p>
                            <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-ink">{{ $report->admin_message }}</p>
                        </div>
                    @endif
                </div>

                <div class="card card-pad sm:p-8">
                    <h3 class="font-display text-lg font-bold text-ink">{{ __('admin.reports.target') }}</h3>

                    @if ($item)
                        <div class="mt-4 flex flex-wrap items-start gap-4">
                            @if ($item->primaryImage)
                                <img src="{{ $item->primaryImage->url }}" alt="" class="h-20 w-20 rounded-xl object-cover ring-1 ring-slate-200">
                            @else
                                <span class="flex h-20 w-20 items-center justify-center rounded-xl bg-slate-100 text-xs text-stone">{{ __('listings.fields.images') }}</span>
                            @endif
                            <div class="min-w-0 flex-1">
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-stone">{{ __('admin.reports.reported_item') }}</p>
                                <a href="{{ route('admin.listings.show', $item) }}" class="mt-1 block font-semibold text-ink hover:text-forest">{{ $item->title }}</a>
                                <p class="mt-1 text-sm text-stone">{{ __('listings.status.'.$item->status->value) }} · {{ number_format((float) $item->price, 2) }} ETB</p>
                                <p class="mt-1 text-xs text-stone">{{ $item->user?->name }} · {{ $item->created_at?->translatedFormat('M j, Y') }}</p>
                            </div>
                        </div>
                    @elseif ($reportedUser)
                        <div class="mt-4 flex items-center gap-4">
                            <x-user-avatar :user="$reportedUser" size="xl" tone="ink" />
                            <div class="min-w-0">
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-stone">{{ __('admin.reports.reported_user') }}</p>
                                <a href="{{ route('admin.users.show', $reportedUser) }}" class="mt-1 block font-semibold text-ink hover:text-forest">{{ $reportedUser->name }}</a>
                                <p class="mt-1 text-sm text-stone">{{ $reportedUser->phone }} · {{ __('admin.users.statuses.'.$reportedUser->status) }}</p>
                            </div>
                        </div>
                    @elseif ($conversation)
                        <div class="mt-4">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-stone">{{ __('admin.reports.participants') }}</p>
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
                                        <a href="{{ route('admin.users.show', $participant) }}" class="rounded-xl bg-slate-50/80 px-4 py-3 ring-1 ring-inset ring-slate-100 transition hover:bg-slate-100">
                                            <span class="block text-[11px] font-semibold uppercase tracking-wider text-stone">{{ $role }}</span>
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
                <div class="card card-pad">
                    <h3 class="font-display text-base font-semibold text-ink">{{ __('admin.reports.review_actions') }}</h3>

                    <form method="POST" action="{{ route('admin.reports.status', $report) }}" class="mt-4 space-y-3">
                        @csrf
                        @method('PATCH')
                        <div>
                            <label for="report-status" class="field-label">{{ __('admin.reports.filter_status') }}</label>
                            <select id="report-status" name="status" required class="input mt-1.5">
                                @foreach (\App\Models\Report::REVIEW_STATUSES as $status)
                                    <option value="{{ $status }}" @selected(old('status', $report->status) === $status)>{{ __('admin.reports.statuses.'.$status) }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('status')" class="mt-1.5" />
                        </div>

                        <div>
                            <label for="admin-message" class="field-label">{{ __('admin.reports.message_to_reported_user') }}</label>
                            <textarea id="admin-message" name="admin_message" rows="4" maxlength="1000" class="input mt-1.5" placeholder="{{ __('admin.reports.admin_message_placeholder') }}">{{ old('admin_message', $report->admin_message) }}</textarea>
                            <p class="mt-1.5 text-xs leading-relaxed text-stone">{{ __('admin.reports.admin_message_help') }}</p>
                            <x-input-error :messages="$errors->get('admin_message')" class="mt-1.5" />
                        </div>

                        <x-primary-button class="w-full justify-center">{{ __('admin.reports.update_status') }}</x-primary-button>
                    </form>
                </div>

                @if ($item)
                    @can('remove', $item)
                        <div class="rounded-2xl border border-rose-200 bg-rose-50/70 p-5 shadow-soft">
                            <h3 class="font-display text-base font-semibold text-rose-800">{{ __('admin.reports.listing_actions') }}</h3>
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
                @endif

                @if ($reportedUser && auth()->user()->can('manageStatus', $reportedUser))
                    <div class="card card-pad">
                        <h3 class="font-display text-base font-semibold text-ink">{{ __('admin.reports.user_actions') }}</h3>
                        <div class="mt-4">
                            @include('admin.partials.user-status-actions', ['user' => $reportedUser])
                        </div>
                    </div>
                @endif
            </aside>
        </div>
    </div>
</x-admin-layout>
