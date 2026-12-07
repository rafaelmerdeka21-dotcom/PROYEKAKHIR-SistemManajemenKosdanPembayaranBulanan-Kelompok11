@php
    $user = Auth::user();
    $isOwner = $user->isOwner();
    $isResident = $user->isResident();

    $ownerPaymentBadge = 0;
    $ownerResidentReportBadge = 0;
    $ownerCleaningBadge = 0;
    $ownerStaffReportBadge = 0;

    if ($isOwner) {
        $ownerPaymentBadge = $unhandledRemindersCount
            ?? \App\Models\Invoice::whereIn('status', ['unpaid', 'partial', 'overdue'])
                ->where('is_handled', false)
                ->whereHas('tenancy.room.property', fn ($q) => $q->where('user_id', $user->id))
                ->count();

        $ownerResidentReportBadge = \App\Models\ResidentReport::whereNull('owner_reply')
            ->whereHas('tenancy.room.property', fn ($q) => $q->where('user_id', $user->id))
            ->count();

        $ownerCleaningBadge = \App\Models\CleaningReport::where('cleaned_at', '>=', now()->startOfWeek()->toDateString())
            ->whereHas('property', fn ($q) => $q->where('user_id', $user->id))
            ->count();

        $ownerStaffReportBadge = \App\Models\StaffReport::whereNull('owner_reply')
            ->whereHas('property', fn ($q) => $q->where('user_id', $user->id))
            ->count();
    }

    $navigationGroups = $isOwner
        ? [
            'Utama' => [
                ['label' => 'Dashboard', 'icon' => 'dashboard', 'route' => 'dashboard', 'active' => ['dashboard']],
            ],
            'Penghuni' => [
                ['label' => 'Kamar & penyewa', 'icon' => 'meeting_room', 'route' => 'rooms.index', 'active' => ['rooms.*', 'tenancies.*']],
                ['label' => 'Penghuni terdaftar', 'icon' => 'group', 'route' => 'owner.residents.index', 'active' => ['owner.residents.*']],
            ],
            'Keuangan' => [
                ['label' => 'Pembayaran', 'icon' => 'notifications_active', 'route' => 'perlu_ditagih.index', 'active' => ['perlu_ditagih.*'], 'badge' => $ownerPaymentBadge],
                ['label' => 'Laporan keuangan', 'icon' => 'bar_chart', 'route' => 'reports.index', 'active' => ['reports.*']],
            ],
            'Lainnya' => [
                ['label' => 'Laporan penghuni', 'icon' => 'campaign', 'route' => 'resident-reports.index', 'active' => ['resident-reports.*'], 'badge' => $ownerResidentReportBadge],
                ['label' => 'Laporan kebersihan', 'icon' => 'cleaning_services', 'route' => 'owner.cleaning.index', 'active' => ['owner.cleaning.*'], 'badge' => $ownerCleaningBadge],
                ['label' => 'Laporan petugas', 'icon' => 'assignment_late', 'route' => 'owner.staff-reports.index', 'active' => ['owner.staff-reports.*'], 'badge' => $ownerStaffReportBadge],
            ],
            'Pengaturan' => [
                ['label' => 'Pengaturan kos', 'icon' => 'tune', 'route' => 'settings.index', 'active' => ['settings.*']],
                ['label' => 'Kelola petugas', 'icon' => 'group', 'route' => 'staff.index', 'active' => ['staff.*']],
                ['label' => 'Profil pemilik', 'icon' => 'manage_accounts', 'route' => 'profile.edit', 'active' => ['profile.*']],
            ],
        ]
        : ($isResident
            ? [
                'Utama' => [
                    ['label' => 'Dashboard penghuni', 'icon' => 'home', 'route' => 'resident.account', 'active' => ['resident.account']],
                ],
            ]
            : [
                'Utama' => [
                    ['label' => 'Dashboard', 'icon' => 'dashboard', 'route' => 'dashboard', 'active' => ['dashboard']],
                ],
                'Tugas Petugas' => [
                    ['label' => 'Kebersihan', 'icon' => 'cleaning_services', 'route' => 'staff.cleaning.index', 'active' => ['staff.cleaning.*']],
                    ['label' => 'Lapor petugas', 'icon' => 'campaign', 'route' => 'staff.reports.index', 'active' => ['staff.reports.*']],
                ],
                'Akun' => [
                    ['label' => 'Profil petugas', 'icon' => 'account_circle', 'route' => 'account', 'active' => ['account']],
                ],
            ]);

    $dashboardRoute = $isResident ? 'resident.account' : 'dashboard';
    $roleLabel = $isOwner ? 'Pemilik' : ($isResident ? 'Penghuni' : 'Petugas');
    $mobileNavigationItems = $isOwner
        ? [
            ['label' => 'Beranda', 'icon' => 'dashboard', 'route' => 'dashboard', 'active' => ['dashboard']],
            ['label' => 'Kamar', 'icon' => 'meeting_room', 'route' => 'rooms.index', 'active' => ['rooms.*', 'tenancies.*']],
            ['label' => 'Tagihan', 'icon' => 'notifications_active', 'route' => 'perlu_ditagih.index', 'active' => ['perlu_ditagih.*']],
            ['label' => 'Laporan', 'icon' => 'campaign', 'route' => 'resident-reports.index', 'active' => ['resident-reports.*']],
            ['label' => 'Lainnya', 'icon' => 'more_horiz', 'more' => true],
        ]
        : [
            ['label' => 'Beranda', 'icon' => 'dashboard', 'route' => 'dashboard', 'active' => ['dashboard']],
            ['label' => 'Kebersihan', 'icon' => 'cleaning_services', 'route' => 'staff.cleaning.index', 'active' => ['staff.cleaning.*']],
            ['label' => 'Lapor', 'icon' => 'campaign', 'route' => 'staff.reports.index', 'active' => ['staff.reports.*']],
            ['label' => 'Profil', 'icon' => 'account_circle', 'route' => 'account', 'active' => ['account']],
            ['label' => 'Lainnya', 'icon' => 'more_horiz', 'more' => true],
        ];
