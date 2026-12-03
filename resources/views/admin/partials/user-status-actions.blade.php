@can('manageStatus', $user)
    <div class="flex flex-wrap gap-2">
        @if ($user->status === \App\Models\User::STATUS_ACTIVE)
            <form method="POST" action="{{ route('admin.users.status', $user) }}" onsubmit="return confirm(@js(__('admin.users.confirm_suspend')))">
                @csrf
                @method('PATCH')
                <input type="hidden" name="status" value="{{ \App\Models\User::STATUS_SUSPENDED }}">
                <button type="submit" class="inline-flex items-center justify-center rounded-lg border border-saffron/40 bg-saffron/10 px-3 py-1.5 text-xs font-semibold text-forest-deep transition hover:bg-saffron/20">
                    {{ __('admin.users.suspend') }}
                </button>
            </form>
        @endif

        @if ($user->status !== \App\Models\User::STATUS_ACTIVE)
            <form method="POST" action="{{ route('admin.users.status', $user) }}" onsubmit="return confirm(@js(__('admin.users.confirm_reactivate')))">
                @csrf
                @method('PATCH')
                <input type="hidden" name="status" value="{{ \App\Models\User::STATUS_ACTIVE }}">
                <button type="submit" class="inline-flex items-center justify-center rounded-lg border border-forest/20 bg-white px-3 py-1.5 text-xs font-semibold text-forest transition hover:bg-fog">
                    {{ __('admin.users.reactivate') }}
                </button>
            </form>
        @endif

        @if ($user->status !== \App\Models\User::STATUS_BANNED)
            <form method="POST" action="{{ route('admin.users.status', $user) }}" onsubmit="return confirm(@js(__('admin.users.confirm_ban')))">
                @csrf
                @method('PATCH')
                <input type="hidden" name="status" value="{{ \App\Models\User::STATUS_BANNED }}">
                <button type="submit" class="inline-flex items-center justify-center rounded-lg border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700 transition hover:bg-red-100">
                    {{ __('admin.users.ban') }}
                </button>
            </form>
        @endif
    </div>
@endcan
