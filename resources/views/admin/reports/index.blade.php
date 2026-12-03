@php
    $statusStyles = [
        \App\Models\Report::STATUS_PENDING => 'bg-saffron/15 text-forest-deep',
        \App\Models\Report::STATUS_REVIEWED => 'bg-mist text-stone',
        \App\Models\Report::STATUS_RESOLVED => 'bg-forest/10 text-forest',
        \App\Models\Report::STATUS_DISMISSED => 'bg-red-100 text-red-700',
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm font-medium uppercase tracking-wider text-forest-soft">{{ __('admin.eyebrow') }}</p>
            <h2 class="mt-1 font-display text-2xl font-bold leading-tight text-ink">{{ __('admin.reports.heading') }}</h2>
            <p class="mt-1 text-sm text-stone">{{ __('admin.reports.subheading') }}</p>
        </div>
    </x-slot>

    <div class="py-10 sm:py-12">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @include('admin.partials.nav')

            <x-auth-session-status :status="session('status')" />

            <form method="GET" action="{{ route('admin.reports.index') }}" class="rounded-panel border border-forest/10 bg-white/90 p-4 shadow-soft sm:p-5">
                <div class="grid gap-4 lg:grid-cols-12">
                    <div class="lg:col-span-4">
                        <label for="report-search" class="block text-xs font-semibold uppercase tracking-wider text-stone">{{ __('admin.common.search') }}</label>
                        <input
                            id="report-search"
                            type="search"
                            name="q"
                            value="{{ $filters['q'] }}"
                            maxlength="100"
                            placeholder="{{ __('admin.reports.search_placeholder') }}"
                            class="mt-1.5 w-full rounded-xl border-forest/15 bg-white py-2.5 text-sm text-ink focus:border-forest focus:ring-forest"
                        >
                    </div>

                    <div class="lg:col-span-2">
                        <label for="report-status" class="block text-xs font-semibold uppercase tracking-wider text-stone">{{ __('admin.reports.filter_status') }}</label>
                        <select id="report-status" name="status" class="mt-1.5 w-full rounded-xl border-forest/15 bg-white py-2.5 text-sm text-ink focus:border-forest focus:ring-forest">
                            <option value="">{{ __('admin.common.all_statuses') }}</option>
                            @foreach ($statuses as $status)
                                <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ __('admin.reports.statuses.'.$status) }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="lg:col-span-3">
                        <label for="report-target" class="block text-xs font-semibold uppercase tracking-wider text-stone">{{ __('admin.reports.filter_target') }}</label>
                        <select id="report-target" name="target" class="mt-1.5 w-full rounded-xl border-forest/15 bg-white py-2.5 text-sm text-ink focus:border-forest focus:ring-forest">
                            <option value="">{{ __('admin.common.all_targets') }}</option>
                            @foreach ($targets as $target)
                                <option value="{{ $target }}" @selected($filters['target'] === $target)>{{ __('admin.reports.targets.'.$target) }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="lg:col-span-3">
                        <label for="report-reason" class="block text-xs font-semibold uppercase tracking-wider text-stone">{{ __('admin.reports.filter_reason') }}</label>
                        <select id="report-reason" name="reason" class="mt-1.5 w-full rounded-xl border-forest/15 bg-white py-2.5 text-sm text-ink focus:border-forest focus:ring-forest">
                            <option value="">{{ __('admin.common.all_reasons') }}</option>
                            @foreach ($reasons as $reason)
                                <option value="{{ $reason }}" @selected($filters['reason'] === $reason)>{{ __('reports.reasons.'.$reason) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="mt-4 flex flex-wrap gap-2">
                    <x-primary-button>{{ __('admin.common.apply') }}</x-primary-button>
                    <a href="{{ route('admin.reports.index') }}" class="inline-flex items-center justify-center rounded-xl border border-forest/15 bg-white px-5 py-2.5 text-sm font-semibold text-stone transition hover:border-forest/30 hover:text-ink">
                        {{ __('admin.common.reset') }}
                    </a>
                </div>
            </form>

            <div class="overflow-hidden rounded-panel border border-forest/10 bg-white/90 shadow-soft">
                @if ($reports->isEmpty())
                    <p class="p-8 text-center text-sm text-stone">{{ __('admin.reports.empty') }}</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-forest/10 text-sm">
                            <thead class="bg-fog/70 text-left text-xs font-semibold uppercase tracking-wider text-stone">
                                <tr>
                                    <th class="px-4 py-3">{{ __('admin.reports.target') }}</th>
                                    <th class="px-4 py-3">{{ __('admin.reports.reason') }}</th>
                                    <th class="px-4 py-3">{{ __('admin.reports.reporter') }}</th>
                                    <th class="px-4 py-3">{{ __('admin.common.status') }}</th>
                                    <th class="px-4 py-3">{{ __('admin.reports.submitted') }}</th>
                                    <th class="px-4 py-3 text-right">{{ __('admin.common.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-forest/10">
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
                                    <tr class="align-middle transition hover:bg-fog/40">
                                        <td class="px-4 py-3">
                                            <a href="{{ route('admin.reports.show', $report) }}" class="font-semibold text-ink hover:text-forest">
                                                {{ $targetLabel ?? __('admin.reports.target_deleted') }}
                                            </a>
                                            <p class="mt-0.5 text-xs text-stone">{{ __('admin.reports.targets.'.$targetType) }}</p>
                                        </td>
                                        <td class="px-4 py-3 text-stone">{{ __('reports.reasons.'.$report->reason) }}</td>
                                        <td class="px-4 py-3 text-stone">{{ $report->reporter?->name }}</td>
                                        <td class="px-4 py-3">
                                            <span class="rounded-lg px-2.5 py-1 text-xs font-semibold {{ $statusStyles[$report->status] ?? 'bg-mist text-stone' }}">
                                                {{ __('admin.reports.statuses.'.$report->status) }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-stone">{{ $report->created_at?->translatedFormat('M j, Y') }}</td>
                                        <td class="px-4 py-3 text-right">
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
    </div>
</x-app-layout>
