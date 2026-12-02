@extends('layouts.app', ['title' => 'Lapor Petugas - KosKu'])

@section('content')
    <div class="mx-auto max-w-4xl space-y-6">
        <header>
            <p class="text-sm font-semibold text-blue-700">Komunikasi Petugas</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-navy-900">Lapor kepada Pemilik</h1>
            <p class="mt-1 text-sm text-slate-600">Laporkan kebutuhan peralatan kebersihan yang habis, kerusakan fasilitas umum, atau kendala operasional di luar penghuni.</p>
        </header>

        @if ($properties->isEmpty())
            <div class="rounded-xl border border-slate-200 bg-white p-6 text-center">
                <p class="text-base font-semibold text-slate-800">Anda belum ditugaskan ke properti kos mana pun.</p>
                <p class="mt-1 text-sm text-slate-600">Hubungi pemilik kos untuk penugasan properti.</p>
            </div>
        @else
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <h2 class="text-lg font-bold text-navy-900">Buat Laporan Baru</h2>
                <form method="POST" action="{{ route('staff.reports.store') }}" class="mt-4 space-y-4">
                    @csrf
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
                        <label for="subject" class="block text-sm font-semibold text-slate-800">Judul laporan</label>
                        <input id="subject" name="subject" type="text" maxlength="150" value="{{ old('subject') }}" placeholder="Contoh: Sabun pel & sapu habis / Lampu lorong mati" required class="mt-1 min-h-12 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900 placeholder:text-slate-400">
                        @error('subject')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="message" class="block text-sm font-semibold text-slate-800">Pesan</label>
                        <textarea id="message" name="message" rows="4" maxlength="5000" placeholder="Jelaskan kebutuhan atau kondisi kerusakan secara detail..." required class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400">{{ old('message') }}</textarea>
                        @error('message')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                    </div>

                    <button type="submit" class="inline-flex min-h-12 items-center gap-2 rounded-xl bg-blue-800 px-5 text-sm font-semibold text-white transition hover:bg-blue-900">
                        <x-ui-icon name="send" class="h-4 w-4" />
                        Kirim Laporan
                    </button>
                </form>
            </section>
        @endif

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-lg font-bold text-navy-900">Laporan yang Sudah Dikirim</h2>
            @if ($reports->isEmpty())
                <p class="mt-3 text-sm text-slate-600">Belum ada laporan yang dikirim.</p>
            @else
                <ul class="mt-4 divide-y divide-slate-200">
                    @foreach ($reports as $report)
                        <li class="py-4 first:pt-0 last:pb-0">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="font-semibold text-navy-900">{{ $report->subject }}</h3>
                                    @if ($report->owner_reply)
                                        <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-900">Sudah direspon</span>
                                    @else
                                        <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-900">Menunggu respon</span>
                                    @endif
                                </div>
                                <time class="text-xs text-slate-500" datetime="{{ $report->created_at->toIso8601String() }}">{{ $report->created_at->translatedFormat('d M Y, H:i') }}</time>
                            </div>
                            <p class="mt-0.5 text-xs font-medium text-slate-500">{{ $report->property->name }}</p>
                            <p class="mt-2 whitespace-pre-line break-words text-sm leading-6 text-slate-700">{{ $report->message }}</p>

                            @if ($report->owner_reply)
                                <div class="mt-3 rounded-xl border border-blue-200 bg-blue-50 p-3.5">
                                    <p class="text-xs font-semibold text-blue-800">
                                        Respon Pemilik ({{ $report->repliedBy?->name ?? 'Pemilik' }})
                                        @if ($report->replied_at) · {{ $report->replied_at->translatedFormat('d M Y, H:i') }} @endif
                                    </p>
                                    <p class="mt-1 whitespace-pre-line break-words text-sm leading-6 text-slate-800">{{ $report->owner_reply }}</p>
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>
                <div class="mt-4">{{ $reports->links() }}</div>
            @endif
        </section>
    </div>
@endsection
