@php
    $isSelf = auth()->id() === $user->id;
    $canManage = auth()->user()->can('manageStatus', $user);
    $statusStyles = [
        \App\Models\User::STATUS_ACTIVE => 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/10',
        \App\Models\User::STATUS_SUSPENDED => 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/10',
        \App\Models\User::STATUS_BANNED => 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/10',
    ];
    $reportStatusStyles = [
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
                <p class="eyebrow">{{ __('admin.users.heading') }}</p>
                <h2 class="mt-1.5 display-title text-2xl sm:text-[1.75rem]">{{ $user->name }}</h2>
                <p class="mt-1 text-sm text-stone">{{ $user->phone }}</p>
            </div>
            <a href="{{ route('admin.users.index') }}" class="btn-secondary">{{ __('admin.users.back_to_users') }}</a>
        </div>
    </x-slot>

    <div class="animate-fade-up space-y-6">

        <x-auth-session-status :status="session('status')" />

        <div class="grid gap-6 lg:grid-cols-3">
            <section class="space-y-6 lg:col-span-2">
                <div class="card overflow-hidden">
                    <div class="flex flex-wrap items-center gap-4 border-b border-slate-100 bg-slate-50/60 px-6 py-5 sm:px-8">
                        <x-user-avatar :user="$user" size="2xl" tone="ink" ring="ring-2 ring-white" />

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="badge {{ $statusStyles[$user->status] ?? 'bg-slate-100 text-slate-600' }}">
                                    {{ __('admin.users.statuses.'.$user->status) }}
                                </span>
                                <span class="rounded-full bg-white px-2.5 py-1 text-xs font-semibold text-slate-600 ring-1 ring-inset ring-slate-200">{{ __('admin.users.roles.'.$user->role) }}</span>
                            </div>
                            <p class="mt-2 text-xs text-stone">{{ __('admin.users.joined') }}: {{ $user->created_at?->translatedFormat('M j, Y') }}</p>
                        </div>
                    </div>

                    <div class="card-pad">
                        <dl class="grid gap-3 text-sm sm:grid-cols-2">
                            <div class="rounded-xl bg-slate-50/80 px-4 py-3">
                                <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone">{{ __('admin.users.phone_verified') }}</dt>
                                <dd class="mt-1 font-semibold text-ink">{{ $user->isPhoneVerified() ? __('admin.users.phone_verified') : __('admin.users.phone_unverified') }}</dd>
                            </div>
                            <div class="rounded-xl bg-slate-50/80 px-4 py-3">
                                <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone">{{ __('admin.users.items_count') }}</dt>
                                <dd class="mt-1 font-semibold text-ink">{{ number_format($user->items_count) }}</dd>
                            </div>
                            <div class="rounded-xl bg-slate-50/80 px-4 py-3">
                                <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone">{{ __('admin.users.favorites_count') }}</dt>
                                <dd class="mt-1 font-semibold text-ink">{{ number_format($user->favorites_count) }}</dd>
                            </div>
                            <div class="rounded-xl bg-slate-50/80 px-4 py-3">
                                <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone">{{ __('admin.users.conversations_count') }}</dt>
                                <dd class="mt-1 font-semibold text-ink">{{ number_format($user->buyer_conversations_count + $user->seller_conversations_count) }}</dd>
                            </div>
                            <div class="rounded-xl bg-slate-50/80 px-4 py-3">
                                <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone">{{ __('admin.users.reports_submitted') }}</dt>
                                <dd class="mt-1 font-semibold text-ink">{{ number_format($user->reports_count) }}</dd>
                            </div>
                            <div class="rounded-xl bg-slate-50/80 px-4 py-3">
                                <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone">{{ __('admin.users.reports_against') }}</dt>
                                <dd class="mt-1 font-semibold text-ink">{{ number_format($reportsAgainst) }}</dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <div class="card card-pad">
                    <div class="flex items-center justify-between gap-3">
                        <h3 class="font-display text-lg font-bold text-ink">{{ __('admin.users.recent_listings') }}</h3>
                    </div>

                    @if ($recentListings->isEmpty())
                        <p class="mt-3 text-sm text-stone">{{ __('admin.users.no_listings') }}</p>
                    @else
                        <div class="mt-4 divide-y divide-slate-100">
                            @foreach ($recentListings as $item)
                                <div class="flex items-center justify-between gap-4 py-3">
                                    <div class="min-w-0">
                                        <a href="{{ route('admin.listings.show', $item) }}" class="block truncate text-sm font-semibold text-ink hover:text-forest">{{ $item->title }}</a>
                                        <p class="mt-0.5 text-xs text-stone">{{ __('listings.status.'.$item->status->value) }} · {{ $item->category?->translatedName() }}</p>
                                    </div>
                                    <span class="shrink-0 text-sm font-semibold text-forest">{{ number_format((float) $item->price, 2) }} ETB</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="card card-pad">
                    <h3 class="font-display text-lg font-bold text-ink">{{ __('admin.users.recent_reports') }}</h3>

                    @if ($recentReports->isEmpty())
                        <p class="mt-3 text-sm text-stone">{{ __('admin.users.no_reports') }}</p>
                    @else
                        <div class="mt-4 divide-y divide-slate-100">
                            @foreach ($recentReports as $report)
                                <a href="{{ route('admin.reports.show', $report) }}" class="flex items-center justify-between gap-4 py-3">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-ink">{{ __('reports.reasons.'.$report->reason) }}</p>
                                        <p class="mt-0.5 truncate text-xs text-stone">{{ $report->reporter?->name }} · {{ $report->created_at?->translatedFormat('M j, Y') }}</p>
                                    </div>
                                    <span class="badge shrink-0 {{ $reportStatusStyles[$report->status] ?? 'bg-slate-100 text-slate-600' }}">{{ __('admin.reports.statuses.'.$report->status) }}</span>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </section>

            <aside class="space-y-6">
                <div class="card card-pad">
                    <h3 class="font-display text-base font-semibold text-ink">{{ __('admin.common.actions') }}</h3>

                    @if ($canManage)
                        <div class="mt-4">
                            @include('admin.partials.user-status-actions', ['user' => $user])
                        </div>
                    @else
                        <p class="mt-3 text-sm text-stone">
                            {{ $isSelf ? __('admin.users.self_account') : __('admin.users.higher_level') }}
                        </p>
                    @endif
                </div>

                @can('updateRole', [$user, \App\Models\User::ROLE_ADMIN])
                    <div class="card card-pad">
                        <h3 class="font-display text-base font-semibold text-ink">{{ __('admin.users.role_actions') }}</h3>
                        <p class="mt-2 text-xs leading-relaxed text-stone">{{ __('admin.users.role_help') }}</p>

                        <form method="POST" action="{{ route('admin.users.role', $user) }}" class="mt-4 space-y-3" onsubmit="return confirm(@js(__('admin.users.confirm_role')))">
                            @csrf
                            @method('PATCH')

                            <label for="user-role" class="field-label">{{ __('admin.users.change_role') }}</label>
                            <select id="user-role" name="role" required class="input">
                                @foreach (\App\Models\User::MANAGEABLE_ROLES as $role)
                                    <option value="{{ $role }}" @selected(old('role', $user->role) === $role)>{{ __('admin.users.roles.'.$role) }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('role')" />
                            <x-primary-button class="w-full justify-center">{{ __('admin.users.update_role') }}</x-primary-button>
                        </form>
                    </div>
                @endcan
            </aside>
        </div>
    </div>
</x-admin-layout>
