@php
    $statusStyles = [
        \App\Models\Report::STATUS_PENDING => 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/10',
        \App\Models\Report::STATUS_REVIEWED => 'bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-500/10',
        \App\Models\Report::STATUS_RESOLVED => 'bg-blue-50 text-blue-700 ring-1 ring-inset ring-blue-600/10',
        \App\Models\Report::STATUS_DISMISSED => 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/10',
    ];
@endphp

<x-admin-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="eyebrow">{{ __('admin.eyebrow') }}</p>
                <h2 class="mt-1.5 display-title text-2xl sm:text-[1.75rem]">{{ __('admin.reports.heading') }}</h2>
                <p class="mt-1 text-sm text-stone">{{ __('admin.reports.subheading') }}</p>
            </div>
            <a href="{{ route('admin.reports.index', ['status' => \App\Models\Report::STATUS_PENDING]) }}" class="btn-secondary">{{ __('admin.reports.statuses.pending') }}</a>
        </div>
    </x-slot>

    <div class="animate-fade-up space-y-6">

        <x-auth-session-status :status="session('status')" />

        <form method="GET" action="{{ route('admin.reports.index') }}" class="card card-pad">
            <div class="flex items-center gap-2">
                <span class="rounded-lg bg-slate-100 p-1.5 text-stone">
                    <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 1 1-3 0m3 0a1.5 1.5 0 1 0-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-9.75 0h9.75" />
                    </svg>
                </span>
                <h3 class="font-display text-base font-semibold text-ink">{{ __('admin.common.filter') }}</h3>
            </div>

            <div class="mt-4 grid gap-4 lg:grid-cols-12">
                <div class="lg:col-span-4">
                    <label for="report-search" class="field-label">{{ __('admin.common.search') }}</label>
                    <input
                        id="report-search"
                        type="search"
                        name="q"
                        value="{{ $filters['q'] }}"
                        maxlength="100"
                        placeholder="{{ __('admin.reports.search_placeholder') }}"
                        class="input mt-1.5"
                    >
                </div>

                <div class="lg:col-span-2">
                    <label for="report-status" class="field-label">{{ __('admin.reports.filter_status') }}</label>
                    <select id="report-status" name="status" class="input mt-1.5">
                        <option value="">{{ __('admin.common.all_statuses') }}</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ __('admin.reports.statuses.'.$status) }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-3">
                    <label for="report-target" class="field-label">{{ __('admin.reports.filter_target') }}</label>
                    <select id="report-target" name="target" class="input mt-1.5">
                        <option value="">{{ __('admin.common.all_targets') }}</option>
                        @foreach ($targets as $target)
                            <option value="{{ $target }}" @selected($filters['target'] === $target)>{{ __('admin.reports.targets.'.$target) }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-3">
                    <label for="report-reason" class="field-label">{{ __('admin.reports.filter_reason') }}</label>
                    <select id="report-reason" name="reason" class="input mt-1.5">
                        <option value="">{{ __('admin.common.all_reasons') }}</option>
                        @foreach ($reasons as $reason)
                            <option value="{{ $reason }}" @selected($filters['reason'] === $reason)>{{ __('reports.reasons.'.$reason) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="mt-4 flex flex-wrap gap-2">
                <x-primary-button>{{ __('admin.common.apply') }}</x-primary-button>
                <a href="{{ route('admin.reports.index') }}" class="btn-secondary">{{ __('admin.common.reset') }}</a>
            </div>
        </form>

        <div class="card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                <h3 class="font-display text-base font-semibold text-ink">{{ __('admin.nav.reports') }}</h3>
                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-stone">{{ number_format($reports->total()) }}</span>
            </div>

            @if ($reports->isEmpty())
                <div class="px-6 py-14 text-center">
                    <p class="text-sm text-stone">{{ __('admin.reports.empty') }}</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>{{ __('admin.reports.target') }}</th>
                                <th>{{ __('admin.reports.reason') }}</th>
                                <th>{{ __('admin.reports.reporter') }}</th>
                                <th>{{ __('admin.common.status') }}</th>
                                <th>{{ __('admin.reports.submitted') }}</th>
                                <th class="text-right">{{ __('admin.common.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($reports as $report)
                                @php
                                    $targetType = $report->item_id !== null
                                        ? \App\Models\Report::TARGET_ITEM
                                        : ($report->reported_user_id !== null
                                            ? \App\Models\Report::TARGET_USER
                                            : \App\Models\Report::TARGET_CONVERSATION);
                                    $targetLabel = $report->item?->title
                                        ?? $report->reportedUser?->name
                                        ?? ($report->conversation?->item?->title);
                                @endphp
                                <tr>
                                    <td>
                                        <a href="{{ route('admin.reports.show', $report) }}" class="font-semibold text-ink hover:text-forest">
                                            {{ $targetLabel ?? __('admin.reports.target_deleted') }}
                                        </a>
                                        <p class="mt-0.5 text-xs text-stone">{{ __('admin.reports.targets.'.$targetType) }}</p>
                                    </td>
                                    <td class="text-stone">{{ __('reports.reasons.'.$report->reason) }}</td>
                                    <td class="text-stone">{{ $report->reporter?->name }}</td>
                                    <td>
                                        <span class="badge {{ $statusStyles[$report->status] ?? 'bg-slate-100 text-slate-600' }}">
                                            {{ __('admin.reports.statuses.'.$report->status) }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap text-stone">{{ $report->created_at?->translatedFormat('M j, Y') }}</td>
                                    <td class="text-right">
                                        <a href="{{ route('admin.reports.show', $report) }}" class="text-xs font-semibold text-forest hover:text-forest-deep">{{ __('admin.common.view') }}</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        @if ($reports->isNotEmpty())
            <div>{{ $reports->links() }}</div>
        @endif
    </div>
</x-admin-layout>
