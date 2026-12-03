@php
    $links = [
        ['route' => 'admin.dashboard', 'label' => __('admin.nav.dashboard'), 'active' => request()->routeIs('admin.dashboard')],
        ['route' => 'admin.users.index', 'label' => __('admin.nav.users'), 'active' => request()->routeIs('admin.users.*')],
        ['route' => 'admin.listings.index', 'label' => __('admin.nav.listings'), 'active' => request()->routeIs('admin.listings.index') || request()->routeIs('admin.listings.show')],
        ['route' => 'admin.listings.pending', 'label' => __('admin.nav.pending'), 'active' => request()->routeIs('admin.listings.pending')],
        ['route' => 'admin.reports.index', 'label' => __('admin.nav.reports'), 'active' => request()->routeIs('admin.reports.*')],
        ['route' => 'admin.settings.edit', 'label' => __('admin.nav.settings'), 'active' => request()->routeIs('admin.settings.*')],
    ];
@endphp

<nav class="rounded-panel border border-forest/10 bg-white/90 p-2 shadow-soft" aria-label="{{ __('admin.title') }}">
    <div class="flex gap-1 overflow-x-auto">
        @foreach ($links as $link)
            <a
                href="{{ route($link['route']) }}"
                @class([
                    'shrink-0 rounded-xl px-3.5 py-2 text-sm font-semibold transition',
                    'bg-forest text-white shadow-soft' => $link['active'],
                    'text-stone hover:bg-mist hover:text-ink' => ! $link['active'],
                ])
            >
                {{ $link['label'] }}
            </a>
        @endforeach

        <a href="{{ route('marketplace.index') }}" class="ms-auto shrink-0 rounded-xl px-3.5 py-2 text-sm font-semibold text-stone transition hover:bg-mist hover:text-ink">
            {{ __('admin.nav.marketplace') }}
        </a>
    </div>
</nav>