@endphp

<header class="app-mobile-header fixed inset-x-0 top-0 z-30 flex items-center justify-between border-b px-4 lg:hidden">
    <a href="{{ route($dashboardRoute) }}" aria-label="KosKu, buka dashboard">
        <x-brand-lockup />
    </a>
    <x-theme-toggle />
</header>

<aside data-desktop-navigation data-expanded="false" class="desktop-navigation fixed inset-y-0 left-0 z-40 hidden flex-col lg:flex">
    <div class="desktop-navigation__top">
        <a href="{{ route($dashboardRoute) }}" aria-label="KosKu, buka dashboard" class="desktop-navigation__brand-link">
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

    <nav aria-label="Navigasi utama" data-lenis-prevent class="desktop-navigation__links">
        @include('layouts.navigation-links', ['closeOnClick' => false])
    </nav>

    <div class="desktop-navigation__footer">
        <div class="desktop-navigation__user" data-navigation-profile-copy>
            <p class="truncate text-sm font-semibold">{{ $user->name }}</p>
            <p class="text-xs text-white/70">{{ $roleLabel }}</p>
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

<dialog id="mobile-navigation" data-lenis-prevent class="mobile-navigation fixed inset-y-0 left-0 m-0 h-dvh max-h-dvh w-[min(21rem,calc(100%-1rem))] max-w-none border-0 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-950/60 lg:hidden">
    <div class="flex h-full flex-col px-4 py-5">
        <div class="mb-7 flex items-center justify-between gap-3">
            <a href="{{ route($dashboardRoute) }}" aria-label="KosKu, buka dashboard">
                <x-brand-lockup />
            </a>
            <button type="button" data-close-mobile-navigation aria-label="Tutup navigasi" class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-xl text-slate-600 hover:bg-slate-100">
                <x-ui-icon name="close" class="h-5 w-5" />
            </button>
        </div>

        <nav aria-label="Menu lengkap" class="min-h-0 flex-1 space-y-6 overflow-y-auto">
            @include('layouts.navigation-links', ['closeOnClick' => true])
        </nav>

        <div class="mt-5 border-t border-slate-200 pt-4">
            <div class="mb-3 flex items-center justify-between gap-3 px-2">
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold text-slate-900">{{ $user->name }}</p>
                    <p class="text-xs text-slate-500">{{ $roleLabel }}</p>
                </div>
                <x-theme-toggle />
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="flex min-h-11 w-full items-center gap-3 rounded-xl px-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                    <x-ui-icon name="logout" class="h-5 w-5" />
                    Keluar
                </button>
            </form>
        </div>
    </div>
</dialog>

<nav
    class="mobile-tab-bar lg:hidden"
    aria-label="Navigasi dashboard"
    style="--mobile-nav-count: {{ count($mobileNavigationItems) }}"
>
    @foreach ($mobileNavigationItems as $item)
        @if (!empty($item['more']))
            <button
                type="button"
                data-open-mobile-navigation
                aria-controls="mobile-navigation"
                aria-haspopup="dialog"
                aria-expanded="false"
                class="mobile-tab-bar__item"
            >
                <span class="mobile-tab-bar__icon"><x-ui-icon :name="$item['icon']" class="h-5 w-5" /></span>
                <span class="mobile-tab-bar__label">{{ $item['label'] }}</span>
            </button>
        @else
            @php($isMobileItemActive = request()->routeIs(...$item['active']))
            <a
                href="{{ route($item['route']) }}"
                @if ($isMobileItemActive) aria-current="page" @endif
                class="mobile-tab-bar__item"
            >
                <span class="mobile-tab-bar__icon"><x-ui-icon :name="$item['icon']" class="h-5 w-5" /></span>
                <span class="mobile-tab-bar__label">{{ $item['label'] }}</span>
            </a>
        @endif
    @endforeach
</nav>
