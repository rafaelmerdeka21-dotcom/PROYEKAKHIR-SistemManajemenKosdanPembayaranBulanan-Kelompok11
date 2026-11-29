@extends('layouts.app', ['title' => 'Akun Petugas - KosKu'])

@section('content')
    <div class="mx-auto max-w-2xl space-y-5">
        <header>
            <p class="text-sm font-semibold text-blue-700">Akun</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-navy-900">Akun petugas</h1>
            <p class="mt-2 text-base leading-6 text-slate-600">Informasi akun yang digunakan untuk mencatat pembayaran tunai pada properti yang ditugaskan.</p>
        </header>

        <section class="rounded-xl border border-slate-200 bg-white p-5 sm:p-6" aria-labelledby="account-info-heading">
            <h2 id="account-info-heading" class="text-lg font-semibold text-navy-900">Informasi akun</h2>
            <dl class="mt-4 divide-y divide-slate-200">
                <div class="grid gap-1 py-3 sm:grid-cols-[10rem_1fr] sm:gap-4">
                    <dt class="text-sm font-medium text-slate-600">Nama</dt>
                    <dd class="text-base text-slate-800">{{ Auth::user()->name }}</dd>
                </div>
                <div class="grid gap-1 py-3 sm:grid-cols-[10rem_1fr] sm:gap-4">
                    <dt class="text-sm font-medium text-slate-600">Email</dt>
                    <dd class="break-all text-base text-slate-800">{{ Auth::user()->email }}</dd>
                </div>
                <div class="grid gap-1 py-3 sm:grid-cols-[10rem_1fr] sm:gap-4">
                    <dt class="text-sm font-medium text-slate-600">Peran</dt>
                    <dd class="text-base text-slate-800">Petugas kos</dd>
                </div>
                <div class="grid gap-1 py-3 sm:grid-cols-[10rem_1fr] sm:gap-4">
                    <dt class="text-sm font-medium text-slate-600">Properti ditugaskan</dt>
                    <dd class="text-base text-slate-800">{{ Auth::user()->assignedProperties()->pluck('name')->join(', ') }}</dd>
                </div>
            </dl>
        </section>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="inline-flex min-h-12 items-center justify-center rounded-lg border border-red-700 px-5 text-base font-semibold text-red-700 transition hover:bg-red-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-700">
                Keluar dari akun
            </button>
        </form>
    </div>
@endsection
