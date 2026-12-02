@extends('layouts.app', ['title' => 'Laporan Kebersihan - KosKu'])

@section('content')
    <div class="mx-auto max-w-5xl space-y-6">
        <header>
            <p class="text-sm font-semibold text-blue-700">Monitoring Petugas</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-navy-900">Laporan Kebersihan</h1>
            <p class="mt-2 text-base leading-6 text-slate-600">
                @if ($selectedProperty)
                    Bukti pembersihan mingguan yang dikirim petugas untuk <span class="font-semibold text-slate-800">{{ $selectedProperty->name }}</span>.
                @else
                    Bukti pembersihan mingguan yang dikirim oleh petugas kos Anda.
                @endif
            </p>
        </header>

        <x-property-switcher :properties="$properties" :selected-property="$selectedProperty" route="owner.cleaning.index" />

        @forelse ($reports as $report)
            <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div class="min-w-0 space-y-1">
                        <h2 class="text-lg font-semibold text-navy-900">{{ $report->area ?: 'Pembersihan Area Kos' }}</h2>
                        <p class="text-sm text-slate-600">
                            Petugas: <span class="font-semibold text-slate-800">{{ $report->staff->name }}</span>
                            · {{ $report->property->name }}
                            · Tanggal: {{ $report->cleaned_at->translatedFormat('d M Y') }}
                        </p>
                        @if ($report->notes)
                            <p class="pt-2 whitespace-pre-line break-words text-sm leading-6 text-slate-700">{{ $report->notes }}</p>
                        @endif
                    </div>
                    <a href="{{ route('cleaning.photo.show', $report) }}" target="_blank" rel="noopener" class="inline-flex min-h-10 shrink-0 items-center justify-center gap-1.5 rounded-lg border border-blue-700 px-3.5 py-2 text-sm font-semibold text-blue-800 hover:bg-blue-50">
                        <x-ui-icon name="photo" class="h-4 w-4" />
                        Lihat Bukti Foto
                    </a>
                </div>
            </article>
        @empty
            <div class="rounded-xl border border-slate-200 bg-white p-8 text-center">
                <h2 class="text-lg font-semibold text-slate-800">Belum ada laporan kebersihan</h2>
                <p class="mt-1 text-base text-slate-600">Bukti pembersihan mingguan dari petugas akan muncul di halaman ini.</p>
            </div>
        @endforelse

        {{ $reports->links() }}
    </div>
@endsection
