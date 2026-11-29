@php
    $residentNavigationItems = [
        ['label' => 'Beranda', 'icon' => 'home', 'section' => 'dashboard', 'route' => 'resident.account'],
        ['label' => 'Tagihan', 'icon' => 'request_quote', 'section' => 'tagihan', 'route' => 'resident.section'],
        ['label' => 'Bayar', 'icon' => 'payments', 'section' => 'pembayaran', 'route' => 'resident.section'],
        ['label' => 'Laporan', 'icon' => 'campaign', 'section' => 'laporan', 'route' => 'resident.section'],
        ['label' => 'Profil', 'icon' => 'account_circle', 'section' => 'profil', 'route' => 'resident.section'],
    ];
@endphp

<header class="app-mobile-header fixed inset-x-0 top-0 z-30 flex items-center justify-between border-b px-4 lg:hidden">
    <a href="{{ route('resident.account') }}" aria-label="KosKu, ke beranda penghuni">
        <x-brand-lockup />
    </a>
    <x-theme-toggle />
</header>

<aside data-desktop-navigation data-expanded="false" class="desktop-navigation fixed inset-y-0 left-0 z-40 hidden flex-col lg:flex">
    <div class="desktop-navigation__top">
        <a href="{{ route('resident.account') }}" aria-label="KosKu, ke beranda penghuni" class="desktop-navigation__brand-link">
            <x-brand-lockup :inverse="true" />
        </a>
        <button
            type="button"
            data-desktop-navigation-toggle
            aria-label="Perluas navigasi"
            aria-expanded="false"
            class="desktop-navigation__toggle"
        >
            <x-ui-icon name="menu" class="h-5 w-5" data-navigation-expand-icon />
            <x-ui-icon name="close" class="h-5 w-5" data-navigation-collapse-icon hidden />
        </button>
    </div>

    <nav aria-label="Navigasi dashboard penghuni" class="desktop-navigation__links">
        <section class="space-y-1">
            <h2 data-navigation-label class="px-3 pb-1 text-xs font-semibold uppercase tracking-[0.12em] text-white/65">Menu penghuni</h2>
            @foreach ($residentNavigationItems as $item)
                <a
                    href="{{ route($item['route'], $item['section'] === 'dashboard' ? [] : ['section' => $item['section']]) }}"
                    data-navigation-item
                    aria-label="{{ $item['label'] }}"
                    title="{{ $item['label'] }}"
                    @if ($activeSection === $item['section']) aria-current="page" @endif
                    class="flex min-h-11 items-center gap-3 rounded-xl px-3 text-sm font-semibold text-white/90 transition"
                >
                    <x-ui-icon :name="$item['icon']" class="h-5 w-5 shrink-0" />
                    <span data-navigation-link-label>{{ $item['label'] }}</span>
                </a>
            @endforeach
        </section>
    </nav>

    <div class="desktop-navigation__footer">
        <div class="desktop-navigation__user" data-navigation-profile-copy>
            <p class="truncate text-sm font-semibold">{{ auth()->user()->name }}</p>
            <p class="text-xs text-white/70">Penghuni</p>
        </div>
        <div class="desktop-navigation__actions">
            <x-theme-toggle />
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="desktop-navigation__logout" aria-label="Keluar">
                    <x-ui-icon name="logout" class="h-5 w-5 shrink-0" />
                    <span data-navigation-link-label>Keluar</span>
                </button>
            </form>
        </div>
    </div>
</aside>

<nav
    class="mobile-tab-bar lg:hidden"
    aria-label="Navigasi penghuni"
    style="--mobile-nav-count: {{ count($residentNavigationItems) }}"
>
    @foreach ($residentNavigationItems as $item)
        <a
            href="{{ route($item['route'], $item['section'] === 'dashboard' ? [] : ['section' => $item['section']]) }}"
            @if ($activeSection === $item['section']) aria-current="page" @endif
            class="mobile-tab-bar__item"
        >
            <span class="mobile-tab-bar__icon"><x-ui-icon :name="$item['icon']" class="h-5 w-5" /></span>
            <span class="mobile-tab-bar__label">{{ $item['label'] }}</span>
        </a>
    @endforeach
</nav>
