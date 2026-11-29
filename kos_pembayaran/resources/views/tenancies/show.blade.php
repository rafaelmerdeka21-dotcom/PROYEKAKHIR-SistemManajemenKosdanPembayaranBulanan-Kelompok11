@extends('layouts.app', [
    'title' => 'Detail Hunian Kamar ' . $tenancy->room->number . ' - KosKu',
    'backUrl' => route('rooms.index')
])

@section('content')
@php
    $tenant = $tenancy->tenant;
    $room = $tenancy->room;
    $isEnded = ($tenancy->status === 'ended');
@endphp

<div class="space-y-5 max-w-3xl mx-auto pb-12">

    <!-- Tenancy Info Card -->
    <div data-reveal-card class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm space-y-4">
        <div class="flex items-start justify-between gap-3">
            <div>
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Detail Hunian</span>
                <h1 class="text-2xl font-bold text-navy-900 tracking-tight">
                    {{ $tenant->name }} · Kamar {{ $room->number }}
                </h1>
                <p class="text-xs text-slate-500 mt-0.5">
                    Masuk sejak: <strong class="text-slate-800">{{ \Carbon\Carbon::parse($tenancy->start_date)->translatedFormat('d F Y') }}</strong>
                    @if($isEnded)
                        · Berakhir: <strong class="text-red-700">{{ \Carbon\Carbon::parse($tenancy->end_date)->translatedFormat('d F Y') }}</strong>
                    @endif
                </p>
            </div>

            <div>
                @if($isEnded)
                    <span class="inline-flex items-center gap-1 px-3 py-1 text-xs font-semibold rounded-full bg-slate-100 text-slate-600">
                        Hunian Selesai
                    </span>
                @else
                    <span class="inline-flex items-center gap-1 px-3 py-1 text-xs font-semibold rounded-full bg-emerald-50 text-emerald-700">
                        <span class="material-symbols-outlined text-[14px]">check_circle</span>
                        Aktif
                    </span>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-3 border-t border-slate-100 text-sm">
            <div>
                <span class="text-xs text-slate-500 block">Nomor WhatsApp:</span>
                <a href="https://wa.me/{{ $tenant->whatsapp_number }}" target="_blank" class="font-bold text-blue-700 hover:underline flex items-center gap-1 mt-0.5">
                    <span class="material-symbols-outlined text-base">chat</span>
                    <span>{{ $tenant->formatted_phone }}</span>
                </a>
            </div>
            <div>
                <span class="text-xs text-slate-500 block">Tarif & Jatuh Tempo:</span>
                <span class="font-bold text-slate-800 block mt-0.5">
                    Rp{{ number_format($tenancy->rent_amount, 0, ',', '.') }} /bln (Tgl {{ $tenancy->due_day }})
                </span>
            </div>
        </div>
    </div>

    <section data-reveal-card class="space-y-4 rounded-xl border border-slate-200 bg-white p-5" aria-labelledby="resident-account-heading">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-blue-700">Akses Penghuni</p>
            <h2 id="resident-account-heading" class="text-lg font-semibold text-navy-900">Akun portal tagihan</h2>
            <p class="mt-1 text-base leading-6 text-slate-600">Penghuni masuk menggunakan akun yang didaftarkan sendiri. Akses hanya menampilkan hunian aktif yang ditautkan.</p>
        </div>
        @if ($tenancy->residentAccount)
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-base text-emerald-900">
                Akun tertaut: <strong>{{ $tenancy->residentAccount->email }}</strong>
                @if ($isEnded)
                    <span class="mt-1 block text-sm">Portal akun ini tidak lagi menampilkan hunian karena masa hunian sudah berakhir.</span>
                @endif
            </div>
        @elseif ($tenancy->status === 'active' && $tenancy->end_date === null)
            <p class="text-base text-slate-600">Belum ada akun tertaut. Pastikan penghuni sudah mendaftar sebelum menghubungkan akunnya.</p>
            <form method="POST" action="{{ route('tenancies.resident-account.link', $tenancy) }}" class="space-y-3">
                @csrf
                <div>
                    <label for="resident_email" class="block text-sm font-semibold text-slate-700">Email akun Penghuni</label>
                    <input id="resident_email" name="resident_email" type="email" value="{{ old('resident_email') }}" autocomplete="email" required
                        class="mt-1 min-h-12 w-full rounded-lg border border-slate-400 bg-white px-3 text-base text-slate-900 focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-700/20">
                    @error('resident_email')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="min-h-12 rounded-lg bg-blue-700 px-4 text-base font-semibold text-white hover:bg-blue-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Tautkan akun</button>
            </form>
        @else
            <p class="rounded-lg border border-slate-200 bg-slate-50 p-3 text-base text-slate-700">Hunian sudah berakhir dan tidak dapat ditautkan ke akun baru.</p>
        @endif
    </section>

    <!-- Deposit Section (FR-9) -->
    <div data-reveal-card class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm space-y-3">
        <div class="flex items-center justify-between pb-2 border-b border-slate-100">
            <div>
                <h2 class="text-base font-bold text-navy-900">Deposit Jaminan</h2>
                <p class="text-xs text-slate-500">Uang jaminan yang dibayar saat pertama kali masuk kos</p>
            </div>

            @if($activeDeposit)
                @php
                    $depStatus = match($activeDeposit->status) {
                        'held' => ['label' => 'Ditahan', 'bg' => 'bg-amber-50 text-amber-700'],
                        'refunded' => ['label' => 'Dikembalikan', 'bg' => 'bg-emerald-50 text-emerald-700'],
                        'deducted' => ['label' => 'Dipotong Sebagian', 'bg' => 'bg-blue-50 text-blue-700'],
                        default => ['label' => $activeDeposit->status, 'bg' => 'bg-slate-100 text-slate-700'],
                    };
                @endphp
                <span class="px-2.5 py-1 text-xs font-semibold rounded-full {{ $depStatus['bg'] }}">
                    {{ $depStatus['label'] }}
                </span>
            @endif
        </div>

        @if($activeDeposit)
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-1">
                <div>
                    <span class="text-xl font-bold text-navy-900 tabular-nums block">
                        Rp{{ number_format($activeDeposit->amount, 0, ',', '.') }}
                    </span>
                    <span class="text-xs text-slate-500">
                        Diterima: {{ \Carbon\Carbon::parse($activeDeposit->received_at)->translatedFormat('d M Y') }}
                        @if($activeDeposit->status === 'deducted')
                            · Dipotong: <strong class="text-red-700">Rp{{ number_format($activeDeposit->deducted_amount, 0, ',', '.') }}</strong>
                            ({{ $activeDeposit->settlement_note }})
                        @endif
                    </span>
                </div>

                @if($activeDeposit->status === 'held')
                    <button
                        type="button"
                        onclick="openModal('settleDepositModal')"
                        class="h-10 px-4 bg-white border border-blue-600 text-blue-700 hover:bg-blue-50 text-xs font-bold rounded-lg transition"
                    >
                        Selesaikan Deposit
                    </button>
                @endif
            </div>
        @else
            <p class="text-xs text-slate-500">Tidak ada catatan deposit untuk hunian ini.</p>
        @endif
    </div>

    <!-- Saldo Kredit (if > 0, FR-6 & DESIGN.md 6.7) -->
    @if($tenancy->credit_balance > 0)
        <div class="bg-blue-50 border border-blue-200 rounded-xl p-4 flex items-center justify-between text-blue-950">
            <div class="flex items-center gap-2.5">
                <span class="material-symbols-outlined text-blue-600">account_balance_wallet</span>
                <div>
                    <span class="text-xs text-blue-800 font-semibold block">Saldo Kredit Tersedia:</span>
                    <span class="text-lg font-bold tabular-nums">
                        Rp{{ number_format($tenancy->credit_balance, 0, ',', '.') }}
                    </span>
                </div>
            </div>
            <span class="text-xs text-blue-700 max-w-xs text-right">
                Otomatis memotong tagihan bulan berikutnya.
            </span>
        </div>
    @endif

    <!-- Riwayat Tagihan & Pembayaran -->
    <div data-reveal-card class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm space-y-3">
        <h2 class="text-base font-bold text-navy-900 pb-2 border-b border-slate-100">
            Riwayat Tagihan Bulanan
        </h2>

        @if($tenancy->invoices->isEmpty())
            <p class="text-xs text-slate-500 py-4 text-center">Belum ada tagihan yang diterbitkan.</p>
        @else
            <div class="divide-y divide-slate-100">
                @foreach($tenancy->invoices as $inv)
                    @php
                        $paid = $inv->paidAmount();
                        $remaining = max(0, $inv->total - $paid);
                    @endphp
                    <a
                        href="{{ route('invoices.show', $inv->id) }}"
                        class="py-3 flex items-center justify-between hover:bg-slate-50 transition px-2 rounded-lg group"
                    >
                        <div class="space-y-0.5">
                            <div class="font-bold text-sm text-navy-900 group-hover:text-blue-700 transition">
                                Periode {{ \App\Services\InvoiceService::formatIndonesianPeriod($inv->period) }}
                            </div>
                            <div class="text-xs text-slate-500">
                                Jatuh tempo: {{ \Carbon\Carbon::parse($inv->due_date)->translatedFormat('d M Y') }}
                            </div>
                        </div>

                        <div class="flex items-center gap-3">
                            <div class="text-right">
                                <span class="text-sm font-bold tabular-nums block {{ $remaining > 0 ? 'text-slate-900' : 'text-status-success-text' }}">
                                    {{ $remaining > 0 ? 'Sisa Rp' . number_format($remaining, 0, ',', '.') : 'Lunas' }}
                                </span>
                                <span class="text-xs text-slate-500">Total: Rp{{ number_format($inv->total, 0, ',', '.') }}</span>
                            </div>

                            @include('components.status_badge', ['status' => $inv->status])
                            <span class="material-symbols-outlined text-slate-400 text-lg group-hover:translate-x-0.5 transition">chevron_right</span>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Actions: Pindah Kamar & Akhiri Hunian -->
    @if(!$isEnded)
        <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-3">
            <button
                type="button"
                onclick="openModal('moveRoomModal')"
                class="w-full sm:w-auto h-11 px-5 bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 text-xs font-semibold rounded-lg transition flex items-center justify-center gap-1.5"
            >
                <span class="material-symbols-outlined text-base">swap_horiz</span>
                <span>Pindah Kamar</span>
            </button>

            <button
                type="button"
                onclick="openModal('checkOutModal')"
                class="w-full sm:w-auto h-11 px-5 bg-white border border-red-300 hover:bg-red-50 text-red-600 text-xs font-semibold rounded-lg transition flex items-center justify-center gap-1.5"
            >
                <span class="material-symbols-outlined text-base">logout</span>
                <span>Akhiri Hunian</span>
            </button>
        </div>
    @endif
