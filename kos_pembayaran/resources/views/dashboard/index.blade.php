@extends('layouts.app', ['title' => 'Status Bayar - KosKu'])

@section('content')
<div class="space-y-5 max-w-5xl mx-auto">

    <!-- Top Section: Property Name & Month Selector (DESIGN.md 5.7 & 6.2) -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ auth()->user()->isOwner() ? 'Status Bayar Bulanan' : 'Properti yang ditugaskan' }}</span>
            <h1 data-scramble class="text-2xl font-bold text-navy-900 tracking-tight flex items-center gap-2">
                {{ $selectedProperty?->name ?? 'Semua Properti' }}
            </h1>
        </div>

        @if($properties->count() > 1)
            <form method="GET" action="{{ route('dashboard') }}" class="flex items-center gap-2">
                <input type="hidden" name="period" value="{{ $period }}">
                <label for="property_id" class="sr-only">Pilih properti</label>
                <select id="property_id" name="property_id" class="min-h-12 rounded-lg border border-slate-400 bg-white px-3 text-base text-slate-800">
                    @foreach($properties as $property)
                        <option value="{{ $property->id }}" @selected($property->id === $selectedProperty?->id)>{{ $property->name }}</option>
                    @endforeach
                </select>
                <button class="min-h-12 rounded-lg bg-navy-900 px-4 text-base font-semibold text-white hover:bg-navy-800" type="submit">Pilih</button>
            </form>
        @endif

        <!-- Month Navigation Bar -->
        <div class="flex items-center bg-white border border-slate-200 rounded-full p-1 shadow-sm self-start sm:self-auto">
            <a
                href="{{ route('dashboard', array_merge(request()->query(), ['period' => $prevPeriod])) }}"
                class="w-10 h-10 flex items-center justify-center rounded-full text-slate-700 hover:bg-slate-100 active:bg-slate-200 transition"
                aria-label="Bulan Sebelumnya"
            >
                <x-ui-icon name="chevron_left" class="h-5 w-5" />
            </a>

            <div class="px-3 py-1 flex items-center gap-1.5 select-none">
                <x-ui-icon name="calendar_month" class="h-5 w-5 text-blue-600" />
                <span class="text-sm font-bold text-slate-800 whitespace-nowrap">
                    {{ \App\Services\InvoiceService::formatIndonesianPeriod($period) }}
                </span>
            </div>

            @if($period < $currentPeriod)
                <a
                    href="{{ route('dashboard', array_merge(request()->query(), ['period' => $nextPeriod])) }}"
                    class="w-10 h-10 flex items-center justify-center rounded-full text-slate-700 hover:bg-slate-100 active:bg-slate-200 transition"
                    aria-label="Bulan Berikutnya"
                >
                    <x-ui-icon name="chevron_right" class="h-5 w-5" />
                </a>
            @else
                <span class="w-10 h-10 flex items-center justify-center rounded-full text-slate-300" aria-label="Tidak ada periode mendatang">
                    <x-ui-icon name="chevron_right" class="h-5 w-5" />
                </span>
            @endif
        </div>
    </div>

    <!-- Edge Case 1: Banner Peringatan jika ada hunian tanpa tagihan -->
    @if($tenanciesWithoutInvoiceCount > 0)
        <div class="p-4 rounded-xl bg-status-warning-bg border border-amber-200 text-status-warning-text flex items-center justify-between shadow-md shadow-amber-950/5">
            <div class="flex items-center gap-2.5">
                <x-ui-icon name="warning" class="h-5 w-5 shrink-0 text-status-warning-icon" />
                <span class="text-sm font-semibold">
                    {{ $tenanciesWithoutInvoiceCount }} penghuni aktif belum memiliki tagihan untuk periode ini
                </span>
            </div>
            @if(auth()->user()->isOwner())
                <span class="text-sm font-semibold text-slate-700">Tagihan akan tersedia setelah dibuat oleh sistem</span>
            @else
                <span class="text-sm font-semibold text-slate-700">Hubungi pemilik jika tagihan seharusnya sudah tersedia</span>
            @endif
        </div>
    @endif

    <!-- Bento Key Metrics Grid (DESIGN.md 5.5, 6.2) -->
    @if(auth()->user()->isOwner())
        <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2 lg:grid-cols-4">
            <div data-reveal-card class="relative overflow-hidden rounded-xl bg-navy-900 p-5 text-white shadow-lg shadow-blue-950/20 sm:col-span-2">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-1.5">
                        <x-ui-icon name="pending_actions" class="h-5 w-5 text-blue-200" />
                        <span class="text-xs font-semibold uppercase tracking-wider text-blue-200">Belum Tertagih</span>
                    </div>
                    <span class="rounded-full bg-white/15 px-2.5 py-0.5 text-sm font-medium text-blue-100">{{ \App\Services\InvoiceService::formatIndonesianPeriod($period) }}</span>
                </div>
                <div class="mt-3">
                    <div data-count-up="{{ $uncollectedTotal }}" data-count-prefix="Rp" class="text-3xl font-bold tracking-tight tabular-nums text-white sm:text-4xl">Rp{{ number_format($uncollectedTotal, 0, ',', '.') }}</div>
                    <p class="mt-1 flex items-center gap-1 text-xs text-blue-100">
                        <x-ui-icon name="info" class="h-4 w-4" />
                        Sisa piutang tagihan kamar periode ini
                    </p>
                </div>
            </div>
            <div data-reveal-card class="flex min-h-36 flex-col justify-between rounded-xl border border-slate-200 bg-white p-4 shadow-lg shadow-slate-900/5">
                <div class="mb-2 flex items-center gap-1.5 text-slate-500">
                    <x-ui-icon name="request_quote" class="h-5 w-5 text-blue-600" />
                    <span class="text-xs font-semibold text-slate-600">Total Ditagih</span>
                </div>
                <div>
                    <span data-count-up="{{ $billedTotal }}" data-count-prefix="Rp" class="block text-xl font-bold tabular-nums text-slate-900">Rp{{ number_format($billedTotal, 0, ',', '.') }}</span>
                    <span class="text-[11px] text-slate-500">Target bruto periode ini</span>
                </div>
            </div>
            <div data-reveal-card class="flex min-h-36 min-w-0 flex-col rounded-xl border border-slate-200 bg-white p-4 shadow-lg shadow-slate-900/5">
                <div class="flex items-center gap-1.5 text-slate-500">
                    <x-ui-icon name="check_circle" class="h-5 w-5 text-status-success-icon" />
                    <span class="text-xs font-semibold text-slate-600">Terkonfirmasi</span>
                </div>
                <div class="mt-3 min-w-0">
                    <span data-count-up="{{ $confirmedTotal }}" data-count-prefix="Rp" class="block text-xl font-bold tabular-nums text-status-success-icon">Rp{{ number_format($confirmedTotal, 0, ',', '.') }}</span>
                    <span class="mt-1 block text-xs text-slate-500">Pembayaran terverifikasi</span>
                </div>
                @if($overdueCount > 0)
                    <div class="mt-auto pt-3">
                        <span class="inline-flex max-w-full items-center gap-1.5 rounded-lg border border-red-200 bg-status-danger-bg px-2.5 py-1.5 text-xs font-semibold text-status-danger-text">
                            <x-ui-icon name="warning" class="h-4 w-4 shrink-0" />
                            <span class="min-w-0">{{ $overdueCount }} tagihan terlambat</span>
                        </span>
                    </div>
                @endif
            </div>
        </div>

        <!-- Grouped Bar/Column Chart: Perbandingan Pendapatan Sewa Bulanan -->
        @php
            $chartMax = collect($monthlyChartData)->flatMap(fn ($m) => [$m['uncollected'], $m['billed'], $m['confirmed']])->max() ?? 0;
            $chartStep = $chartMax > 0 ? (int) ceil($chartMax / 4 / 100000) * 100000 : 500000;
            if ($chartStep < 100000) {
                $chartStep = 100000;
            }
            $chartCeiling = $chartStep * 4;
            $formatCompactRp = function (int $value): string {
                if ($value >= 1000000) {
                    $jt = $value / 1000000;
                    return 'Rp' . (fmod($jt, 1) === 0.0 ? number_format($jt, 0, ',', '.') : number_format($jt, 1, ',', '.')) . 'jt';
                }
                if ($value >= 1000) {
                    return 'Rp' . number_format($value / 1000, 0, ',', '.') . 'rb';
                }
                return 'Rp' . $value;
            };
        @endphp
        <section data-reveal-card class="rounded-2xl border border-slate-200 bg-white p-5 shadow-lg shadow-slate-900/5 sm:p-6" aria-labelledby="monthly-chart-heading">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 id="monthly-chart-heading" class="text-base font-bold text-navy-900 sm:text-lg">
                            Perbandingan Pendapatan Sewa Bulanan
                        </h2>
                        @if($selectedProperty)
                            <span class="rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-semibold text-blue-700">
                                {{ $selectedProperty->name }}
                            </span>
                        @endif
                    </div>
                    <p class="mt-0.5 text-xs text-slate-500">
                        Perbandingan belum tertagih, total ditagih, dan terkonfirmasi selama 6 bulan terakhir.
                    </p>
                </div>

                <!-- Legend -->
                <div class="flex flex-wrap items-center gap-3 text-xs font-semibold text-slate-700">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-3 w-3 rounded-sm bg-gradient-to-b from-navy-900 to-blue-900"></span>
                        Belum Tertagih
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-3 w-3 rounded-sm bg-gradient-to-b from-blue-600 to-blue-400"></span>
                        Total Ditagih
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-3 w-3 rounded-sm bg-gradient-to-b from-emerald-600 to-emerald-400"></span>
                        Terkonfirmasi
                    </span>
                </div>
            </div>

            @if($chartMax === 0)
                <div class="mt-5 flex flex-col items-center justify-center rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-8 text-center">
                    <x-ui-icon name="bar_chart" class="h-8 w-8 text-slate-400" />
                    <p class="mt-2 text-sm font-semibold text-slate-700">Belum ada data tagihan untuk {{ $selectedProperty?->name ?? 'properti ini' }}</p>
                    <p class="mt-1 text-xs text-slate-500">Grafik batang akan muncul otomatis setelah kamar dan tagihan tersedia.</p>
                </div>
            @else
                <div class="mt-6 flex gap-3">
                    <!-- Y-Axis Scale -->
                    <div class="hidden h-56 flex-col justify-between pb-7 text-right text-[11px] font-medium tabular-nums text-slate-500 sm:flex">
                        <span>{{ $formatCompactRp($chartCeiling) }}</span>
                        <span>{{ $formatCompactRp($chartStep * 3) }}</span>
                        <span>{{ $formatCompactRp($chartStep * 2) }}</span>
                        <span>{{ $formatCompactRp($chartStep) }}</span>
                        <span>Rp0</span>
                    </div>

                    <!-- Chart Plot Area -->
                    <div class="relative flex-1 overflow-x-auto pb-1">
                        <div class="relative min-w-[440px]">
                            <!-- Horizontal Gridlines -->
                            <div class="pointer-events-none absolute inset-x-0 top-0 bottom-7 flex flex-col justify-between">
                                <div class="border-b border-dashed border-slate-200"></div>
                                <div class="border-b border-dashed border-slate-200"></div>
                                <div class="border-b border-dashed border-slate-200"></div>
                                <div class="border-b border-dashed border-slate-200"></div>
                                <div class="border-b border-slate-300"></div>
                            </div>

                            <!-- Bars Grid -->
                            <div class="relative z-10 grid h-56 grid-cols-6 gap-2 sm:gap-4">
                                @foreach($monthlyChartData as $month)
                                    @php
                                        $hUncollected = $chartCeiling > 0 ? max(($month['uncollected'] > 0 ? 4 : 0), round(($month['uncollected'] / $chartCeiling) * 100, 1)) : 0;
                                        $hBilled = $chartCeiling > 0 ? max(($month['billed'] > 0 ? 4 : 0), round(($month['billed'] / $chartCeiling) * 100, 1)) : 0;
                                        $hConfirmed = $chartCeiling > 0 ? max(($month['confirmed'] > 0 ? 4 : 0), round(($month['confirmed'] / $chartCeiling) * 100, 1)) : 0;
                                    @endphp
                                    <div
                                        x-data="{ hover: false }"
                                        @mouseenter="hover = true"
                                        @mouseleave="hover = false"
                                        class="group relative flex flex-col items-center justify-end"
                                    >
                                        <!-- Hover Tooltip -->
                                        <div
                                            x-show="hover"
                                            x-transition.opacity.duration.150ms
                                            x-cloak
                                            class="pointer-events-none absolute -top-2 z-20 w-44 -translate-y-full rounded-xl border border-slate-200 bg-slate-900 p-2.5 text-[11px] text-white shadow-xl"
                                        >
                                            <p class="font-bold text-blue-200">{{ $month['full_label'] }}</p>
                                            <div class="mt-1 space-y-0.5 tabular-nums">
                                                <div class="flex justify-between gap-2">
                                                    <span class="text-slate-300">Belum tertagih:</span>
                                                    <span class="font-semibold">Rp{{ number_format($month['uncollected'], 0, ',', '.') }}</span>
                                                </div>
                                                <div class="flex justify-between gap-2">
                                                    <span class="text-blue-300">Total ditagih:</span>
                                                    <span class="font-semibold">Rp{{ number_format($month['billed'], 0, ',', '.') }}</span>
                                                </div>
                                                <div class="flex justify-between gap-2">
                                                    <span class="text-emerald-300">Terkonfirmasi:</span>
                                                    <span class="font-semibold">Rp{{ number_format($month['confirmed'], 0, ',', '.') }}</span>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- 3 Grouped Bars -->
                                        <div class="flex h-48 w-full items-end justify-center gap-1 px-1 sm:gap-1.5">
                                            <!-- Belum Tertagih -->
                                            <div class="flex h-full w-3 flex-col items-center justify-end sm:w-4">
                                                @if($month['uncollected'] > 0)
                                                    <span class="mb-1 hidden text-[10px] font-semibold tabular-nums text-slate-600 lg:inline">{{ $formatCompactRp($month['uncollected']) }}</span>
                                                @endif
                                                <div
                                                    style="height: {{ $hUncollected }}%"
                                                    class="w-full rounded-t-md bg-gradient-to-b from-navy-900 to-blue-900 transition-all duration-300 group-hover:brightness-110"
                                                    title="Belum Tertagih: Rp{{ number_format($month['uncollected'], 0, ',', '.') }}"
                                                ></div>
                                            </div>

                                            <!-- Total Ditagih -->
                                            <div class="flex h-full w-3 flex-col items-center justify-end sm:w-4">
                                                @if($month['billed'] > 0)
                                                    <span class="mb-1 hidden text-[10px] font-semibold tabular-nums text-blue-700 lg:inline">{{ $formatCompactRp($month['billed']) }}</span>
                                                @endif
                                                <div
                                                    style="height: {{ $hBilled }}%"
                                                    class="w-full rounded-t-md bg-gradient-to-b from-blue-600 to-blue-400 transition-all duration-300 group-hover:brightness-110"
                                                    title="Total Ditagih: Rp{{ number_format($month['billed'], 0, ',', '.') }}"
                                                ></div>
                                            </div>

                                            <!-- Terkonfirmasi -->
                                            <div class="flex h-full w-3 flex-col items-center justify-end sm:w-4">
                                                @if($month['confirmed'] > 0)
                                                    <span class="mb-1 hidden text-[10px] font-semibold tabular-nums text-emerald-700 lg:inline">{{ $formatCompactRp($month['confirmed']) }}</span>
                                                @endif
                                                <div
                                                    style="height: {{ $hConfirmed }}%"
                                                    class="w-full rounded-t-md bg-gradient-to-b from-emerald-600 to-emerald-400 transition-all duration-300 group-hover:brightness-110"
                                                    title="Terkonfirmasi: Rp{{ number_format($month['confirmed'], 0, ',', '.') }}"
                                                ></div>
                                            </div>
                                        </div>

                                        <!-- X-Axis Label -->
                                        <span class="mt-2 h-5 text-xs font-semibold {{ $month['period'] === $period ? 'text-blue-700' : 'text-slate-600' }}">
                                            {{ $month['label'] }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </section>
    @else
        <div class="grid grid-cols-2 gap-3.5">
            <div data-reveal-card class="rounded-xl border border-slate-200 bg-white p-4 shadow-lg shadow-slate-900/5">
                <p class="text-sm font-semibold text-slate-600">Kamar terpantau</p>
                <p data-count-up="{{ $rooms->count() }}" class="mt-2 text-2xl font-bold tabular-nums text-navy-900">{{ $rooms->count() }}</p>
            </div>
            <div data-reveal-card class="rounded-xl border border-amber-200 bg-amber-50 p-4 shadow-lg shadow-amber-950/5">
                <p class="text-sm font-semibold text-amber-900">Terlambat</p>
                <p data-count-up="{{ $overdueCount }}" class="mt-2 text-2xl font-bold tabular-nums text-amber-900">{{ $overdueCount }}</p>
            </div>
        </div>
    @endif

    <!-- Search & Filter Controls (DESIGN.md 5.7) -->
    <div class="space-y-3 pt-2">
        <!-- Search bar -->
        <search>
        <form method="GET" action="{{ route('dashboard') }}" class="relative">
            <input type="hidden" name="period" value="{{ $period }}">
            @if(request('property_id'))
                <input type="hidden" name="property_id" value="{{ request('property_id') }}">
            @endif
            @if(request('status'))
                <input type="hidden" name="status" value="{{ request('status') }}">
            @endif

            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-500">
                <x-ui-icon name="search" class="h-5 w-5" />
            </span>
            <label for="dashboard-search" class="sr-only">Cari nama penghuni atau nomor kamar</label>
            <input
                id="dashboard-search"
                type="search"
                name="search"
                value="{{ $search }}"
                placeholder="Cari nama penghuni atau nomor kamar..."
                class="w-full h-12 pl-11 pr-10 bg-white border border-slate-500 rounded-lg text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 transition"
            >
            @if($search !== '')
                <a
                    href="{{ route('dashboard', array_merge(request()->except('search'), ['period' => $period])) }}"
                    class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-600"
                    title="Hapus pencarian"
                >
                    <x-ui-icon name="close" class="h-5 w-5" />
                </a>
            @endif
        </form>
        </search>

        <!-- Status Filter Chips -->
        <div class="flex items-center gap-2 overflow-x-auto pb-1 scrollbar-none text-sm">
            @php
                $statusChips = [
                    'all' => 'Semua',
                    'overdue' => 'Terlambat',
                    'partial' => 'Sebagian',
                    'unpaid' => 'Belum bayar',
                    'paid' => 'Lunas',
                    'empty' => 'Kosong',
                ];
            @endphp

            @foreach($statusChips as $key => $label)
                @php $isSelected = ($statusFilter === $key); @endphp
                <a
                    href="{{ route('dashboard', array_merge(request()->query(), ['status' => $key])) }}"
                    class="h-10 px-4 rounded-lg flex items-center gap-1.5 whitespace-nowrap font-medium transition {{ $isSelected ? 'bg-blue-50 text-blue-700 border-2 border-blue-600 font-bold' : 'bg-white text-slate-700 border border-slate-300 hover:bg-slate-100' }}"
                >
                    @if($isSelected)
                        <x-ui-icon name="check" class="h-4 w-4 text-blue-600" />
                    @endif
                    <span>{{ $label }}</span>
                </a>
            @endforeach
        </div>
    </div>

    <!-- Rooms List / Table (DESIGN.md 5.6 & 5.11) -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-lg shadow-slate-900/5 overflow-hidden">
        @if($rooms->isEmpty())
            <!-- Empty state (DESIGN.md 7.1) -->
            <div class="p-12 text-center flex flex-col items-center">
                <x-ui-icon name="search_off" class="mb-2 h-12 w-12 text-slate-400" />
                <h3 class="text-base font-bold text-slate-800 mb-1">Tidak ada hasil</h3>
                <p class="text-xs text-slate-500 max-w-xs mb-4">Coba kata kunci pencarian lain atau ubah filter status kamar.</p>
                <a href="{{ route('dashboard', ['period' => $period]) }}" class="h-10 px-4 bg-slate-100 hover:bg-slate-200 text-slate-800 text-sm font-semibold rounded-lg flex items-center gap-1.5">
                    <span>Hapus Filter</span>
                </a>
            </div>
        @else
            <!-- Desktop Table View (Hidden on mobile) -->
            <div class="hidden overflow-x-auto lg:block" tabindex="0" role="region" aria-label="Status pembayaran per kamar">
                <table class="w-full text-left text-sm">
                    <caption class="sr-only">Status pembayaran per kamar untuk {{ \App\Services\InvoiceService::formatIndonesianPeriod($period) }}</caption>
                    <thead class="bg-slate-100 text-slate-700 font-semibold border-b border-slate-200 text-xs uppercase tracking-wider">
                        <tr>
                            <th scope="col" class="py-3 px-4">Kamar</th>
                            <th scope="col" class="py-3 px-4">Penghuni</th>
                            @if(auth()->user()->isOwner())
                                <th scope="col" class="py-3 px-4 text-right">Tagihan</th>
                                <th scope="col" class="py-3 px-4 text-right">Terbayar</th>
                                <th scope="col" class="py-3 px-4 text-right">Sisa</th>
                            @endif
                            <th scope="col" class="py-3 px-4 text-center">Status</th>
                            <th scope="col" class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach($rooms as $room)
                            @php
                                $tenancy = $room->activeTenancy;
                                $invoice = $tenancy?->invoices->first();
                                $paid = $invoice ? $invoice->paidAmount() : 0;
                                $remaining = $invoice ? max(0, $invoice->total - $paid) : 0;
                            @endphp
                            <tr class="hover:bg-slate-50 transition {{ $invoice || auth()->user()->isOwner() ? 'cursor-pointer' : '' }}" @if($invoice || auth()->user()->isOwner()) onclick="window.location='{{ $invoice ? route('invoices.show', $invoice->id) : ($room->status === 'empty' ? route('tenancies.create', $room->id) : route('rooms.index')) }}'" @endif>
                                <td class="py-3.5 px-4 font-bold text-navy-900">
                                    {{ $room->number }}
                                </td>
                                <td class="py-3.5 px-4">
                                    @if($tenancy && $tenancy->tenant)
                                        <div class="font-semibold text-slate-800">{{ $tenancy->tenant->name }}</div>
                                        @if(auth()->user()->isOwner())
                                            <div class="text-xs text-slate-500">{{ $tenancy->tenant->formatted_phone }}</div>
                                        @endif
                                    @else
                                        <span class="text-xs text-slate-400 italic">Kamar Kosong</span>
                                    @endif
                                </td>
                                @if(auth()->user()->isOwner())
                                    <td class="py-3.5 px-4 text-right tabular-nums">
                                        {{ $invoice ? 'Rp' . number_format($invoice->total, 0, ',', '.') : '-' }}
                                    </td>
                                    <td class="py-3.5 px-4 text-right tabular-nums text-status-success-text">
                                        {{ $invoice && $paid > 0 ? 'Rp' . number_format($paid, 0, ',', '.') : 'Rp0' }}
                                    </td>
                                    <td class="py-3.5 px-4 text-right tabular-nums font-bold {{ $remaining > 0 ? 'text-navy-900' : 'text-slate-400' }}">
                                        {{ $invoice ? 'Rp' . number_format($remaining, 0, ',', '.') : '-' }}
                                    </td>
                                @endif
                                <td class="py-3.5 px-4 text-center">
                                    @if(!$tenancy)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-semibold rounded-full bg-slate-100 text-slate-600">
                                            <x-ui-icon name="circle" class="h-3.5 w-3.5" />
                                            Kosong
                                        </span>
                                    @elseif(!$invoice)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-semibold rounded-full bg-amber-50 text-amber-700">
                                            Belum dibuat
                                        </span>
                                    @else
                                        @include('components.status_badge', ['status' => $invoice->status])
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-right" onclick="event.stopPropagation()">
                                    @if(auth()->user()->isOwner() && $invoice && in_array($invoice->status, ['overdue', 'unpaid', 'partial']))
                                        <a
                                            href="{{ route('perlu_ditagih.send', $invoice->id) }}"
                                            target="_blank"
                                            class="inline-flex items-center gap-1.5 h-9 px-3 bg-white border-1.5 border-blue-600 text-blue-700 hover:bg-blue-50 active:bg-blue-100 rounded-lg text-xs font-bold transition shadow-sm"
                                        >
                                            <x-ui-icon name="chat" class="h-4 w-4 text-blue-600" />
                                            <span>Tagih</span>
                                        </a>
                                    @elseif(auth()->user()->isOwner() && $room->status === 'empty')
                                        <a
                                            href="{{ route('tenancies.create', $room->id) }}"
                                            class="inline-flex items-center gap-1 h-9 px-3 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-semibold transition"
                                        >
                                            <span>Isi Kamar</span>
                                        </a>
                                    @elseif($invoice)
                                        <a
                                            href="{{ route('invoices.show', $invoice->id) }}"
                                            class="inline-flex items-center gap-1 text-xs font-semibold text-blue-700 hover:underline"
                                        >
                                            <span>Rincian</span>
                                            <x-ui-icon name="chevron_right" class="h-3.5 w-3.5" />
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Mobile List View (< 1024px, DESIGN.md 5.6) -->
            <div class="lg:hidden divide-y divide-slate-200">
                @foreach($rooms as $room)
                    @php
                        $tenancy = $room->activeTenancy;
                        $invoice = $tenancy?->invoices->first();
                        $paid = $invoice ? $invoice->paidAmount() : 0;
                        $remaining = $invoice ? max(0, $invoice->total - $paid) : 0;
                    @endphp
                    <div
                        class="p-4 transition flex flex-col gap-2.5 hover:bg-slate-50 active:bg-blue-50/50 {{ $invoice || auth()->user()->isOwner() ? 'cursor-pointer' : '' }}"
                        @if($invoice || auth()->user()->isOwner()) onclick="window.location='{{ $invoice ? route('invoices.show', $invoice->id) : ($room->status === 'empty' ? route('tenancies.create', $room->id) : route('rooms.index')) }}'" @endif
                    >
                        <!-- Top line: Room & Status Badge -->
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span class="text-base font-bold text-navy-900 tracking-tight">Kamar {{ $room->number }}</span>
                                @if($tenancy && $tenancy->tenant)
                                    <span class="text-sm font-semibold text-slate-700">· {{ $tenancy->tenant->name }}</span>
                                @else
                                    <span class="text-xs text-slate-400 italic">· Kosong</span>
                                @endif
                            </div>

                            @if(!$tenancy)
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 text-xs font-semibold rounded-full bg-slate-100 text-slate-600">
                                    Kosong
                                </span>
                            @elseif(!$invoice)
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 text-xs font-semibold rounded-full bg-amber-50 text-amber-700">
                                    Belum ada tagihan
                                </span>
                            @else
                                @include('components.status_badge', ['status' => $invoice->status])
                            @endif
                        </div>

                        <!-- Bottom line: Balance & Quick Action -->
                        <div class="flex items-center justify-between pt-1">
                            <div>
                                @if($invoice && auth()->user()->isOwner())
                                    <span class="text-xs text-slate-500 block">Sisa tagihan:</span>
                                    <span class="text-base font-bold tabular-nums {{ $remaining > 0 ? 'text-navy-900' : 'text-status-success-text' }}">
                                        Rp{{ number_format($remaining, 0, ',', '.') }}
                                    </span>
                                @elseif(!$invoice && auth()->user()->isOwner())
                                    <span class="text-xs text-slate-500 block">Tarif sewa:</span>
                                    <span class="text-sm font-semibold text-slate-700 tabular-nums">
                                        Rp{{ number_format($room->default_rent, 0, ',', '.') }} /bln
                                    </span>
                                @endif
                            </div>

                            <!-- 1-Tap Action (DESIGN.md 1 & 6.2: Tagih = 1 ketukan) -->
                            <div onclick="event.stopPropagation()">
                                @if(auth()->user()->isOwner() && $invoice && in_array($invoice->status, ['overdue', 'unpaid', 'partial']))
                                    <a
                                        href="{{ route('perlu_ditagih.send', $invoice->id) }}"
                                        target="_blank"
                                        class="h-10 px-4 bg-white border-2 border-blue-600 text-blue-700 hover:bg-blue-50 active:bg-blue-100 rounded-lg text-xs font-bold transition flex items-center gap-1.5 shadow-sm"
                                    >
                                        <x-ui-icon name="chat" class="h-5 w-5 text-blue-600" />
                                        <span>Tagih</span>
                                    </a>
                                @elseif(auth()->user()->isOwner() && $room->status === 'empty')
                                    <a
                                        href="{{ route('tenancies.create', $room->id) }}"
                                        class="h-10 px-3.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-semibold transition flex items-center gap-1"
                                    >
                                        <x-ui-icon name="person_add" class="h-5 w-5" />
                                        <span>Catat Masuk</span>
                                    </a>
                                @elseif($invoice)
                                    <a href="{{ route('invoices.show', $invoice->id) }}" class="inline-flex min-h-11 items-center text-sm font-semibold text-blue-700 hover:underline">
                                        Rincian tagihan kamar {{ $room->number }}
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

</div>
@endsection
