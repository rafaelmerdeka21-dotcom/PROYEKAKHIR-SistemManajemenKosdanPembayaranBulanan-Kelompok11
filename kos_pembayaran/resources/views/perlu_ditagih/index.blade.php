@extends('layouts.app', ['title' => 'Perlu Ditagih - KosKu'])

@section('content')
<div class="space-y-5 max-w-4xl mx-auto">

    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <div>
            <h1 class="text-2xl font-bold text-navy-900 tracking-tight">Perlu Ditagih</h1>
            <p class="text-xs text-slate-500 mt-0.5">
                @if ($selectedProperty)
                    Daftar tagihan belum lunas untuk <span class="font-semibold text-slate-700">{{ $selectedProperty->name }}</span>
                @else
                    Daftar tagihan belum lunas yang memerlukan pengingat WhatsApp
                @endif
            </p>
        </div>
        <div class="inline-flex items-center gap-1.5 px-3 py-1 bg-blue-50 text-blue-700 text-xs font-bold rounded-full border border-blue-200 self-start sm:self-auto">
            <span class="material-symbols-outlined text-[16px] text-blue-600">notification_important</span>
            <span>{{ $invoices->count() }} tagihan aktif</span>
        </div>
    </div>

    <!-- Active Property Context & Switcher -->
    <x-property-switcher :properties="$properties" :selected-property="$selectedProperty" route="perlu_ditagih.index" />

    <!-- Invoices List -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm divide-y divide-slate-200 overflow-hidden">
        @if($invoices->isEmpty())
            <!-- Empty state (DESIGN.md 7.1) -->
            <div class="p-12 text-center flex flex-col items-center">
                <div class="w-16 h-16 rounded-full bg-status-success-bg flex items-center justify-center text-status-success-icon mb-3">
                    <span class="material-symbols-outlined text-3xl">task_alt</span>
                </div>
                <h3 class="text-base font-bold text-slate-800 mb-1">Semua tagihan sudah ditangani</h3>
                <p class="text-xs text-slate-500 max-w-xs mb-4">Tidak ada tagihan tertunggak atau jatuh tempo yang membutuhkan tindak lanjut saat ini.</p>
                <a href="{{ route('dashboard') }}" class="h-10 px-4 bg-slate-100 hover:bg-slate-200 text-slate-800 text-sm font-semibold rounded-lg flex items-center gap-1.5 transition">
                    <span>Kembali ke Status Bayar</span>
                </a>
            </div>
        @else
            @foreach($invoices as $invoice)
                @php
                    $tenancy = $invoice->tenancy;
                    $tenant = $tenancy->tenant;
                    $paid = $invoice->paidAmount();
                    $remaining = max(0, $invoice->total - $paid);
                    $latestLog = $invoice->reminderLogs->first();
                    $templateType = $invoice->status === 'overdue' ? 'Pengingat terlambat' : 'Pengingat jatuh tempo';
                    $hasPhone = !empty($tenant->whatsapp_number);
                @endphp

                <div class="p-4 sm:p-5 hover:bg-slate-50 transition flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <!-- Left: Details -->
                    <div class="space-y-1.5">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="text-base font-bold text-navy-900">
                                Kamar {{ $tenancy->room->number }}
                            </span>
                            <span class="text-slate-400">·</span>
                            <span class="text-sm font-semibold text-slate-800">
                                {{ $tenant->name }}
                            </span>
                            @include('components.status_badge', ['status' => $invoice->status])
                        </div>

                        <div class="flex items-center gap-3 text-xs text-slate-600 flex-wrap">
                            <span class="font-bold text-slate-800 tabular-nums">
                                Sisa: Rp{{ number_format($remaining, 0, ',', '.') }}
                            </span>
                            <span>·</span>
                            <span>Jatuh tempo: {{ \Carbon\Carbon::parse($invoice->due_date)->translatedFormat('d M Y') }}</span>
                        </div>

                        <div class="flex items-center gap-3 text-xs text-slate-500 flex-wrap pt-0.5">
                            <span class="inline-flex items-center gap-1 text-blue-700 bg-blue-50 px-2 py-0.5 rounded">
                                <span class="material-symbols-outlined text-[14px]">chat</span>
                                {{ $templateType }}
                            </span>

                            <!-- Status WhatsApp per PRD FR-7: Hanya "Dibuka", tidak pernah "Terkirim" -->
                            <span class="inline-flex items-center gap-1">
                                <span class="material-symbols-outlined text-[14px] {{ $latestLog ? 'text-status-success-icon' : 'text-slate-400' }}">
                                    {{ $latestLog ? 'visibility' : 'schedule' }}
                                </span>
                                @if($latestLog)
                                    <span>Dibuka {{ \Carbon\Carbon::parse($latestLog->opened_at)->translatedFormat('d M H:i') }}</span>
                                @else
                                    <span>Belum dibuka</span>
                                @endif
                            </span>
                        </div>
                    </div>

                    <!-- Right: Action Buttons (DESIGN.md 6.3) -->
                    <div class="flex items-center gap-2.5 shrink-0 self-end sm:self-center">
                        <!-- Tandai Sudah Ditangani (Edge case 10) -->
                        <form method="POST" action="{{ route('perlu_ditagih.mark', $invoice->id) }}">
                            @csrf
                            <button
                                type="submit"
                                class="h-10 px-3.5 bg-white border border-slate-300 text-slate-700 hover:bg-slate-100 active:bg-slate-200 text-xs font-semibold rounded-lg transition"
                                title="Tandai tagihan sudah ditangani"
                            >
                                Tandai
                            </button>
                        </form>

                        <!-- Tombol Tagih WhatsApp (1-ketukan) -->
                        @if($hasPhone)
                            <a
                                href="{{ route('perlu_ditagih.send', $invoice->id) }}"
                                target="_blank"
                                class="h-10 px-4 bg-white border-2 border-blue-600 text-blue-700 hover:bg-blue-50 active:bg-blue-100 text-xs font-bold rounded-lg transition flex items-center gap-1.5 shadow-sm"
                            >
                                <span class="material-symbols-outlined text-[18px] text-blue-600">chat</span>
                                <span>Tagih</span>
                            </a>
                        @else
                            <button
                                disabled
                                class="h-10 px-3 bg-slate-200 text-slate-500 text-xs font-medium rounded-lg cursor-not-allowed"
                                title="Nomor WhatsApp belum diisi"
                            >
                                Nomor WA kosong
                            </button>
                        @endif

                        <!-- Link to Detail -->
                        <a
                            href="{{ route('invoices.show', $invoice->id) }}"
                            class="w-10 h-10 flex items-center justify-center rounded-lg hover:bg-slate-100 text-slate-500 hover:text-slate-800 transition"
                            title="Detail Tagihan"
                        >
                            <span class="material-symbols-outlined text-lg">chevron_right</span>
                        </a>
                    </div>
                </div>
            @endforeach
        @endif
    </div>
</div>
@endsection