</div>

<!-- ================= MODALS ================= -->

<!-- 1. Modal Selesaikan Deposit (FR-9) -->
<dialog id="settleDepositModal" data-lenis-prevent aria-labelledby="settle-deposit-title" class="w-[calc(100%-2rem)] max-w-md overflow-hidden rounded-2xl border-0 p-0 shadow-xl">
    <div class="max-h-[90dvh] space-y-5 overflow-y-auto overscroll-contain p-5 sm:p-6">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h2 id="settle-deposit-title" class="text-lg font-bold text-navy-900">Selesaikan deposit</h2>
            <button type="button" onclick="closeModal('settleDepositModal')" aria-label="Tutup dialog penyelesaian deposit" class="flex h-9 w-9 items-center justify-center rounded-full text-slate-500 transition hover:bg-slate-100">
                <span class="material-symbols-outlined text-xl" aria-hidden="true">close</span>
            </button>
        </div>

        <form method="POST" action="{{ route('tenancies.deposit.settle', $tenancy->id) }}" aria-labelledby="settle-deposit-title" class="space-y-4">
            @csrf
            <input type="hidden" name="form_action" value="settle_deposit">
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-2">
                    Status Pengembalian <span class="text-red-500">*</span>
                </label>
                <div class="space-y-2">
                    <label class="p-3 border rounded-xl flex items-center gap-3 cursor-pointer hover:bg-slate-50 has-[:checked]:border-blue-600 has-[:checked]:bg-blue-50">
                        <input type="radio" name="status" value="refunded" @checked(old('status', 'refunded') === 'refunded') onchange="toggleDeduction(false)" class="w-4 h-4 text-blue-600">
                        <div>
                            <span class="text-sm font-bold text-slate-800 block">Dikembalikan Penuh</span>
                            <span class="text-xs text-slate-500">Deposit dikembalikan utuh tanpa potongan</span>
                        </div>
                    </label>

                    <label class="p-3 border rounded-xl flex items-center gap-3 cursor-pointer hover:bg-slate-50 has-[:checked]:border-blue-600 has-[:checked]:bg-blue-50">
                        <input type="radio" name="status" value="deducted" @checked(old('status') === 'deducted') onchange="toggleDeduction(true)" class="w-4 h-4 text-blue-600">
                        <div>
                            <span class="text-sm font-bold text-slate-800 block">Dipotong Sebagian</span>
                            <span class="text-xs text-slate-500">Ada potongan untuk kerusakan fasilitas atau tunggakan</span>
                        </div>
                    </label>
                </div>
            </div>

            <div id="deductionFields" class="space-y-3 hidden">
                <div>
                    <label for="deducted_amount" class="block text-sm font-semibold text-slate-700 mb-1">
                        Nominal Potongan (Rp) <span class="text-red-500">*</span>
                    </label>
                    <input
                        type="number"
                        name="deducted_amount"
                        id="deducted_amount"
                        value="{{ old('deducted_amount') }}"
                        max="{{ $activeDeposit?->amount }}"
                        placeholder="Contoh: 200000"
                        class="w-full h-12 px-3.5 bg-white border border-slate-500 rounded-lg text-sm text-slate-800"
                    >
                    @error('deducted_amount')
                        <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="settlement_note" class="block text-sm font-semibold text-slate-700 mb-1">
                        Catatan Alasan Potongan <span class="text-red-500">*</span>
                    </label>
                    <input
                        type="text"
                        name="settlement_note"
                        id="settlement_note"
                        value="{{ old('settlement_note') }}"
                        placeholder="Contoh: Penggantian kunci rusak & cat kamar"
                        class="w-full h-12 px-3.5 bg-white border border-slate-500 rounded-lg text-sm text-slate-800"
                    >
                    @error('settlement_note')
                        <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="closeModal('settleDepositModal')" class="h-11 px-4 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-lg">
                    Batal
                </button>
                <button type="submit" class="h-11 px-5 bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs rounded-lg shadow">
                    Simpan Penyelesaian
                </button>
            </div>
        </form>
    </div>
