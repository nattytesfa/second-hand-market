@php
    $isSelf = auth()->id() === $user->id;
    $canManage = auth()->user()->can('manageStatus', $user);
    $statusStyles = [
        \App\Models\User::STATUS_ACTIVE => 'bg-forest/10 text-forest',
        \App\Models\User::STATUS_SUSPENDED => 'bg-saffron/15 text-forest-deep',
        \App\Models\User::STATUS_BANNED => 'bg-red-100 text-red-700',
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-medium uppercase tracking-wider text-forest-soft">{{ __('admin.users.heading') }}</p>
                <h2 class="mt-1 font-display text-2xl font-bold leading-tight text-ink">{{ $user->name }}</h2>
                <p class="mt-1 text-sm text-stone">{{ $user->phone }}</p>
            </div>
            <a href="{{ route('admin.users.index') }}" class="text-sm font-semibold text-stone transition hover:text-ink">{{ __('admin.users.back_to_users') }}</a>
        </div>
    </x-slot>

    <div class="py-10 sm:py-12">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @include('admin.partials.nav')

            <x-auth-session-status :status="session('status')" />

            <div class="grid gap-6 lg:grid-cols-3">
                <section class="space-y-6 lg:col-span-2">
                    <div class="rounded-panel border border-forest/10 bg-white/90 p-6 shadow-soft sm:p-8">
                        <div class="flex flex-wrap items-center gap-3">
                            <span class="rounded-lg px-2.5 py-1 text-xs font-semibold {{ $statusStyles[$user->status] ?? 'bg-mist text-stone' }}">
                                {{ __('admin.users.statuses.'.$user->status) }}
                            </span>
                            <span class="rounded-lg bg-mist px-2.5 py-1 text-xs font-semibold text-stone">{{ __('admin.users.roles.'.$user->role) }}</span>
                            <span class="text-xs text-stone">{{ __('admin.users.joined') }}: {{ $user->created_at?->translatedFormat('M j, Y') }}</span>
                        </div>

                        <dl class="mt-6 grid gap-3 text-sm sm:grid-cols-2">
                            <div class="rounded-xl bg-fog/70 px-4 py-3">
                                <dt class="text-xs font-semibold uppercase tracking-wider text-stone">{{ __('admin.users.phone_verified') }}</dt>
                                <dd class="mt-1 font-semibold text-ink">{{ $user->isPhoneVerified() ? __('admin.users.phone_verified') : __('admin.users.phone_unverified') }}</dd>
                            </div>
                            <div class="rounded-xl bg-fog/70 px-4 py-3">
                                <dt class="text-xs font-semibold uppercase tracking-wider text-stone">{{ __('admin.users.items_count') }}</dt>
                                <dd class="mt-1 font-semibold text-ink">{{ number_format($user->items_count) }}</dd>
                            </div>
                            <div class="rounded-xl bg-fog/70 px-4 py-3">
                                <dt class="text-xs font-semibold uppercase tracking-wider text-stone">{{ __('admin.users.favorites_count') }}</dt>
                                <dd class="mt-1 font-semibold text-ink">{{ number_format($user->favorites_count) }}</dd>
                            </div>
                            <div class="rounded-xl bg-fog/70 px-4 py-3">
                                <dt class="text-xs font-semibold uppercase tracking-wider text-stone">{{ __('admin.users.conversations_count') }}</dt>
                                <dd class="mt-1 font-semibold text-ink">{{ number_format($user->buyer_conversations_count + $user->seller_conversations_count) }}</dd>
                            </div>
                            <div class="rounded-xl bg-fog/70 px-4 py-3">
                                <dt class="text-xs font-semibold uppercase tracking-wider text-stone">{{ __('admin.users.reports_submitted') }}</dt>
                                <dd class="mt-1 font-semibold text-ink">{{ number_format($user->reports_count) }}</dd>
                            </div>
                            <div class="rounded-xl bg-fog/70 px-4 py-3">
                                <dt class="text-xs font-semibold uppercase tracking-wider text-stone">{{ __('admin.users.reports_against') }}</dt>
                                <dd class="mt-1 font-semibold text-ink">{{ number_format($reportsAgainst) }}</dd>
                            </div>
                        </dl>
                    </div>

                    <div class="rounded-panel border border-forest/10 bg-white/90 p-6 shadow-soft sm:p-8">
                        <h3 class="font-display text-lg font-bold text-ink">{{ __('admin.users.recent_listings') }}</h3>

                        @if ($recentListings->isEmpty())
                            <p class="mt-3 text-sm text-stone">{{ __('admin.users.no_listings') }}</p>
                        @else
                            <div class="mt-4 divide-y divide-forest/10">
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

                    <div class="rounded-panel border border-forest/10 bg-white/90 p-6 shadow-soft sm:p-8">
                        <h3 class="font-display text-lg font-bold text-ink">{{ __('admin.users.recent_reports') }}</h3>

                        @if ($recentReports->isEmpty())
                            <p class="mt-3 text-sm text-stone">{{ __('admin.users.no_reports') }}</p>
                        @else
                            <div class="mt-4 divide-y divide-forest/10">
                                @foreach ($recentReports as $report)
                                    <a href="{{ route('admin.reports.show', $report) }}" class="flex items-center justify-between gap-4 py-3">
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-semibold text-ink">{{ __('reports.reasons.'.$report->reason) }}</p>
                                            <p class="mt-0.5 truncate text-xs text-stone">{{ $report->reporter?->name }} · {{ $report->created_at?->translatedFormat('M j, Y') }}</p>
                                        </div>
                                        <span class="shrink-0 rounded-lg bg-mist px-2 py-1 text-[11px] font-semibold text-stone">{{ __('admin.reports.statuses.'.$report->status) }}</span>
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </section>

                <aside class="space-y-6">
                    <div class="rounded-panel border border-forest/10 bg-white/90 p-6 shadow-soft">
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
                        <div class="rounded-panel border border-forest/10 bg-white/90 p-6 shadow-soft">
                            <h3 class="font-display text-base font-semibold text-ink">{{ __('admin.users.role_actions') }}</h3>
                            <p class="mt-2 text-xs leading-relaxed text-stone">{{ __('admin.users.role_help') }}</p>

                            <form method="POST" action="{{ route('admin.users.role', $user) }}" class="mt-4 space-y-3" onsubmit="return confirm(@js(__('admin.users.confirm_role')))">
                                @csrf
                                @method('PATCH')

                                <label for="user-role" class="block text-sm font-medium text-ink">{{ __('admin.users.change_role') }}</label>
                                <select id="user-role" name="role" required class="block w-full rounded-xl border-forest/20 bg-white text-sm text-ink shadow-sm focus:border-forest focus:ring-forest">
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
    </div>
</x-app-layout>
