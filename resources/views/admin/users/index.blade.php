@php
    $statusStyles = [
        \App\Models\User::STATUS_ACTIVE => 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/10',
        \App\Models\User::STATUS_SUSPENDED => 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/10',
        \App\Models\User::STATUS_BANNED => 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/10',
    ];
@endphp

<x-admin-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="eyebrow">{{ __('admin.eyebrow') }}</p>
                <h2 class="mt-1.5 display-title text-2xl sm:text-[1.75rem]">{{ __('admin.users.heading') }}</h2>
                <p class="mt-1 text-sm text-stone">{{ __('admin.users.subheading') }}</p>
            </div>
        </div>
    </x-slot>

    <div class="animate-fade-up space-y-6">

        <x-auth-session-status :status="session('status')" />

        <form method="GET" action="{{ route('admin.users.index') }}" class="card card-pad">
            <div class="flex items-center gap-2">
                <span class="rounded-lg bg-slate-100 p-1.5 text-stone">
                    <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 1 1-3 0m3 0a1.5 1.5 0 1 0-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-9.75 0h9.75" />
                    </svg>
                </span>
                <h3 class="font-display text-base font-semibold text-ink">{{ __('admin.common.filter') }}</h3>
            </div>

            <div class="mt-4 grid gap-4 lg:grid-cols-12">
                <div class="lg:col-span-6">
                    <label for="user-search" class="field-label">{{ __('admin.common.search') }}</label>
                    <input
                        id="user-search"
                        type="search"
                        name="q"
                        value="{{ $filters['q'] }}"
                        maxlength="100"
                        placeholder="{{ __('admin.users.search_placeholder') }}"
                        class="input mt-1.5"
                    >
                </div>

                <div class="lg:col-span-3">
                    <label for="user-role" class="field-label">{{ __('admin.users.filter_role') }}</label>
                    <select id="user-role" name="role" class="input mt-1.5">
                        <option value="">{{ __('admin.common.all_roles') }}</option>
                        @foreach ([
                            \App\Models\User::ROLE_USER => __('admin.users.roles.user'),
                            \App\Models\User::ROLE_ADMIN => __('admin.users.roles.admin'),
                            \App\Models\User::ROLE_SUPERADMIN => __('admin.users.roles.superadmin'),
                        ] as $value => $label)
                            <option value="{{ $value }}" @selected($filters['role'] === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-3">
                    <label for="user-status" class="field-label">{{ __('admin.users.filter_status') }}</label>
                    <select id="user-status" name="status" class="input mt-1.5">
                        <option value="">{{ __('admin.common.all_statuses') }}</option>
                        @foreach (\App\Models\User::STATUSES as $status)
                            <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ __('admin.users.statuses.'.$status) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="mt-4 flex flex-wrap gap-2">
                <x-primary-button>{{ __('admin.common.apply') }}</x-primary-button>
                <a href="{{ route('admin.users.index') }}" class="btn-secondary">{{ __('admin.common.reset') }}</a>
            </div>
        </form>

        <div class="card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                <h3 class="font-display text-base font-semibold text-ink">{{ __('admin.nav.users') }}</h3>
                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-stone">{{ number_format($users->total()) }}</span>
            </div>

            @if ($users->isEmpty())
                <div class="px-6 py-14 text-center">
                    <p class="text-sm text-stone">{{ __('admin.users.empty') }}</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>{{ __('admin.users.roles.user') }}</th>
                                <th>{{ __('admin.common.status') }}</th>
                                <th>{{ __('admin.users.filter_role') }}</th>
                                <th>{{ __('admin.users.joined') }}</th>
                                <th class="text-right">{{ __('admin.common.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($users as $user)
                                <tr>
                                    <td>
                                        <div class="flex items-center gap-3">
                                            <x-user-avatar :user="$user" size="md" tone="ink" />
                                            <div class="min-w-0">
                                                <a href="{{ route('admin.users.show', $user) }}" class="block truncate font-semibold text-ink hover:text-forest">{{ $user->name }}</a>
                                                <p class="mt-0.5 text-xs text-stone">{{ $user->phone }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge {{ $statusStyles[$user->status] ?? 'bg-slate-100 text-slate-600' }}">
                                            {{ __('admin.users.statuses.'.$user->status) }}
                                        </span>
                                    </td>
                                    <td class="text-stone">{{ __('admin.users.roles.'.$user->role) }}</td>
                                    <td class="whitespace-nowrap text-stone">{{ $user->created_at?->translatedFormat('M j, Y') }}</td>
                                    <td>
                                        <div class="flex flex-col items-end gap-2">
                                            <a href="{{ route('admin.users.show', $user) }}" class="text-xs font-semibold text-forest hover:text-forest-deep">{{ __('admin.common.view') }}</a>
                                            @include('admin.partials.user-status-actions', ['user' => $user])
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        @if ($users->isNotEmpty())
            <div>{{ $users->links() }}</div>
        @endif
    </div>
</x-admin-layout>