</dialog>

<!-- 2. Modal Pindah Kamar (FR-3) -->
<dialog id="moveRoomModal" data-lenis-prevent aria-labelledby="move-room-title" class="w-[calc(100%-2rem)] max-w-md overflow-hidden rounded-2xl border-0 p-0 shadow-xl">
    <div class="max-h-[90dvh] space-y-5 overflow-y-auto overscroll-contain p-5 sm:p-6">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h2 id="move-room-title" class="text-lg font-bold text-navy-900">Pindah kamar</h2>
            <button type="button" onclick="closeModal('moveRoomModal')" aria-label="Tutup dialog pindah kamar" class="flex h-9 w-9 items-center justify-center rounded-full text-slate-500 transition hover:bg-slate-100">
                <span class="material-symbols-outlined text-xl" aria-hidden="true">close</span>
            </button>
        </div>

        <form method="POST" action="{{ route('tenancies.move', $tenancy->id) }}" aria-labelledby="move-room-title" class="space-y-4">
            @csrf
            <input type="hidden" name="form_action" value="move_room">
            <p class="text-xs text-slate-600">
                Hanya kamar yang berstatus kosong yang dapat dipilih sebagai kamar tujuan baru.
            </p>

            <div>
                <label for="new_room_id" class="block text-sm font-semibold text-slate-700 mb-1">
                    Pilih Kamar Kosong Tujuan <span class="text-red-500">*</span>
                </label>
                @if($availableRooms->isEmpty())
                    <p class="text-xs text-red-600 bg-red-50 p-2.5 rounded-lg">
                        Tidak ada kamar kosong yang tersedia saat ini pada kos ini.
                    </p>
                @else
                    <select name="new_room_id" id="new_room_id" required class="w-full h-12 px-3 bg-white border border-slate-500 rounded-lg text-sm text-slate-800">
                        <option value="">Pilih kamar tujuan</option>
                        @foreach($availableRooms as $avail)
                            <option value="{{ $avail->id }}" @selected(old('new_room_id') == $avail->id)>
                                Kamar {{ $avail->number }} (Tarif Rp{{ number_format($avail->default_rent, 0, ',', '.') }}/bln)
                            </option>
                        @endforeach
                    </select>
                    @error('new_room_id')
                        <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                @endif
            </div>

            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="closeModal('moveRoomModal')" class="h-11 px-4 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-lg">
                    Batal
                </button>
                @if(!$availableRooms->isEmpty())
                    <button type="submit" class="h-11 px-5 bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs rounded-lg shadow">
                        Pindahkan Penghuni
                    </button>
                @endif
            </div>
        </form>
    </div>
