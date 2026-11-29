@extends('layouts.app', [
    'title' => 'Catat Penghuni Masuk - Kamar ' . $room->number . ' - KosKu',
    'backUrl' => route('rooms.index')
])

@section('content')
<div class="max-w-2xl mx-auto space-y-6 pb-24">

    <div>
        <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Penerimaan Penghuni</span>
        <h1 id="check-in-title" class="text-2xl font-bold text-navy-900 tracking-tight">Catat Penghuni Masuk</h1>
        <p class="text-xs text-slate-500 mt-0.5">Kamar {{ $room->number }} · {{ $property->name }}</p>
    </div>

    <div data-reveal-card class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
        <form method="POST" action="{{ route('tenancies.store', $room->id) }}" aria-labelledby="check-in-title" class="space-y-5" id="checkInForm">
            @csrf

            <div>
                <label for="resident_email" class="block text-sm font-semibold text-slate-700 mb-1.5">
                    Email akun Penghuni <span class="text-red-500">*</span>
                </label>
                <input
                    type="email"
                    name="resident_email"
                    id="resident_email"
                    value="{{ old('resident_email') }}"
                    autocomplete="email"
                    required
                    aria-invalid="{{ $errors->has('resident_email') ? 'true' : 'false' }}"
                    placeholder="nama@domain.com"
                    class="w-full h-12 px-3.5 bg-white border border-slate-500 rounded-lg text-base text-slate-800 placeholder-slate-400 focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20"
                >
                @error('resident_email')
                    <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                @enderror
                <p class="mt-1.5 text-sm leading-5 text-slate-600">Penghuni perlu mendaftar terlebih dahulu. Nama diambil dari akun yang cocok dengan email ini.</p>
            </div>

            <!-- Nomor WhatsApp (FR-3: normalisasi 08... ke +62...) -->
            <div>
                <label for="whatsapp_number" class="block text-sm font-semibold text-slate-700 mb-1.5">
                    Nomor WhatsApp <span class="text-red-500">*</span>
                </label>
                <input
                    type="tel"
                    name="whatsapp_number"
                    id="whatsapp_number"
                    value="{{ old('whatsapp_number') }}"
                    required
                    aria-invalid="{{ $errors->has('whatsapp_number') ? 'true' : 'false' }}"
                    placeholder="Contoh: 081234567890"
                    oninput="normalizePhoneDisplay(this.value)"
                    class="w-full h-12 px-3.5 bg-white border border-slate-500 rounded-lg text-base text-slate-800 placeholder-slate-400 focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20"
                >
                @error('whatsapp_number')
                    <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                @enderror
                <p id="phonePreview" class="text-xs text-slate-500 mt-1.5 flex items-center gap-1">
                    <span class="material-symbols-outlined text-[14px]">call</span>
                    <span>Format tersimpan: <strong id="previewNumber">+62 ...</strong></span>
                </p>
            </div>

            <!-- Kamar (Read Only) -->
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1.5">
                    Kamar yang Ditempati
                </label>
                <div class="w-full h-12 px-3.5 bg-slate-50 border border-dashed border-slate-400 rounded-lg flex items-center justify-between text-sm text-slate-800 font-semibold">
                    <span>Kamar {{ $room->number }}</span>
                    <span class="text-xs font-normal text-slate-500">{{ $property->name }}</span>
                </div>
            </div>

            <!-- Tanggal Masuk -->
            <div>
                <label for="start_date" class="block text-sm font-semibold text-slate-700 mb-1.5">
                    Tanggal Masuk <span class="text-red-500">*</span>
                </label>
                <input
                    type="date"
                    name="start_date"
                    id="start_date"
                    value="{{ old('start_date', date('Y-m-d')) }}"
                    required
                    aria-invalid="{{ $errors->has('start_date') ? 'true' : 'false' }}"
                    class="w-full h-12 px-3.5 bg-white border border-slate-500 rounded-lg text-base text-slate-800 focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20"
                >
                @error('start_date')
                    <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                @enderror
                <p class="text-xs text-slate-500 mt-1">
                    Tanggal ini sekaligus menjadi tanggal jatuh tempo bulanan (misal tanggal 5 tiap bulan).
                </p>
            </div>

            <!-- Tarif Sewa Bulanan -->
            <div>
                <span class="block text-sm font-semibold text-slate-700">Tipe dan tarif bulanan</span>
                <p class="mt-1.5 rounded-lg border border-blue-200 bg-blue-50 p-3 text-base font-bold text-navy-900">
                    {{ $room->roomTypeLabel() }} · Rp{{ number_format($room->default_rent, 0, ',', '.') }}/bulan
                </p>
                <p class="mt-1.5 text-xs leading-5 text-slate-600">Tarif ditetapkan berdasarkan tipe kamar dan tidak dapat diubah saat mencatat penghuni.</p>
            </div>

            <!-- Nominal Deposit (Default 1 bulan sewa, boleh diubah) -->
            <div>
                <label for="deposit_amount" class="block text-sm font-semibold text-slate-700 mb-1.5">
                    Nominal Deposit Jaminan (Rp) <span class="text-red-500">*</span>
                </label>
                <input
                    type="number"
                    name="deposit_amount"
                    id="deposit_amount"
                    value="{{ old('deposit_amount', $room->default_rent) }}"
                    required
                    min="0"
                    aria-invalid="{{ $errors->has('deposit_amount') ? 'true' : 'false' }}"
                    class="w-full h-12 px-3.5 bg-white border border-slate-500 rounded-lg text-base font-bold tabular-nums text-slate-900 focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20"
                >
                @error('deposit_amount')
                    <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                @enderror
                <p class="text-xs text-slate-500 mt-1">
                    Deposit dicatat terpisah dan tidak dihitung sebagai pemasukan sewa bulanan.
                </p>
            </div>
        </form>
    </div>
</div>

<!-- Sticky Bottom Bar -->
<div class="fixed bottom-16 md:bottom-0 left-0 right-0 z-30 bg-white border-t border-slate-200 px-4 py-3 shadow-[0_-2px_8px_rgba(15,23,42,0.08)]">
    <div class="max-w-2xl mx-auto flex items-center justify-end gap-3">
        <a href="{{ route('rooms.index') }}" class="h-12 px-5 text-sm font-semibold text-slate-600 hover:bg-slate-100 rounded-lg flex items-center justify-center">
            Batal
        </a>
        <button
            type="submit"
            form="checkInForm"
            class="h-12 px-6 bg-blue-600 hover:bg-blue-700 active:bg-blue-800 text-white font-bold text-sm rounded-lg transition shadow flex items-center gap-2"
        >
            <span class="material-symbols-outlined text-xl">person_add</span>
            <span>Simpan Penghuni Masuk</span>
        </button>
    </div>
</div>

@push('scripts')
<script>
    function normalizePhoneDisplay(val) {
        let cleaned = val.replace(/[^0-9]/g, '');
        if (cleaned.startsWith('0')) {
            cleaned = '62' + cleaned.substring(1);
        } else if (cleaned.startsWith('8')) {
            cleaned = '62' + cleaned;
        }
        document.getElementById('previewNumber').textContent = '+' + cleaned;
    }

</script>
@endpush
@endsection
