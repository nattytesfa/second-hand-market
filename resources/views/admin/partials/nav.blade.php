@php
    $links = [
        ['route' => 'admin.dashboard', 'label' => __('admin.nav.dashboard'), 'icon' => 'dashboard', 'active' => request()->routeIs('admin.dashboard')],
        ['route' => 'admin.users.index', 'label' => __('admin.nav.users'), 'icon' => 'users', 'active' => request()->routeIs('admin.users.*')],
        ['route' => 'admin.listings.index', 'label' => __('admin.nav.listings'), 'icon' => 'listings', 'active' => request()->routeIs('admin.listings.index') || request()->routeIs('admin.listings.show')],
        ['route' => 'admin.listings.pending', 'label' => __('admin.nav.pending'), 'icon' => 'pending', 'active' => request()->routeIs('admin.listings.pending')],
        ['route' => 'admin.reports.index', 'label' => __('admin.nav.reports'), 'icon' => 'reports', 'active' => request()->routeIs('admin.reports.*')],
        ['route' => 'admin.exchanges.index', 'label' => __('admin.nav.exchanges'), 'icon' => 'exchanges', 'active' => request()->routeIs('admin.exchanges.*')],
        ['route' => 'admin.orders.index', 'label' => __('admin.nav.orders'), 'icon' => 'orders', 'active' => request()->routeIs('admin.orders.*')],
        ['route' => 'admin.settings.edit', 'label' => __('admin.nav.settings'), 'icon' => 'settings', 'active' => request()->routeIs('admin.settings.*')],
    ];

    $icons = [
        'dashboard' => 'M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z',
        'users' => 'M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z',
        'listings' => 'M8.25 6.75h12M8.25 12h12m-12 5.25h12M3.75 6.75h.007v.008H3.75V6.75Zm0 5.25h.007v.008H3.75V12Zm0 5.25h.007v.008H3.75v-.008Z',
        'pending' => 'M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
        'reports' => 'M3 3v1.5M3 21v-6m0 0 2.77-.693a9 9 0 0 1 6.208.682l.108.054a9 9 0 0 0 6.086.71l3.114-.732a48.524 48.524 0 0 1-.005-10.499l-3.11.732a9 9 0 0 1-6.085-.711l-.108-.054a9 9 0 0 0-6.208-.682L3 4.5M3 15V4.5',
        'orders' => 'M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z',
        'exchanges' => 'M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5',
        'settings' => 'M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 0 1 0 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 0 1 0-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.28Z',
    ];
@endphp

@php
    $unreadExchangeNotices = auth()->user()->notifications()
        ->where('type', \App\Notifications\AdminExchangeNotice::class)
        ->whereNull('read_at')
        ->count();
@endphp

<nav class="space-y-1" aria-label="{{ __('admin.title') }}">
    @foreach ($links as $link)
        <a
            href="{{ route($link['route']) }}"
            @class([
                'group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition',
                'bg-white/10 text-white shadow-sm ring-1 ring-inset ring-white/10' => $link['active'],
                'text-slate-400 hover:bg-white/5 hover:text-white' => ! $link['active'],
            ])
            @if ($link['active']) aria-current="page" @endif
        >
            <span @class([
                'inline-flex h-7 w-7 items-center justify-center rounded-lg transition',
                'bg-blue-500/20 text-blue-300' => $link['active'],
                'text-slate-500 group-hover:text-slate-300' => ! $link['active'],
            ])>
                <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons[$link['icon']] }}" />
                </svg>
            </span>
            <span class="flex-1">{{ $link['label'] }}</span>
            @if ($link['route'] === 'admin.exchanges.index' && $unreadExchangeNotices > 0)
                <span class="rounded-full bg-amber-400 px-1.5 py-0.5 text-[10px] font-bold text-ink">{{ number_format($unreadExchangeNotices) }}</span>
            @endif
            @if ($link['active'])
                <span class="h-1.5 w-1.5 rounded-full bg-blue-400" aria-hidden="true"></span>
            @endif
        </a>
    @endforeach
</nav>
