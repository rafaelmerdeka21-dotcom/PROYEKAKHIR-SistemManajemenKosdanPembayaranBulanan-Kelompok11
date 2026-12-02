@extends('layouts.app', ['title' => 'Laporan Penghuni - KosKu'])

@section('content')
    <div class="mx-auto max-w-5xl space-y-6">
        <header>
            <p class="text-sm font-semibold text-blue-700">Komunikasi Penghuni</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-navy-900">Laporan penghuni</h1>
            <p class="mt-2 text-base leading-6 text-slate-600">
                @if ($selectedProperty)
                    Pesan dan keluhan yang dikirim dari penghuni <span class="font-semibold text-slate-800">{{ $selectedProperty->name }}</span>.
                @else
                    Pesan dan keluhan yang dikirim dari akun penghuni kos Anda.
                @endif
            </p>
        </header>

        <x-property-switcher :properties="$properties" :selected-property="$selectedProperty" route="resident-reports.index" />

        @forelse ($reports as $report)
            <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-lg font-semibold text-navy-900">{{ $report->subject }}</h2>
                            @if ($report->owner_reply)
                                <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-900">Sudah direspon</span>
                            @else
                                <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-900">Menunggu respon</span>
                            @endif
                        </div>
                        <p class="mt-1 text-sm text-slate-600">
                            {{ $report->resident->name }} · Kamar {{ $report->tenancy->room->number }}
                            · {{ $report->tenancy->room->property->name }}
                        </p>
                    </div>
                    <time class="shrink-0 text-sm text-slate-500" datetime="{{ $report->created_at->toIso8601String() }}">
                        {{ $report->created_at->translatedFormat('d M Y, H:i') }}
                    </time>
                </div>

                <p class="mt-4 whitespace-pre-line break-words text-base leading-7 text-slate-700">{{ $report->message }}</p>

                @if ($report->owner_reply)
                    <div class="mt-4 rounded-xl border border-blue-200 bg-blue-50 p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs font-semibold text-blue-800">
                            <span>Respon Pemilik ({{ $report->repliedBy?->name ?? 'Pemilik' }})</span>
                            @if ($report->replied_at)
                                <time datetime="{{ $report->replied_at->toIso8601String() }}">{{ $report->replied_at->translatedFormat('d M Y, H:i') }}</time>
                            @endif
                        </div>
                        <p class="mt-1.5 whitespace-pre-line break-words text-sm leading-6 text-slate-800">{{ $report->owner_reply }}</p>
                    </div>
                @endif

                <form method="POST" action="{{ route('resident-reports.reply', $report) }}" class="mt-4 space-y-2.5 border-t border-slate-200 pt-4">
                    @csrf
                    <label for="reply-{{ $report->id }}" class="block text-sm font-semibold text-slate-800">
                        {{ $report->owner_reply ? 'Perbarui respon' : 'Tulis respon untuk penghuni' }}
                    </label>
                    <textarea
                        id="reply-{{ $report->id }}"
                        name="owner_reply"
                        rows="2"
                        maxlength="5000"
                        required
                        placeholder="Tulis tanggapan atau tindak lanjut untuk penghuni..."
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                    >{{ old('owner_reply', $report->owner_reply) }}</textarea>
                    <button type="submit" class="inline-flex min-h-10 items-center gap-1.5 rounded-lg bg-blue-800 px-4 text-sm font-semibold text-white transition hover:bg-blue-900">
                        <x-ui-icon name="send" class="h-4 w-4" />
                        {{ $report->owner_reply ? 'Perbarui respon' : 'Kirim respon' }}
                    </button>
                </form>
            </article>
        @empty
            <div class="rounded-xl border border-slate-200 bg-white p-8 text-center">
                <h2 class="text-lg font-semibold text-slate-800">Belum ada laporan</h2>
                <p class="mt-1 text-base text-slate-600">Laporan penghuni akan muncul di halaman ini.</p>
            </div>
        @endforelse

        {{ $reports->links() }}
    </div>
@endsection
