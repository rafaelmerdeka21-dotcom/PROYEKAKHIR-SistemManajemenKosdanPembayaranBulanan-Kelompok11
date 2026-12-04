@extends('layouts.app', ['title' => 'Penghuni Terdaftar - KosKu'])

@section('content')
    <div class="mx-auto max-w-5xl space-y-6">
        <header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-sm font-semibold text-blue-700">Direktori Akun Penghuni</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-navy-900">Penghuni Terdaftar</h1>
                <p class="mt-1 text-sm text-slate-600">
                    Daftar seluruh calon penyewa dan penghuni yang sudah melakukan registrasi akun. Gunakan data ini saat memasukkan penghuni ke kamar.
                </p>
            </div>
            <div class="flex flex-wrap gap-2 text-xs font-semibold">
                <span class="rounded-full border border-slate-200 bg-white px-3 py-1.5 text-slate-700">
                    Total akun: {{ $totalCount }}
                </span>
                <span class="rounded-full border border-amber-200 bg-amber-50 px-3 py-1.5 text-amber-900">
                    Belum punya kamar: {{ $unlinkedCount }}
                </span>
            </div>
        </header>

        <form method="GET" action="{{ route('owner.residents.index') }}" class="flex flex-col gap-3 sm:flex-row sm:items-center">
            <div class="relative flex-1">
                <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-slate-400">
                    <x-ui-icon name="search" class="h-5 w-5" />
                </span>
                <input
                    type="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Cari nama, email, atau nomor WhatsApp..."
                    class="min-h-11 w-full rounded-xl border border-slate-300 bg-white pl-11 pr-4 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                >
            </div>
            <div class="flex items-center gap-2">
                <select name="filter" class="min-h-11 rounded-xl border border-slate-300 bg-white px-3 text-sm font-medium text-slate-800">
                    <option value="all" @selected($filter === 'all')>Semua status</option>
                    <option value="unlinked" @selected($filter === 'unlinked')>Belum punya kamar</option>
                    <option value="linked" @selected($filter === 'linked')>Sudah menghuni kamar</option>
                </select>
                <button type="submit" class="min-h-11 rounded-xl bg-navy-900 px-4 text-sm font-semibold text-white transition hover:bg-blue-900">
                    Cari
                </button>
            </div>
        </form>

        @if ($residents->isEmpty())
            <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center">
                <h2 class="text-lg font-semibold text-slate-800">Tidak ada data penghuni terdaftar</h2>
                <p class="mt-1 text-sm text-slate-600">Penghuni yang sudah mendaftar lewat halaman registrasi akan muncul di sini.</p>
            </div>
        @else
            <div class="space-y-3">
                @foreach ($residents as $resident)
                    @php
                        $tenancy = $resident->activeTenancy;
                        $whatsapp = $resident->whatsapp_number ?: $tenancy?->tenant?->whatsapp_number;
                    @endphp
                    <article class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-base font-bold text-navy-900">{{ $resident->name }}</h2>
                                @if ($tenancy)
                                    <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-900">
                                        Kamar {{ $tenancy->room->number }} · {{ $tenancy->room->property->name }}
                                    </span>
                                @else
                                    <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-900">
                                        Belum terhubung kamar
                                    </span>
                                @endif
                            </div>
                            <p class="text-sm text-slate-700">
                                <span class="font-medium">Email:</span> {{ $resident->email }}
                            </p>
                            <p class="text-sm text-slate-700">
                                <span class="font-medium">No. WhatsApp:</span> {{ $whatsapp ?: 'Belum diisi' }}
                            </p>
                            <p class="text-xs text-slate-500">
                                Terdaftar {{ $resident->created_at?->translatedFormat('d M Y, H:i') }}
                            </p>
                        </div>

                        <div class="flex shrink-0 flex-wrap items-center gap-2">
                            @if ($tenancy)
                                <a href="{{ route('tenancies.show', $tenancy) }}" class="inline-flex min-h-10 items-center justify-center rounded-xl border border-slate-300 px-4 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                                    Detail Hunian
                                </a>
                            @else
                                <a href="{{ route('rooms.index') }}" class="inline-flex min-h-10 items-center justify-center gap-1.5 rounded-xl bg-blue-700 px-4 text-sm font-semibold text-white transition hover:bg-blue-800">
                                    <x-ui-icon name="person_add" class="h-4 w-4" />
                                    Masukkan ke Kamar
                                </a>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>

            {{ $residents->links() }}
        @endif
    </div>
@endsection
