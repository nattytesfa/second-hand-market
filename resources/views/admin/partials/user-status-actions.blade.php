@can('manageStatus', $user)
    <div class="flex flex-wrap gap-2">
        @if ($user->status === \App\Models\User::STATUS_ACTIVE)
            <form method="POST" action="{{ route('admin.users.status', $user) }}" onsubmit="return confirm(@js(__('admin.users.confirm_suspend')))">
                @csrf
                @method('PATCH')
                <input type="hidden" name="status" value="{{ \App\Models\User::STATUS_SUSPENDED }}">
                <button type="submit" class="inline-flex items-center justify-center rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1.5 text-xs font-semibold text-amber-700 transition hover:bg-amber-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400/40">
                    {{ __('admin.users.suspend') }}
                </button>
            </form>
        @endif

        @if ($user->status !== \App\Models\User::STATUS_ACTIVE)
            <form method="POST" action="{{ route('admin.users.status', $user) }}" onsubmit="return confirm(@js(__('admin.users.confirm_reactivate')))">
                @csrf
                @method('PATCH')
                <input type="hidden" name="status" value="{{ \App\Models\User::STATUS_ACTIVE }}">
                <button type="submit" class="inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-ink transition hover:border-slate-300 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-300">
                    {{ __('admin.users.reactivate') }}
                </button>
            </form>
        @endif

        @if ($user->status !== \App\Models\User::STATUS_BANNED)
            <form method="POST" action="{{ route('admin.users.status', $user) }}" onsubmit="return confirm(@js(__('admin.users.confirm_ban')))">
                @csrf
                @method('PATCH')
                <input type="hidden" name="status" value="{{ \App\Models\User::STATUS_BANNED }}">
                <button type="submit" class="inline-flex items-center justify-center rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-rose-700 transition hover:bg-rose-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-400/40">
                    {{ __('admin.users.ban') }}
                </button>
            </form>
        @endif
    </div>
@endcan
