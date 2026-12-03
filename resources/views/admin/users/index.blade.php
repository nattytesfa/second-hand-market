@php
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
                <p class="text-sm font-medium uppercase tracking-wider text-forest-soft">{{ __('admin.eyebrow') }}</p>
                <h2 class="mt-1 font-display text-2xl font-bold leading-tight text-ink">{{ __('admin.users.heading') }}</h2>
                <p class="mt-1 text-sm text-stone">{{ __('admin.users.subheading') }}</p>
            </div>
        </div>
    </x-slot>

    <div class="py-10 sm:py-12">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @include('admin.partials.nav')

            <x-auth-session-status :status="session('status')" />

            <form method="GET" action="{{ route('admin.users.index') }}" class="rounded-panel border border-forest/10 bg-white/90 p-4 shadow-soft sm:p-5">
                <div class="grid gap-4 lg:grid-cols-12">
                    <div class="lg:col-span-6">
                        <label for="user-search" class="block text-xs font-semibold uppercase tracking-wider text-stone">{{ __('admin.common.search') }}</label>
                        <input
                            id="user-search"
                            type="search"
                            name="q"
                            value="{{ $filters['q'] }}"
                            maxlength="100"
                            placeholder="{{ __('admin.users.search_placeholder') }}"
                            class="mt-1.5 w-full rounded-xl border-forest/15 bg-white py-2.5 text-sm text-ink focus:border-forest focus:ring-forest"
                        >
                    </div>

                    <div class="lg:col-span-3">
                        <label for="user-role" class="block text-xs font-semibold uppercase tracking-wider text-stone">{{ __('admin.users.filter_role') }}</label>
                        <select id="user-role" name="role" class="mt-1.5 w-full rounded-xl border-forest/15 bg-white py-2.5 text-sm text-ink focus:border-forest focus:ring-forest">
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
                        <label for="user-status" class="block text-xs font-semibold uppercase tracking-wider text-stone">{{ __('admin.users.filter_status') }}</label>
                        <select id="user-status" name="status" class="mt-1.5 w-full rounded-xl border-forest/15 bg-white py-2.5 text-sm text-ink focus:border-forest focus:ring-forest">
                            <option value="">{{ __('admin.common.all_statuses') }}</option>
                            @foreach (\App\Models\User::STATUSES as $status)
                                <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ __('admin.users.statuses.'.$status) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="mt-4 flex flex-wrap gap-2">
                    <x-primary-button>{{ __('admin.common.apply') }}</x-primary-button>
                    <a href="{{ route('admin.users.index') }}" class="inline-flex items-center justify-center rounded-xl border border-forest/15 bg-white px-5 py-2.5 text-sm font-semibold text-stone transition hover:border-forest/30 hover:text-ink">
                        {{ __('admin.common.reset') }}
                    </a>
                </div>
            </form>

            <div class="overflow-hidden rounded-panel border border-forest/10 bg-white/90 shadow-soft">
                @if ($users->isEmpty())
                    <p class="p-8 text-center text-sm text-stone">{{ __('admin.users.empty') }}</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-forest/10 text-sm">
                            <thead class="bg-fog/70 text-left text-xs font-semibold uppercase tracking-wider text-stone">
                                <tr>
                                    <th class="px-4 py-3">{{ __('admin.users.roles.user') }}</th>
                                    <th class="px-4 py-3">{{ __('admin.common.status') }}</th>
                                    <th class="px-4 py-3">{{ __('admin.users.filter_role') }}</th>
                                    <th class="px-4 py-3">{{ __('admin.users.joined') }}</th>
                                    <th class="px-4 py-3 text-right">{{ __('admin.common.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-forest/10">
                                @foreach ($users as $user)
                                    <tr class="align-middle transition hover:bg-fog/40">
                                        <td class="px-4 py-3">
                                            <div class="flex items-center gap-3">
                                                @if ($user->avatar_url)
                                                    <img src="{{ $user->avatar_url }}" alt="" class="h-9 w-9 rounded-full object-cover ring-2 ring-forest/10">
                                                @else
                                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-forest text-xs font-bold text-white">
                                                        {{ strtoupper(substr($user->name, 0, 1)) }}
                                                    </span>
                                                @endif
                                                <div class="min-w-0">
                                                    <a href="{{ route('admin.users.show', $user) }}" class="block truncate font-semibold text-ink hover:text-forest">{{ $user->name }}</a>
                                                    <p class="mt-0.5 text-xs text-stone">{{ $user->phone }}</p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3">
                                            <span class="rounded-lg px-2.5 py-1 text-xs font-semibold {{ $statusStyles[$user->status] ?? 'bg-mist text-stone' }}">
                                                {{ __('admin.users.statuses.'.$user->status) }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-stone">{{ __('admin.users.roles.'.$user->role) }}</td>
                                        <td class="px-4 py-3 text-stone">{{ $user->created_at?->translatedFormat('M j, Y') }}</td>
                                        <td class="px-4 py-3">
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
    </div>
</x-app-layout>
