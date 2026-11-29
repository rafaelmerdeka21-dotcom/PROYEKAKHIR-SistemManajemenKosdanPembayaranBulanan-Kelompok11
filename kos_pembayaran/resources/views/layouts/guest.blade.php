@props(['title' => 'KosKu'])

<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="light dark">
        @include('components.theme-init')
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ?? 'KosKu' }}</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-slate-50 font-sans text-slate-800 antialiased">
        <div
            data-app-loader
            class="app-loader"
            role="status"
            aria-live="polite"
            aria-label="Memuat aplikasi KosKu"
            hidden
        >
            <div class="app-loader__content">
                <x-application-logo class="h-auto w-48" />
                <progress class="loading-spinner" aria-label="Memuat aplikasi KosKu"></progress>
                <p class="text-sm font-medium text-slate-600">Menyiapkan akses akun...</p>
            </div>
        </div>

        <main class="min-h-screen bg-slate-50 lg:grid lg:grid-cols-[1.05fr_0.95fr]">
            <aside class="relative hidden min-h-screen flex-col justify-between overflow-hidden bg-navy-900 px-10 py-12 text-white lg:flex xl:px-16">
                <a href="{{ route('login') }}" class="inline-flex w-fit items-center rounded-xl bg-white p-2 shadow-sm" aria-label="KosKu">
                    <x-application-logo class="h-20 w-40" />
                </a>

                <div class="relative z-10 max-w-xl">
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-blue-200">
                        {{ request()->routeIs('register') ? 'Portal Penghuni' : 'Ruang kerja KosKu' }}
                    </p>
                    <h2 class="mt-5 max-w-lg text-4xl font-semibold leading-tight tracking-tight xl:text-5xl">
                        {{ request()->routeIs('register') ? 'Informasi hunian Anda, tersusun dalam satu akun.' : 'Kelola kos dengan lebih banyak ruang untuk bernapas.' }}
                    </h2>
                    <p class="mt-5 max-w-md text-base leading-7 text-slate-300">
                        {{ request()->routeIs('register') ? 'Penghuni dapat langsung membuka dashboard setelah membuat akun. Informasi tagihan tampil saat akun terhubung dengan hunian.' : 'Pemilik dan petugas mengelola kamar, penghuni, dan tagihan dalam satu alur yang jelas.' }}
                    </p>

                    <ol class="mt-10 max-w-md divide-y divide-white/15 border-y border-white/15">
                        <li class="flex items-center gap-4 py-3.5">
                            <span class="font-mono text-xs text-blue-200">01</span>
                            <span class="text-sm font-medium text-slate-100">Lihat kondisi kamar sekilas</span>
                        </li>
                        <li class="flex items-center gap-4 py-3.5">
                            <span class="font-mono text-xs text-blue-200">02</span>
                            <span class="text-sm font-medium text-slate-100">Pantau tagihan tanpa mencari-cari</span>
                        </li>
                        <li class="flex items-center gap-4 py-3.5">
                            <span class="font-mono text-xs text-blue-200">03</span>
                            <span class="text-sm font-medium text-slate-100">Simpan riwayat hunian dengan rapi</span>
                        </li>
                    </ol>
                </div>

                <p class="text-xs font-medium tracking-wide text-slate-400">KOSKU · ADMINISTRASI KOS</p>
            </aside>

            <section class="flex min-h-screen items-center justify-center px-4 py-10 sm:px-6 lg:px-10">
                <div class="w-full max-w-md">
                    <div class="mb-8 flex items-center justify-between">
                        <a href="{{ route('home') }}" class="flex justify-center lg:hidden" aria-label="KosKu">
                            <x-application-logo class="h-16 w-32" />
                        </a>
                        <x-theme-toggle />
                    </div>

                    <div class="mb-5 text-center lg:text-left">
                        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-blue-700">Area akun</p>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
                        {{ $slot }}
                    </div>

                    <p class="mt-5 text-center text-xs leading-5 text-slate-500 lg:text-left">
                        @if (request()->routeIs('register'))
                            Akun ini khusus untuk Penghuni. Setelah mendaftar, Anda langsung masuk ke dashboard penghuni.
                        @else
                            Petugas masuk melalui akun undangan. Penghuni dapat mendaftar sendiri dan langsung membuka dashboard.
                        @endif
                    </p>
                </div>
            </section>
        </main>
        @include('components.flash-toast')
    </body>
</html>
