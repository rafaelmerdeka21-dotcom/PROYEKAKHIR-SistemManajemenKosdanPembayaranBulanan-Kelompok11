@extends('layouts.app', ['title' => 'Kebersihan Kos - KosKu'])

@section('content')
    <div class="mx-auto max-w-4xl space-y-6">
        <header class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-semibold text-blue-700">Tugas Mingguan Petugas</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-navy-900">Kebersihan Area Kos</h1>
                <p class="mt-1 text-sm text-slate-600">Lakukan pembersihan area kos minimal 1 kali setiap minggu dan unggah foto buktinya.</p>
            </div>
            @if ($submittedThisWeek)
                <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-emerald-100 px-3.5 py-1.5 text-xs font-bold text-emerald-900">
                    <x-ui-icon name="check_circle" class="h-4 w-4" />
                    Minggu ini sudah lapor
                </span>
            @else
                <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-amber-100 px-3.5 py-1.5 text-xs font-bold text-amber-900">
                    <x-ui-icon name="schedule" class="h-4 w-4" />
                    Belum lapor minggu ini
                </span>
            @endif
        </header>

        @if ($properties->isEmpty())
            <div class="rounded-xl border border-slate-200 bg-white p-6 text-center">
                <p class="text-base font-semibold text-slate-800">Anda belum ditugaskan ke properti kos mana pun.</p>
                <p class="mt-1 text-sm text-slate-600">Hubungi pemilik kos untuk penugasan properti.</p>
            </div>
        @else
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <h2 class="text-lg font-bold text-navy-900">Kirim Bukti Pembersihan</h2>
                <form method="POST" action="{{ route('staff.cleaning.store') }}" enctype="multipart/form-data" class="mt-4 space-y-4">
                    @csrf
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="property_id" class="block text-sm font-semibold text-slate-800">Properti kos</label>
                            <select id="property_id" name="property_id" required class="mt-1 min-h-12 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900">
                                @foreach ($properties as $property)
                                    <option value="{{ $property->id }}" @selected(old('property_id') == $property->id)>{{ $property->name }}</option>
                                @endforeach
                            </select>
                            @error('property_id')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="cleaned_at" class="block text-sm font-semibold text-slate-800">Tanggal pembersihan</label>
                            <input id="cleaned_at" name="cleaned_at" type="date" max="{{ now()->toDateString() }}" value="{{ old('cleaned_at', now()->toDateString()) }}" required class="mt-1 min-h-12 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900">
                            @error('cleaned_at')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div>
                        <label for="area" class="block text-sm font-semibold text-slate-800">Area yang dibersihkan</label>
                        <input id="area" name="area" type="text" maxlength="150" value="{{ old('area') }}" placeholder="Contoh: Koridor lantai 1 & 2, dapur bersama, kamar mandi umum" required class="mt-1 min-h-12 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900 placeholder:text-slate-400">
                        @error('area')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="photo" class="block text-sm font-semibold text-slate-800">Foto bukti pembersihan</label>
                        <input id="photo" name="photo" type="file" accept=".jpg,.jpeg,.png,image/jpeg,image/png" required class="mt-1 min-h-12 w-full rounded-lg border border-slate-300 bg-white p-2 text-sm text-slate-800 file:mr-3 file:min-h-9 file:rounded-md file:border-0 file:bg-blue-50 file:px-3 file:font-semibold file:text-blue-800">
                        <p class="mt-1 text-xs text-slate-500">Format JPG atau PNG, maksimal 5 MB.</p>
                        @error('photo')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="notes" class="block text-sm font-semibold text-slate-800">Catatan (opsional)</label>
                        <textarea id="notes" name="notes" rows="3" maxlength="2000" placeholder="Tambahkan catatan jika ada kondisi khusus..." class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400">{{ old('notes') }}</textarea>
                        @error('notes')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                    </div>

                    <button type="submit" class="inline-flex min-h-12 items-center gap-2 rounded-xl bg-blue-800 px-5 text-sm font-semibold text-white transition hover:bg-blue-900">
                        <x-ui-icon name="upload" class="h-5 w-5" />
                        Kirim Bukti Kebersihan
                    </button>
                </form>
            </section>
        @endif

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-lg font-bold text-navy-900">Riwayat Laporan Kebersihan</h2>
            @if ($reports->isEmpty())
                <p class="mt-3 text-sm text-slate-600">Belum ada laporan kebersihan yang dikirim.</p>
            @else
                <div class="mt-4 space-y-3">
                    @foreach ($reports as $report)
                        <article class="flex flex-col gap-3 rounded-xl border border-slate-200 p-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-navy-900">{{ $report->area ?: 'Area kos' }}</p>
                                <p class="mt-0.5 text-xs text-slate-600">
                                    {{ $report->property->name }} · {{ $report->cleaned_at->translatedFormat('d M Y') }}
                                </p>
                                @if ($report->notes)
                                    <p class="mt-1.5 text-sm text-slate-700">{{ $report->notes }}</p>
                                @endif
                            </div>
                            <a href="{{ route('cleaning.photo.show', $report) }}" target="_blank" rel="noopener" class="inline-flex min-h-10 shrink-0 items-center justify-center gap-1.5 rounded-lg border border-blue-700 px-3.5 text-xs font-semibold text-blue-800 hover:bg-blue-50">
                                <x-ui-icon name="photo" class="h-4 w-4" />
                                Lihat Foto
                            </a>
                        </article>
                    @endforeach
                </div>
                <div class="mt-4">{{ $reports->links() }}</div>
            @endif
        </section>
    </div>
@endsection
