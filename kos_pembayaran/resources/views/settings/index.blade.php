@extends('layouts.app', ['title' => 'Pengaturan Properti & Denda - KosKu'])

@section('content')
<div class="space-y-6 max-w-3xl mx-auto pb-12">

    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-navy-900 tracking-tight">Pengaturan</h1>
            <p class="text-xs text-slate-500 mt-0.5">Kelola properti kos, rekening bank, aturan denda, dan template pesan — <span class="font-semibold text-navy-900">{{ $selectedProperty?->name ?? 'Belum ada properti' }}</span></p>
        </div>

        <div class="flex flex-wrap gap-2 self-start sm:self-auto">
            <a
                href="{{ route('staff.index') }}"
                class="inline-flex min-h-12 items-center gap-2 rounded-lg border border-blue-600 bg-white px-4 text-sm font-semibold text-blue-700 transition hover:bg-blue-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700"
            >
                <span class="material-symbols-outlined text-lg" aria-hidden="true">groups</span>
                <span>Kelola petugas</span>
            </a>
            <a
                href="{{ route('settings.templates') }}"
                class="inline-flex min-h-12 items-center gap-2 rounded-lg border border-blue-600 bg-white px-4 text-sm font-semibold text-blue-700 transition hover:bg-blue-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700"
            >
                <span class="material-symbols-outlined text-lg" aria-hidden="true">chat</span>
                <span>Template WhatsApp</span>
            </a>
        </div>
    </div>

    <!-- Active Property Context & Switcher -->
    <x-property-switcher :properties="$properties" :selected-property="$selectedProperty" route="settings.index" />

    @if(!$selectedProperty)
        <div data-reveal-card class="p-6 bg-white rounded-xl border border-slate-200 text-center text-sm text-slate-500">
            Belum ada properti terdaftar.
        </div>
    @else
        <form method="POST" action="{{ route('settings.property.update', $selectedProperty->id) }}" class="space-y-6">
            @csrf
            @method('PUT')

            <!-- Section 1: Info Properti (FR-2) -->
            <div data-reveal-card class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-4">
                <h2 class="text-base font-bold text-navy-900 pb-2 border-b border-slate-100 flex items-center gap-2">
                    <span class="material-symbols-outlined text-blue-600 text-xl">apartment</span>
                    <span>Informasi Properti</span>
                </h2>

                <div>
                    <label for="name" class="block text-sm font-semibold text-slate-700 mb-1">
                        Nama Kos <span class="text-red-500">*</span>
                    </label>
                    <input
                        type="text"
                        name="name"
                        id="name"
                        value="{{ old('name', $selectedProperty->name) }}"
                        required
                        class="w-full h-12 px-3.5 bg-white border border-slate-500 rounded-lg text-sm text-slate-800 focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20"
                    >
                </div>

                <div>
                    <label for="address" class="block text-sm font-semibold text-slate-700 mb-1">
                        Alamat Lengkap
                    </label>
                    <input
                        type="text"
                        name="address"
                        id="address"
                        value="{{ old('address', $selectedProperty->address) }}"
                        class="w-full h-12 px-3.5 bg-white border border-slate-500 rounded-lg text-sm text-slate-800 focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20"
                    >
                </div>

                <div>
                    <label for="timezone" class="block text-sm font-semibold text-slate-700 mb-1">
                        Zona Waktu Properti <span class="text-red-500">*</span>
                    </label>
                    <select name="timezone" id="timezone" class="w-full h-12 px-3 bg-white border border-slate-500 rounded-lg text-sm text-slate-800">
                        <option value="Asia/Jakarta" {{ $selectedProperty->timezone === 'Asia/Jakarta' ? 'selected' : '' }}>WIB (Asia/Jakarta)</option>
                        <option value="Asia/Makassar" {{ $selectedProperty->timezone === 'Asia/Makassar' ? 'selected' : '' }}>WITA (Asia/Makassar)</option>
                        <option value="Asia/Jayapura" {{ $selectedProperty->timezone === 'Asia/Jayapura' ? 'selected' : '' }}>WIT (Asia/Jayapura)</option>
                    </select>
                </div>
            </div>

            <!-- Section 2: Rekening Pembayaran (FR-2) -->
            <div data-reveal-card class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-4">
                <h2 class="text-base font-bold text-navy-900 pb-2 border-b border-slate-100 flex items-center gap-2">
                    <span class="material-symbols-outlined text-blue-600 text-xl">account_balance</span>
                    <span>Rekening Tujuan Pembayaran</span>
                </h2>
                <p class="text-xs text-slate-500">Informasi rekening ini akan otomatis disisipkan pada pesan WhatsApp tagihan.</p>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label for="bank_name" class="block text-sm font-semibold text-slate-700 mb-1">Nama Bank</label>
                        <input
                            type="text"
                            name="bank_name"
                            id="bank_name"
                            value="{{ old('bank_name', $selectedProperty->bank_name) }}"
                            placeholder="Contoh: BCA / Mandiri / BRI"
                            class="w-full h-12 px-3.5 bg-white border border-slate-500 rounded-lg text-sm text-slate-800"
                        >
                    </div>
                    <div>
                        <label for="bank_account_no" class="block text-sm font-semibold text-slate-700 mb-1">Nomor Rekening</label>
                        <input
                            type="text"
                            name="bank_account_no"
                            id="bank_account_no"
                            value="{{ old('bank_account_no', $selectedProperty->bank_account_no) }}"
                            placeholder="1234567890"
                            class="w-full h-12 px-3.5 bg-white border border-slate-500 rounded-lg text-sm text-slate-800"
                        >
                    </div>
                    <div>
                        <label for="bank_account_name" class="block text-sm font-semibold text-slate-700 mb-1">Atas Nama</label>
                        <input
                            type="text"
                            name="bank_account_name"
                            id="bank_account_name"
                            value="{{ old('bank_account_name', $selectedProperty->bank_account_name) }}"
                            placeholder="Nama Pemilik"
                            class="w-full h-12 px-3.5 bg-white border border-slate-500 rounded-lg text-sm text-slate-800"
                        >
                    </div>
                </div>
            </div>

            <!-- Section 3: Tagihan & Utilitas (FR-2, FR-4) -->
            <div data-reveal-card class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-4">
                <h2 class="text-base font-bold text-navy-900 pb-2 border-b border-slate-100 flex items-center gap-2">
                    <span class="material-symbols-outlined text-blue-600 text-xl">tune</span>
                    <span>Pengaturan Tagihan & Utilitas</span>
                </h2>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">
                        Biaya Listrik dan Air
                    </label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <label class="p-4 border rounded-xl flex items-center gap-3 cursor-pointer hover:bg-slate-50 transition has-[:checked]:border-2 has-[:checked]:border-blue-600 has-[:checked]:bg-blue-50">
                            <input type="radio" name="utilities_mode" value="included" {{ $selectedProperty->utilities_mode === 'included' ? 'checked' : '' }} class="w-4 h-4 text-blue-600">
                            <div>
                                <span class="text-sm font-bold text-slate-800 block">Termasuk Sewa</span>
                                <span class="text-xs text-slate-500">Listrik dan air sudah termasuk dalam tarif sewa kamar</span>
                            </div>
                        </label>
                        <label class="p-4 border rounded-xl flex items-center gap-3 cursor-pointer hover:bg-slate-50 transition has-[:checked]:border-2 has-[:checked]:border-blue-600 has-[:checked]:bg-blue-50">
                            <input type="radio" name="utilities_mode" value="separated" {{ $selectedProperty->utilities_mode === 'separated' ? 'checked' : '' }} class="w-4 h-4 text-blue-600">
                            <div>
                                <span class="text-sm font-bold text-slate-800 block">Ditagih Terpisah</span>
                                <span class="text-xs text-slate-500">Ada item tambahan listrik/air per tagihan bulanan</span>
                            </div>
                        </label>
                    </div>
                </div>

                <div>
                    <label for="bill_creation_days" class="block text-sm font-semibold text-slate-700 mb-1">
                        Jadwal Pembuatan Tagihan Otomatis
                    </label>
                    <div class="flex items-center gap-3">
                        <input
                            type="number"
                            name="bill_creation_days"
                            id="bill_creation_days"
                            value="{{ old('bill_creation_days', $selectedProperty->bill_creation_days ?? 5) }}"
                            min="1"
                            max="30"
                            required
                            class="w-24 h-12 px-3.5 bg-white border border-slate-500 rounded-lg text-sm text-center font-bold text-slate-800"
                        >
                        <span class="text-sm text-slate-600">hari sebelum tanggal jatuh tempo (H-5)</span>
                    </div>
                </div>
            </div>

            <!-- Section 4: Aturan Denda (FR-5, DESIGN.md 5.3) -->
            <div data-reveal-card class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-4">
                <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-amber-600 text-xl">gavel</span>
                        <h2 class="text-base font-bold text-navy-900">Aturan Denda Keterlambatan</h2>
                    </div>

                    <!-- Toggle Denda (DESIGN.md 5.3) -->
                    <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                        <input
                            type="checkbox"
                            name="is_penalty_active"
                            value="1"
                            id="penaltyToggle"
                            {{ ($penaltyRule?->is_active) ? 'checked' : '' }}
                            onchange="togglePenaltyFields(this.checked)"
                            class="sr-only peer"
                        >
                        <div class="w-12 h-7 bg-slate-300 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-6 after:w-6 after:transition-all peer-checked:bg-blue-600"></div>
                        <span id="penaltyToggleLabel" class="text-xs font-bold text-slate-700">
                            {{ ($penaltyRule?->is_active) ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </label>
                </div>

                <div id="penaltySettings" class="space-y-4 {{ ($penaltyRule?->is_active) ? '' : 'opacity-40 pointer-events-none' }}">
                    <p class="text-xs text-slate-500">
                        Denda dihitung per hari setelah melewati masa tenggang dan dibatasi batas maksimum hari.
                        <strong class="text-slate-700">Aturan baru hanya berlaku untuk tagihan berikutnya.</strong>
                    </p>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label for="amount_per_day" class="block text-sm font-semibold text-slate-700 mb-1">
                                Nominal Denda / Hari
                            </label>
                            <input
                                type="number"
                                name="amount_per_day"
                                id="amount_per_day"
                                value="{{ old('amount_per_day', $penaltyRule?->amount_per_day ?? 10000) }}"
                                min="0"
                                class="w-full h-12 px-3.5 bg-white border border-slate-500 rounded-lg text-sm font-bold tabular-nums text-slate-800"
                            >
                        </div>

                        <div>
                            <label for="grace_days" class="block text-sm font-semibold text-slate-700 mb-1">
                                Masa Tenggang (Hari)
                            </label>
                            <input
                                type="number"
                                name="grace_days"
                                id="grace_days"
                                value="{{ old('grace_days', $penaltyRule?->grace_days ?? 3) }}"
                                min="0"
                                max="30"
                                class="w-full h-12 px-3.5 bg-white border border-slate-500 rounded-lg text-sm font-bold tabular-nums text-slate-800"
                            >
                        </div>

                        <div>
                            <label for="max_days" class="block text-sm font-semibold text-slate-700 mb-1">
                                Batas Maksimum (Hari)
                            </label>
                            <input
                                type="number"
                                name="max_days"
                                id="max_days"
                                value="{{ old('max_days', $penaltyRule?->max_days ?? 5) }}"
                                min="1"
                                max="60"
                                class="w-full h-12 px-3.5 bg-white border border-slate-500 rounded-lg text-sm font-bold tabular-nums text-slate-800"
                            >
                        </div>
                    </div>
                </div>
            </div>

            <!-- Submit Button -->
            <div class="flex justify-end pt-2">
                <button
                    type="submit"
                    class="h-12 px-8 bg-blue-600 hover:bg-blue-700 active:bg-blue-800 text-white font-bold text-sm rounded-lg shadow-sm transition flex items-center gap-2"
                >
                    <span class="material-symbols-outlined text-lg">save</span>
                    <span>Simpan Pengaturan</span>
                </button>
            </div>
        </form>
    @endif
</div>

@push('scripts')
<script>
    function togglePenaltyFields(isActive) {
        const container = document.getElementById('penaltySettings');
        const label = document.getElementById('penaltyToggleLabel');
        if (isActive) {
            container.classList.remove('opacity-40', 'pointer-events-none');
            label.textContent = 'Aktif';
        } else {
            container.classList.add('opacity-40', 'pointer-events-none');
            label.textContent = 'Nonaktif';
        }
    }
</script>
@endpush
@endsection
