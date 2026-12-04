@extends('layouts.app', [
    'title' => 'Tagihan Kamar ' . $invoice->tenancy->room->number . ' - KosKu',
    'backUrl' => route('dashboard', ['period' => $invoice->period])
])

@section('content')
@php
    $tenancy = $invoice->tenancy;
    $tenant = $tenancy->tenant;
    $room = $tenancy->room;
    $paid = $invoice->paidAmount();
    $remaining = max(0, $invoice->total - $paid);
    $isVoid = ($invoice->status === 'void');
    $isOwner = auth()->user()->isOwner();
@endphp

<div class="space-y-5 max-w-3xl mx-auto pb-24">
    @if($errors->any())
        <div role="alert" class="rounded-xl border border-red-300 bg-red-50 p-4 text-base text-red-800">
            <p class="font-semibold">Perubahan belum tersimpan.</p>
            <ul class="mt-2 list-inside list-disc">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Top Card: Header Details (GradientBlobCard) -->
    <div class="gradient-blob-card">
        <div class="gradient-blob-card__blob" aria-hidden="true"></div>
        <div class="gradient-blob-card__inner space-y-4 p-5">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-xl font-bold text-navy-900 tracking-tight">
                            Kamar {{ $room->number }} · {{ $tenant->name }}
                        </h1>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Periode: <strong class="text-slate-700">{{ \App\Services\InvoiceService::formatIndonesianPeriod($invoice->period) }}</strong>
                    </p>
                </div>

                <div class="shrink-0 sm:text-right">
                    @include('components.status_badge', ['status' => $invoice->status])
                    <p class="text-xs text-slate-500 mt-1">
                        Jatuh tempo: {{ \Carbon\Carbon::parse($invoice->due_date)->translatedFormat('d M Y') }}
                    </p>
                </div>
            </div>

            @if($isVoid)
                <div class="p-3 bg-slate-100 rounded-lg text-xs text-slate-600">
                    <span class="font-bold">Tagihan Dibatalkan:</span> {{ $invoice->void_reason }} ({{ \Carbon\Carbon::parse($invoice->voided_at)->translatedFormat('d M Y H:i') }})
                </div>
            @endif

            <!-- Warning Banners -->
            @if($recentPaymentWarning)
                <div class="p-3.5 bg-blue-50 border border-blue-200 text-blue-900 rounded-xl text-xs flex items-center gap-2">
                    <span class="material-symbols-outlined text-blue-600 text-lg">info</span>
                    <span>Peringatan: Ada transaksi pembayaran yang baru saja dicatat kurang dari 10 menit lalu untuk hunian ini.</span>
                </div>
            @endif

            <!-- 3 Metrics Columns (responsive mobile & desktop) -->
            <div class="grid grid-cols-1 gap-2.5 border-t border-slate-100 pt-3 sm:grid-cols-3">
                <div class="bg-slate-50 rounded-lg p-3">
                    <span class="text-[11px] font-semibold text-slate-500 uppercase block">Total</span>
                    <span class="text-base sm:text-lg font-bold text-slate-900 tabular-nums {{ $isVoid ? 'line-through text-slate-400' : '' }}">
                        Rp{{ number_format($invoice->total, 0, ',', '.') }}
                    </span>
                </div>
                <div class="bg-slate-50 rounded-lg p-3">
                    <span class="text-[11px] font-semibold text-slate-500 uppercase block">Terbayar</span>
                    <span class="text-base sm:text-lg font-bold text-status-success-icon tabular-nums">
                        Rp{{ number_format($paid, 0, ',', '.') }}
                    </span>
                </div>
                <div class="bg-slate-50 rounded-lg p-3">
                    <span class="text-[11px] font-semibold text-slate-500 uppercase block">Sisa</span>
                    <span class="text-base sm:text-lg font-bold text-navy-900 tabular-nums {{ $isVoid ? 'text-slate-400' : '' }}">
                        Rp{{ number_format($remaining, 0, ',', '.') }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Rincian Tagihan (DESIGN.md 5.12) -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm space-y-3">
        <div class="flex items-center justify-between pb-2 border-b border-slate-100">
            <h2 class="text-base font-bold text-navy-900">Rincian Tagihan</h2>
        </div>

        <div class="divide-y divide-slate-100">
            @foreach($invoice->items as $item)
                @php
                    $isWaived = ($item->waived_amount > 0);
                    $effective = max(0, $item->amount - $item->waived_amount);
                @endphp
                <div class="py-3 flex items-start justify-between gap-3 text-sm">
                    <div>
                        <div class="font-medium text-slate-800 {{ $isVoid ? 'line-through' : '' }}">
                            {{ $item->description }}
                        </div>

                        <!-- Penalty Details & Waive Action -->
                        @if($item->type === 'penalty')
                            <div class="text-xs text-amber-700 mt-0.5">
                                Denda otomatis berdasarkan keterlambatan pembayaran.
                            </div>
                            @if($isWaived)
                                <div class="text-xs text-status-success-text mt-0.5 font-semibold">
                                    Dibebaskan -Rp{{ number_format($item->waived_amount, 0, ',', '.') }}
                                    <span class="text-slate-500 font-normal">({{ $item->waive_reason }})</span>
                                </div>
                            @elseif($isOwner && !$isVoid && $invoice->status !== 'paid')
                                <button
                                    type="button"
                                    onclick="openWaiveModal({{ $item->id }}, {{ $item->amount }})"
                                    class="text-xs font-bold text-blue-700 hover:underline mt-1 flex items-center gap-0.5"
                                >
                                    <span class="material-symbols-outlined text-[14px]">price_check</span>
                                    <span>Bebaskan denda</span>
                                </button>
                            @endif
                        @endif

                        @if($item->type === 'adjustment')
                            <div class="text-xs text-blue-700 mt-0.5">
                                Pemotongan otomatis dari kelebihan bayar sebelumnya.
                            </div>
                        @endif
                    </div>

                    <div class="text-right shrink-0">
                        <span class="font-bold tabular-nums text-slate-900 {{ $isVoid ? 'line-through text-slate-400' : '' }}">
                            Rp{{ number_format($effective, 0, ',', '.') }}
                        </span>

                        @if($isOwner && !$isVoid && $invoice->status !== 'paid' && !in_array($item->type, ['rent', 'penalty', 'adjustment']))
                            <form method="POST" action="{{ route('invoices.items.destroy', [$invoice->id, $item->id]) }}" class="inline ml-2" onsubmit="return confirm('Hapus item biaya ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-slate-400 hover:text-red-600 transition" title="Hapus biaya">
                                    <span class="material-symbols-outlined text-base">delete</span>
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Riwayat Pembayaran (DESIGN.md 6.4) -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm space-y-3">
        <h2 class="text-base font-bold text-navy-900 pb-2 border-b border-slate-100">
            Riwayat Pembayaran
        </h2>

        @if($invoice->paymentAllocations->isEmpty() && $tenancy->payments->isEmpty())
            <div class="py-6 text-center text-xs text-slate-500">
                <span class="material-symbols-outlined text-3xl text-slate-400 mb-1 block">payments</span>
                Belum ada pembayaran yang dicatat untuk tagihan ini.
            </div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach($invoice->paymentAllocations as $alloc)
                    @php $payment = $alloc->payment; @endphp
                    <div class="py-3 flex items-center justify-between text-sm">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-slate-800 tabular-nums">
                                    Rp{{ number_format($alloc->amount, 0, ',', '.') }}
                                </span>
                                <span class="px-2 py-0.5 text-[10px] font-semibold rounded bg-slate-100 text-slate-700 uppercase">
                                    {{ $payment->method }}
                                </span>
                                @if($payment->status === 'confirmed')
                                    <span class="px-2 py-0.5 text-[10px] font-semibold rounded bg-status-success-bg text-status-success-text">
                                        Terkonfirmasi
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 text-[10px] font-semibold rounded bg-amber-50 text-amber-700">
                                        Menunggu
                                    </span>
                                @endif
                            </div>
                            <div class="text-xs text-slate-500 mt-0.5">
                                {{ \Carbon\Carbon::parse($payment->paid_at)->translatedFormat('d M Y') }}
                                @if($payment->recordedBy)
                                    · dicatat {{ $payment->recordedBy->name }}
                                @endif
                                @if($payment->confirmedBy)
                                    · dikonfirmasi {{ $payment->confirmedBy->name }}
                                @endif
                                @if($payment->reference_note)
                                    · <span class="italic">{{ $payment->reference_note }}</span>
                                @endif
                            </div>
                            @if(($isOwner || auth()->user()->isStaff()) && $payment->proofs->isNotEmpty())
                                <div class="mt-2 flex flex-wrap gap-2">
                                    @foreach($payment->proofs as $proof)
                                        <a href="{{ route('payments.proofs.show', [$payment, $proof]) }}" class="min-h-10 rounded-lg border border-blue-700 px-3 py-2 text-sm font-semibold text-blue-800 hover:bg-blue-50">Lihat bukti {{ $loop->iteration }}</a>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center justify-end gap-2">
                            @if($isOwner && !$isVoid && $payment->status === 'confirmed')
                                <a
                                    href="{{ route('invoices.payments.whatsapp', [$invoice, $payment]) }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="min-h-10 rounded-lg border border-emerald-700 px-3 py-2 text-sm font-semibold text-emerald-800 hover:bg-emerald-50"
                                >
                                    Kirim konfirmasi WhatsApp
                                </a>
                            @endif
                            @if($isOwner && !$isVoid && $payment->status === 'confirmed')
                                <button
                                    type="button"
                                    onclick="openCancelPaymentModal({{ $payment->id }})"
                                    class="text-xs font-semibold text-red-600 hover:bg-red-50 px-2.5 py-1.5 rounded transition"
                                >
                                    Batalkan
                                </button>
                            @endif
                        </div>
                    </div>
                @endforeach
                @foreach($tenancy->payments as $payment)
                    <div class="flex flex-col gap-3 border-t border-slate-100 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p class="font-semibold text-slate-900">
                                Rp{{ number_format($payment->amount, 0, ',', '.') }} ·
                                {{ $payment->source === 'resident' ? 'Bukti transfer penghuni' : 'Pembayaran menunggu konfirmasi' }}
                            </p>
                            <p class="mt-1 text-sm text-slate-600">
                                Tanggal {{ $payment->paid_at->translatedFormat('d M Y') }}
                                @if($payment->recordedBy) · dicatat {{ $payment->recordedBy->name }} @endif
                            </p>
                            @if(($isOwner || auth()->user()->isStaff()) && $payment->proofs->isNotEmpty())
                                <div class="mt-2 flex flex-wrap gap-2">
                                    @foreach($payment->proofs as $proof)
                                        <a href="{{ route('payments.proofs.show', [$payment, $proof]) }}" class="min-h-10 rounded-lg border border-blue-700 px-3 py-2 text-sm font-semibold text-blue-800 hover:bg-blue-50">Lihat bukti {{ $loop->iteration }}</a>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                        @if($payment->status === 'pending' && ($isOwner || (auth()->user()->isStaff() && (($payment->method === 'cash' && (int) $payment->recorded_by_user_id === (int) auth()->id()) || ($payment->source === 'resident' && $payment->proofs->isNotEmpty())))))
                            <form method="POST" action="{{ route('payments.confirm', $payment) }}">
                                @csrf
                                <button type="submit" class="min-h-12 rounded-lg bg-blue-800 px-4 text-base font-semibold text-white hover:bg-blue-900">Konfirmasi pembayaran</button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Bottom Secondary Actions -->
    <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-2">
        @if($isOwner)
        <div class="flex items-center gap-2 w-full sm:w-auto">
            <!-- Kirim Tagihan via WA -->
            <a
                href="{{ route('invoices.whatsapp', [$invoice->id, 'new_invoice']) }}"
                target="_blank"
                class="flex-1 sm:flex-none h-11 px-4 bg-white border border-blue-600 text-blue-700 hover:bg-blue-50 text-xs font-bold rounded-lg transition flex items-center justify-center gap-1.5 shadow-sm"
            >
                <span class="material-symbols-outlined text-[18px] text-blue-600">chat</span>
                <span>Kirim Tagihan WA</span>
            </a>

        </div>

        @if(!$isVoid && $paid === 0)
            <button
                type="button"
                onclick="openModal('voidInvoiceModal')"
                class="text-xs font-semibold text-red-600 hover:underline self-end sm:self-auto"
            >
                Batalkan Tagihan
            </button>
        @endif
        @endif
    </div>
</div>

<!-- Fixed action bar for recording an invoice payment -->
@if(!$isVoid && $invoice->status !== 'paid')
    <div class="invoice-payment-bar border-t px-4 py-3 shadow-[0_-2px_8px_rgba(15,23,42,0.08)]" role="region" aria-label="Aksi pembayaran">
        <div class="invoice-payment-bar__inner mx-auto flex w-full max-w-3xl flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <span class="text-xs text-slate-500 block">Sisa yang harus dibayar:</span>
                <span class="text-base sm:text-lg font-bold text-navy-900 tabular-nums">
                    Rp{{ number_format($remaining, 0, ',', '.') }}
                </span>
            </div>
            <button
                type="button"
                onclick="openModal('recordPaymentSheet')"
                class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-lg bg-blue-600 px-6 text-sm font-bold text-white shadow transition hover:bg-blue-700 active:bg-blue-800 sm:w-auto"
            >
                <span class="material-symbols-outlined text-xl">payments</span>
                <span>Catat Pembayaran</span>
            </button>
        </div>
    </div>
@endif

<!-- ================= MODALS & SHEETS ================= -->

<!-- 1. Form Catat Pembayaran (Sheet / Modal - DESIGN.md 6.5) -->
<div id="recordPaymentSheet" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm flex items-end sm:items-center justify-center p-0 sm:p-4">
    <div class="bg-white w-full max-w-lg rounded-t-2xl sm:rounded-2xl p-6 shadow-xl space-y-4 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h3 class="text-lg font-bold text-navy-900">Catat Pembayaran</h3>
            <button onclick="closeModal('recordPaymentSheet')" class="w-8 h-8 rounded-full hover:bg-slate-100 flex items-center justify-center text-slate-500">
                <span class="material-symbols-outlined text-xl">close</span>
            </button>
        </div>

        <form method="POST" action="{{ route('payments.store') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="tenancy_id" value="{{ $tenancy->id }}">
            <input type="hidden" name="invoice_id" value="{{ $invoice->id }}">

            <!-- Tanggal Bayar -->
            <div>
                <label for="paid_at" class="block text-sm font-semibold text-slate-700 mb-1">
                    Tanggal Bayar <span class="text-red-500">*</span>
                </label>
                <input
                    type="date"
                    name="paid_at"
                    id="paid_at"
                    value="{{ date('Y-m-d') }}"
                    required
                    class="w-full h-12 px-3.5 bg-white border border-slate-500 rounded-lg text-sm text-slate-800 focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20"
                >
            </div>

            <!-- Nominal -->
            <div>
                <label for="amount" class="block text-sm font-semibold text-slate-700 mb-1">
                    Nominal Pembayaran (Rp) <span class="text-red-500">*</span>
                </label>
                <input
                    type="number"
                    name="amount"
                    id="amount"
                    value="{{ $remaining }}"
                    required
                    min="1000"
                    oninput="checkPaymentDiff(this.value, {{ $remaining }})"
                    class="w-full h-12 px-3.5 bg-white border border-slate-500 rounded-lg text-base font-bold tabular-nums text-slate-900 focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20"
                >
                <!-- Dynamic Helper Feedback (DESIGN.md 6.5) -->
                <div id="paymentFeedback" class="mt-2 text-xs"></div>
            </div>

            <!-- Metode Pembayaran: Transfer / Tunai -->
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-2">
                    Metode Pembayaran <span class="text-red-500">*</span>
                </label>
                @if($isOwner)
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <label class="h-14 border border-slate-300 rounded-xl p-3 flex items-center gap-3 cursor-pointer hover:bg-slate-50 transition has-[:checked]:border-2 has-[:checked]:border-blue-600 has-[:checked]:bg-blue-50">
                            <input type="radio" name="method" value="transfer" checked class="w-4 h-4 text-blue-600">
                            <div class="flex items-center gap-2">
                                <span class="material-symbols-outlined text-blue-600 text-xl">account_balance</span>
                                <span class="text-sm font-bold text-slate-800">Transfer</span>
                            </div>
                        </label>
                        <label class="h-14 border border-slate-300 rounded-xl p-3 flex items-center gap-3 cursor-pointer hover:bg-slate-50 transition has-[:checked]:border-2 has-[:checked]:border-blue-600 has-[:checked]:bg-blue-50">
                            <input type="radio" name="method" value="cash" class="w-4 h-4 text-blue-600">
                            <div class="flex items-center gap-2">
                                <span class="material-symbols-outlined text-emerald-600 text-xl">payments</span>
                                <span class="text-sm font-bold text-slate-800">Tunai</span>
                            </div>
                        </label>
                    </div>
                @else
                    <input type="hidden" name="method" value="cash">
                    <div class="flex items-center gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm font-semibold text-emerald-900">
                        <span class="material-symbols-outlined text-emerald-700 text-xl">payments</span>
                        <span>Pembayaran petugas dicatat sebagai tunai.</span>
                    </div>
                @endif
            </div>

            <!-- Catatan atau Nomor Referensi -->
            <div>
                <label for="reference_note" class="block text-sm font-semibold text-slate-700 mb-1">
                    Catatan atau Nomor Referensi
                </label>
                <input
                    type="text"
                    name="reference_note"
                    id="reference_note"
                    placeholder="Contoh: TRF BCA a.n Budi / Bayar Tunai ke Penjaga"
                    class="w-full h-12 px-3.5 bg-white border border-slate-500 rounded-lg text-sm text-slate-800 focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20"
                >
            </div>

            <!-- Action buttons (DESIGN.md 6.5: Simpan & Konfirmasi / Konfirmasi Nanti) -->
            <div class="pt-3 space-y-2">
                <button
                    type="submit"
                    name="status"
                    value="confirmed"
                    class="w-full h-12 bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm rounded-lg transition flex items-center justify-center gap-2 shadow"
                >
                    <span class="material-symbols-outlined text-lg">check_circle</span>
                    <span>Simpan dan Konfirmasi</span>
                </button>
                <button
                    type="submit"
                    name="status"
                    value="pending"
                    class="w-full h-11 bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 font-semibold text-xs rounded-lg transition"
                >
                    Simpan, Konfirmasi Nanti
                </button>
            </div>
        </form>
    </div>
</div>

@if($isOwner)
<!-- 3. Modal Bebaskan Denda (FR-5) -->
<div id="waiveModal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white w-full max-w-md rounded-2xl p-6 shadow-xl space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h3 class="text-lg font-bold text-navy-900">Bebaskan Denda</h3>
            <button onclick="closeModal('waiveModal')" class="w-8 h-8 rounded-full hover:bg-slate-100 flex items-center justify-center text-slate-500">
                <span class="material-symbols-outlined text-xl">close</span>
            </button>
        </div>

        <form id="waiveForm" method="POST" action="" class="space-y-4">
            @csrf
            <div>
                <label for="waived_amount" class="block text-sm font-semibold text-slate-700 mb-1">
                    Nominal Pembebasan (Rp) <span class="text-red-500">*</span>
                </label>
                <input
                    type="number"
                    name="waived_amount"
                    id="waived_amount"
                    required
                    class="w-full h-12 px-3.5 bg-white border border-slate-500 rounded-lg text-base font-bold tabular-nums text-slate-900 focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20"
                >
            </div>

            <div>
                <label for="waive_reason" class="block text-sm font-semibold text-slate-700 mb-1">
                    Alasan Pembebasan <span class="text-red-500">*</span>
                </label>
                <input
                    type="text"
                    name="waive_reason"
                    id="waive_reason"
                    required
                    placeholder="Contoh: Keringanan atas kesepakatan sakit"
                    class="w-full h-12 px-3.5 bg-white border border-slate-500 rounded-lg text-sm text-slate-800 focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20"
                >
            </div>

            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="closeModal('waiveModal')" class="h-11 px-4 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-lg">
                    Batal
                </button>
                <button type="submit" class="h-11 px-5 bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs rounded-lg shadow">
                    Simpan Pembebasan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- 4. Modal Batalkan Tagihan (FR-4) -->
<div id="voidInvoiceModal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white w-full max-w-md rounded-2xl p-6 shadow-xl space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h3 class="text-lg font-bold text-red-700">Batalkan Tagihan</h3>
            <button onclick="closeModal('voidInvoiceModal')" class="w-8 h-8 rounded-full hover:bg-slate-100 flex items-center justify-center text-slate-500">
                <span class="material-symbols-outlined text-xl">close</span>
            </button>
        </div>

        <form method="POST" action="{{ route('invoices.void', $invoice->id) }}" class="space-y-4">
            @csrf
            <p class="text-xs text-slate-600">
                Tagihan yang dibatalkan tidak dapat dibayar dan tidak akan dihitung di laporan pemasukan. Aksi ini tidak dapat dibatalkan.
            </p>

            <div>
                <label for="void_reason" class="block text-sm font-semibold text-slate-700 mb-1">
                    Alasan Pembatalan <span class="text-red-500">*</span>
                </label>
                <input
                    type="text"
                    name="void_reason"
                    id="void_reason"
                    required
                    placeholder="Contoh: Kesalahan pembuatan tagihan"
                    class="w-full h-12 px-3.5 bg-white border border-slate-500 rounded-lg text-sm text-slate-800 focus:outline-none focus:border-red-600 focus:ring-2 focus:ring-red-600/20"
                >
            </div>

            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="closeModal('voidInvoiceModal')" class="h-11 px-4 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-lg">
                    Kembali
                </button>
                <button type="submit" class="h-11 px-5 bg-red-600 hover:bg-red-700 text-white font-semibold text-xs rounded-lg shadow">
                    Ya, Batalkan Tagihan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- 5. Modal Batalkan Pembayaran (FR-6) -->
<div id="cancelPaymentModal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white w-full max-w-md rounded-2xl p-6 shadow-xl space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h3 class="text-lg font-bold text-red-700">Batalkan Pembayaran</h3>
            <button onclick="closeModal('cancelPaymentModal')" class="w-8 h-8 rounded-full hover:bg-slate-100 flex items-center justify-center text-slate-500">
                <span class="material-symbols-outlined text-xl">close</span>
            </button>
        </div>

        <form id="cancelPaymentForm" method="POST" action="" class="space-y-4">
            @csrf
            <div>
                <label for="cancel_reason" class="block text-sm font-semibold text-slate-700 mb-1">
                    Alasan Pembatalan Pembayaran <span class="text-red-500">*</span>
                </label>
                <input
                    type="text"
                    name="cancel_reason"
                    id="cancel_reason"
                    required
                    placeholder="Contoh: Salah input nominal / bukti transfer fiktif"
                    class="w-full h-12 px-3.5 bg-white border border-slate-500 rounded-lg text-sm text-slate-800 focus:outline-none focus:border-red-600 focus:ring-2 focus:ring-red-600/20"
                >
            </div>

            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="closeModal('cancelPaymentModal')" class="h-11 px-4 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-lg">
                    Batal
                </button>
                <button type="submit" class="h-11 px-5 bg-red-600 hover:bg-red-700 text-white font-semibold text-xs rounded-lg shadow">
                    Batalkan Pembayaran
                </button>
            </div>
        </form>
    </div>
</div>
@endif

@push('scripts')
<script>
    function openModal(id) {
        document.getElementById(id).classList.remove('hidden');
    }

    function closeModal(id) {
        document.getElementById(id).classList.add('hidden');
    }

    function openWaiveModal(itemId, maxAmount) {
        const form = document.getElementById('waiveForm');
        form.action = `/tagihan/{{ $invoice->id }}/items/${itemId}/waive`;
        document.getElementById('waived_amount').value = maxAmount;
        document.getElementById('waived_amount').max = maxAmount;
        openModal('waiveModal');
    }

    function openCancelPaymentModal(paymentId) {
        const form = document.getElementById('cancelPaymentForm');
        form.action = `/pembayaran/${paymentId}/cancel`;
        openModal('cancelPaymentModal');
    }

    function checkPaymentDiff(entered, remaining) {
        const val = parseInt(entered, 10) || 0;
        const feedback = document.getElementById('paymentFeedback');
        const box = document.createElement('span');
        if (val < remaining) {
            const diff = remaining - val;
            box.className = 'text-amber-700 bg-amber-50 p-2 rounded block';
            box.textContent = `Sisa Rp${diff.toLocaleString('id-ID')} tetap tertagih sebagai tunggakan.`;
        } else if (val > remaining) {
            const surplus = val - remaining;
            box.className = 'text-blue-700 bg-blue-50 p-2 rounded block';
            box.textContent = `Kelebihan Rp${surplus.toLocaleString('id-ID')} dicatat sebagai saldo kredit dan otomatis mengurangi tagihan bulan berikutnya.`;
        } else {
            box.className = 'text-emerald-700 bg-emerald-50 p-2 rounded block';
            box.textContent = 'Pembayaran pas melunasi seluruh sisa tagihan.';
        }
        feedback.replaceChildren(box);
    }

    // Initialize check
    checkPaymentDiff({{ $remaining }}, {{ $remaining }});
</script>
@endpush
@endsection
