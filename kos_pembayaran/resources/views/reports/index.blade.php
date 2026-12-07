@extends('layouts.app', ['title' => 'Laporan Pemasukan - KosKu'])

@section('content')
<div class="space-y-5 max-w-5xl mx-auto">

    <!-- Top Section: Property & Month Selector -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-navy-900 tracking-tight">Laporan Pemasukan</h1>
            <p class="text-xs text-slate-500 mt-0.5">
                @if ($selectedProperty)
                    Rekapitulasi penerimaan kas dan piutang sewa untuk <span class="font-semibold text-slate-700">{{ $selectedProperty->name }}</span>
                @else
                    Rekapitulasi penerimaan kas dan status piutang sewa
                @endif
            </p>
        </div>

        <div class="flex items-center gap-2 self-start sm:self-auto flex-wrap">
            <!-- Month Navigation Bar -->
            <div class="flex items-center bg-white border border-slate-200 rounded-full p-1 shadow-sm">
                <a
                    href="{{ route('reports.index', array_merge(request()->query(), ['period' => $prevPeriod])) }}"
                    class="w-10 h-10 flex items-center justify-center rounded-full text-slate-700 hover:bg-slate-100 transition"
                    aria-label="Bulan Sebelumnya"
                >
                    <span class="material-symbols-outlined text-xl">chevron_left</span>
                </a>

                <div class="px-3 py-1 flex items-center gap-1.5 select-none">
                    <span class="material-symbols-outlined text-blue-600 text-lg">calendar_month</span>
                    <span class="text-sm font-bold text-slate-800 whitespace-nowrap">
                        {{ \App\Services\InvoiceService::formatIndonesianPeriod($period) }}
                    </span>
                </div>

                <a
                    href="{{ route('reports.index', array_merge(request()->query(), ['period' => $nextPeriod])) }}"
                    class="w-10 h-10 flex items-center justify-center rounded-full text-slate-700 hover:bg-slate-100 transition"
                    aria-label="Bulan Berikutnya"
                >
                    <span class="material-symbols-outlined text-xl">chevron_right</span>
                </a>
            </div>

            <!-- Export CSV & Print PDF Buttons (FR-10) -->
            <a
                href="{{ route('reports.export_csv', ['period' => $period, 'property_id' => $selectedProperty?->id]) }}"
                class="h-10 px-4 bg-emerald-700 hover:bg-emerald-800 active:bg-emerald-900 text-white font-semibold text-xs rounded-lg transition flex items-center gap-1.5 shadow-sm"
            >
                <span class="material-symbols-outlined text-lg">download</span>
                <span>Ekspor Excel / CSV</span>
            </a>
            <a
                href="{{ route('reports.print', ['period' => $period, 'property_id' => $selectedProperty?->id]) }}"
                target="_blank"
                rel="noopener"
                class="h-10 px-4 bg-navy-900 hover:bg-blue-900 text-white font-semibold text-xs rounded-lg transition flex items-center gap-1.5 shadow-sm"
            >
                <span class="material-symbols-outlined text-lg">print</span>
                <span>Cetak / PDF</span>
            </a>
        </div>
    </div>

    <!-- Active Property Context & Switcher -->
    <x-property-switcher
        :properties="$properties"
        :selected-property="$selectedProperty"
        route="reports.index"
        :hidden-params="['period' => $period]"
    />

    <!-- Main Report Summary Bento (DESIGN.md 6.10) -->
    <div data-reveal-card class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-6">
        <div>
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block mb-1">
                Pemasukan Terkonfirmasi (Basis Kas)
            </span>
            <div class="text-3xl sm:text-4xl font-bold tracking-tight tabular-nums text-navy-900">
                Rp{{ number_format($confirmedCashIncome, 0, ',', '.') }}
            </div>
            <p class="text-xs text-slate-500 mt-1 flex items-center gap-1">
                <span class="material-symbols-outlined text-[15px] text-blue-600">info</span>
                Dihitung dari seluruh pembayaran terkonfirmasi yang diterima pada bulan berjalan (tidak termasuk deposit).
            </p>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 pt-5 border-t border-slate-100">
            <div>
                <span class="text-xs text-slate-500 block mb-0.5">Total Ditagih:</span>
                <span class="text-base sm:text-lg font-bold text-slate-900 tabular-nums">
                    Rp{{ number_format($totalBilled, 0, ',', '.') }}
                </span>
            </div>

            <div>
                <span class="text-xs text-slate-500 block mb-0.5">Belum Tertagih:</span>
                <span class="text-base sm:text-lg font-bold text-navy-900 tabular-nums">
                    Rp{{ number_format($totalUncollected, 0, ',', '.') }}
                </span>
            </div>

            <div>
                <span class="text-xs text-slate-500 block mb-0.5">Total Denda:</span>
                <span class="text-base sm:text-lg font-bold text-amber-700 tabular-nums">
                    Rp{{ number_format($totalPenalties, 0, ',', '.') }}
                </span>
            </div>

            <div>
                <span class="text-xs text-slate-500 block mb-0.5">Kamar Lunas:</span>
                <span class="text-base sm:text-lg font-bold text-status-success-text tabular-nums">
                    {{ $paidRoomsCount }} <span class="text-xs font-normal text-slate-500">/ {{ $paidRoomsCount + $unpaidRoomsCount }} kamar</span>
                </span>
            </div>
        </div>
    </div>

    <!-- Rincian per Kamar Table -->
    <div data-reveal-card class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden space-y-2">
        <div class="p-4 border-b border-slate-100">
            <h2 class="text-base font-bold text-navy-900">Rincian per Kamar</h2>
            <p class="text-xs text-slate-500">Tagihan dan pembayaran periode {{ \App\Services\InvoiceService::formatIndonesianPeriod($period) }}</p>
        </div>

        @if($invoices->isEmpty())
            <div class="p-8 text-center text-xs text-slate-500">
                Belum ada tagihan pada periode ini.
            </div>
        @else
            <!-- Desktop Table -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-100 text-slate-700 font-semibold text-xs uppercase tracking-wider">
                        <tr>
                            <th class="py-3 px-4">Kamar</th>
                            <th class="py-3 px-4">Penghuni</th>
                            <th class="py-3 px-4 text-center">Status</th>
                            <th class="py-3 px-4 text-right">Total Tagihan</th>
                            <th class="py-3 px-4 text-right">Terbayar</th>
                            <th class="py-3 px-4 text-right">Sisa</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($invoices as $inv)
                            @php
                                $paid = $inv->paidAmount();
                                $remaining = max(0, $inv->total - $paid);
                            @endphp
                            <tr class="hover:bg-slate-50 transition cursor-pointer" onclick="window.location='{{ route('invoices.show', $inv->id) }}'">
                                <td class="py-3.5 px-4 font-bold text-navy-900">
                                    {{ $inv->tenancy->room->number }}
                                </td>
                                <td class="py-3.5 px-4 font-medium text-slate-800">
                                    {{ $inv->tenancy->tenant->name }}
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    @include('components.status_badge', ['status' => $inv->status])
                                </td>
                                <td class="py-3.5 px-4 text-right tabular-nums">
                                    Rp{{ number_format($inv->total, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-4 text-right tabular-nums text-status-success-text">
                                    Rp{{ number_format($paid, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-4 text-right tabular-nums font-bold text-navy-900">
                                    Rp{{ number_format($remaining, 0, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Mobile List -->
            <div class="md:hidden divide-y divide-slate-100">
                @foreach($invoices as $inv)
                    @php
                        $paid = $inv->paidAmount();
                        $remaining = max(0, $inv->total - $paid);
                    @endphp
                    <a href="{{ route('invoices.show', $inv->id) }}" class="p-4 hover:bg-slate-50 transition flex items-center justify-between">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-navy-900 text-sm">Kamar {{ $inv->tenancy->room->number }}</span>
                                <span class="text-xs text-slate-700">· {{ $inv->tenancy->tenant->name }}</span>
                            </div>
                            <div class="text-xs text-slate-500 mt-1">
                                Tagihan: Rp{{ number_format($inv->total, 0, ',', '.') }} · Terbayar: Rp{{ number_format($paid, 0, ',', '.') }}
                            </div>
                        </div>

                        <div class="text-right">
                            @include('components.status_badge', ['status' => $inv->status])
                            <span class="text-xs font-bold tabular-nums block mt-1 text-navy-900">
                                Sisa Rp{{ number_format($remaining, 0, ',', '.') }}
                            </span>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