</dialog>

<!-- 3. Modal Akhiri Hunian (FR-3, FR-9) -->
<dialog id="checkOutModal" data-lenis-prevent aria-labelledby="check-out-title" class="w-[calc(100%-2rem)] max-w-md overflow-hidden rounded-2xl border-0 p-0 shadow-xl">
    <div class="max-h-[90dvh] space-y-5 overflow-y-auto overscroll-contain p-5 sm:p-6">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h2 id="check-out-title" class="text-lg font-bold text-red-700">Akhiri hunian</h2>
            <button type="button" onclick="closeModal('checkOutModal')" aria-label="Tutup dialog akhiri hunian" class="flex h-9 w-9 items-center justify-center rounded-full text-slate-500 transition hover:bg-slate-100">
                <span class="material-symbols-outlined text-xl" aria-hidden="true">close</span>
            </button>
        </div>

        <form method="POST" action="{{ route('tenancies.checkout', $tenancy->id) }}" aria-labelledby="check-out-title" class="space-y-4">
            @csrf
            <input type="hidden" name="form_action" value="check_out">
            <p class="text-xs text-slate-600">
                Setelah hunian diakhiri, kamar akan berstatus kosong kembali dan tagihan bulanan baru tidak akan diterbitkan.
            </p>

            <div>
                <label for="end_date" class="block text-sm font-semibold text-slate-700 mb-1">
                    Tanggal Keluar <span class="text-red-500">*</span>
                </label>
                <input
                    type="date"
                    name="end_date"
                    id="end_date"
                    value="{{ old('end_date', date('Y-m-d')) }}"
                    required
                    class="w-full h-12 px-3.5 bg-white border border-slate-500 rounded-lg text-sm text-slate-800"
                >
                @error('end_date')
                    <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="closeModal('checkOutModal')" class="h-11 px-4 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-lg">
                    Batal
                </button>
                <button type="submit" class="h-11 px-5 bg-red-600 hover:bg-red-700 text-white font-semibold text-xs rounded-lg shadow">
                    Ya, Akhiri Hunian
                </button>
            </div>
        </form>
    </div>
</dialog>

@push('scripts')
<script>
    function openModal(id) {
        const dialog = document.getElementById(id);
        if (dialog instanceof HTMLDialogElement && !dialog.open) {
            dialog.showModal();
        }
    }

    function closeModal(id) {
        const dialog = document.getElementById(id);
        if (dialog instanceof HTMLDialogElement && dialog.open) {
            dialog.close();
        }
    }
    function toggleDeduction(show) {
        const fields = document.getElementById('deductionFields');
        if (show) {
            fields.classList.remove('hidden');
            document.getElementById('deducted_amount').required = true;
            document.getElementById('settlement_note').required = true;
        } else {
            fields.classList.add('hidden');
            document.getElementById('deducted_amount').required = false;
            document.getElementById('settlement_note').required = false;
        }
    }

    @if (old('form_action') === 'move_room')
        openModal('moveRoomModal');
    @elseif (old('form_action') === 'settle_deposit')
        openModal('settleDepositModal');
        @if (old('status') === 'deducted')
            toggleDeduction(true);
        @endif
    @elseif (old('form_action') === 'check_out')
        openModal('checkOutModal');
    @endif
</script>
@endpush
@endsection
