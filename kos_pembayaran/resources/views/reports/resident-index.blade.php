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
                        <h2 class="text-lg font-semibold text-navy-900">{{ $report->subject }}</h2>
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
