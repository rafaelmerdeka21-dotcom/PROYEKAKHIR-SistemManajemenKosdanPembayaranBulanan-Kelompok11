<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    @include('components.theme-init')
    <meta name="description"
        content="KosKu membantu pemilik, petugas, dan penghuni mengelola informasi kos dengan lebih rapi.">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>KosKu — Pengelolaan kos yang lebih rapi</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap"
        rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="relative min-h-screen bg-slate-50 font-sans text-slate-800 antialiased">
    <canvas data-kinetic-grid class="pointer-events-none fixed inset-0 z-0 h-full w-full" aria-hidden="true"></canvas>

    <div data-app-loader class="app-loader" role="status" aria-live="polite" aria-label="Memuat KosKu" hidden>
        <div class="app-loader__content">
            <x-application-logo class="h-auto w-44" />
            <progress class="loading-spinner" aria-label="Memuat KosKu"></progress>
            <p class="text-sm font-medium text-slate-600">Menyiapkan informasi KosKu...</p>
        </div>
    </div>

    <a class="skip-link" href="#main-content">Lewati ke konten utama</a>

    <header class="relative z-10 border-b border-slate-200 bg-white/95 backdrop-blur">
        <nav aria-label="Navigasi atas"
            class="mx-auto flex min-h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" aria-label="KosKu, beranda">
                <x-application-logo class="h-11 w-36" />
            </a>

            <div class="flex items-center gap-2">
                <x-theme-toggle />
                @auth
                    <a href="{{ auth()->user()->isResident() ? route('resident.account') : route('dashboard') }}"
                        class="inline-flex min-h-11 items-center justify-center rounded-xl bg-blue-700 px-4 text-sm font-semibold text-white transition hover:bg-blue-800">Dashboard</a>
                @else
                    <a href="{{ route('login') }}"
                        class="hidden min-h-11 items-center justify-center rounded-xl px-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 sm:inline-flex">Masuk</a>
                    <a href="{{ route('register') }}"
                        class="inline-flex min-h-11 items-center justify-center rounded-xl bg-blue-700 px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-800">Daftar
                        penghuni</a>
                @endauth
            </div>
        </nav>
    </header>

    {{-- Floating Tubelight Navbar --}}
    <nav
        aria-label="Navigasi halaman"
        x-data="{
            activeTab: 'Beranda',
            sections: [
                { name: 'Beranda', id: 'main-content' },
                { name: 'Fitur', id: 'fitur' },
                { name: 'Untuk siapa', id: 'peran' },
                { name: 'Pertanyaan', id: 'pertanyaan' }
            ],
            updateActiveOnScroll() {
                const scrollY = window.scrollY + 180;
                let current = 'Beranda';
                for (const sec of this.sections) {
                    const el = document.getElementById(sec.id);
                    if (el && el.offsetTop <= scrollY) {
                        current = sec.name;
                    }
                }
                this.activeTab = current;
            }
        }"
        @scroll.window.throttle.100ms="updateActiveOnScroll()"
        class="pointer-events-none fixed bottom-0 left-1/2 z-50 mb-5 -translate-x-1/2 sm:bottom-auto sm:top-0 sm:mb-0 sm:pt-3.5"
    >
        <div class="tubelight-pill pointer-events-auto flex items-center gap-1 rounded-full border border-slate-200/80 bg-white/80 p-1 shadow-lg shadow-slate-900/10 backdrop-blur-lg sm:gap-2">
            @php
                $tubelightItems = [
                    ['name' => 'Beranda', 'url' => '#main-content', 'icon' => 'home'],
                    ['name' => 'Fitur', 'url' => '#fitur', 'icon' => 'grid_view'],
                    ['name' => 'Untuk siapa', 'url' => '#peran', 'icon' => 'group'],
                    ['name' => 'Pertanyaan', 'url' => '#pertanyaan', 'icon' => 'help'],
                ];
            @endphp
            @foreach ($tubelightItems as $item)
                <a
                    href="{{ $item['url'] }}"
                    @click="activeTab = '{{ $item['name'] }}'"
                    :class="activeTab === '{{ $item['name'] }}' ? 'tubelight-item--active text-blue-700' : 'text-slate-700 hover:text-blue-700'"
                    class="relative cursor-pointer rounded-full px-4 py-2 text-sm font-semibold transition-colors sm:px-5"
                    aria-label="{{ $item['name'] }}"
                >
                    <span class="hidden whitespace-nowrap md:inline">{{ $item['name'] }}</span>
                    <span class="flex items-center justify-center md:hidden">
                        <span class="material-symbols-outlined text-[19px]" aria-hidden="true">{{ $item['icon'] }}</span>
                    </span>

                    <span
                        x-show="activeTab === '{{ $item['name'] }}'"
                        x-transition.opacity.duration.200ms
                        class="tubelight-lamp pointer-events-none absolute inset-0 -z-10 w-full rounded-full"
                        aria-hidden="true"
                    >
                        <span class="tubelight-lamp__bar">
                            <span class="tubelight-lamp__glow-lg"></span>
                            <span class="tubelight-lamp__glow-md"></span>
                            <span class="tubelight-lamp__glow-sm"></span>
                        </span>
                    </span>
                </a>
            @endforeach
        </div>
    </nav>

    <main id="main-content" tabindex="-1" class="relative z-10">
        <section class="relative isolate overflow-hidden">
            <div
                class="mx-auto grid max-w-7xl gap-12 px-4 pb-16 pt-16 sm:px-6 sm:pb-20 sm:pt-20 lg:grid-cols-[1.05fr_0.95fr] lg:items-center lg:px-8 lg:pb-24 lg:pt-24">
                <div class="max-w-2xl">
                    <p
                        class="inline-flex items-center gap-2 rounded-full border border-blue-200 bg-white px-3 py-1.5 text-sm font-semibold text-blue-800 shadow-sm">
                        <span class="material-symbols-outlined text-lg" aria-hidden="true">home_work</span>
                        Satu ruang kerja untuk urusan kos
                    </p>
                    <h1 data-scramble
                        class="mt-6 text-4xl font-bold tracking-tight text-navy-900 sm:text-5xl lg:text-6xl">Urus kos, lebih teratur.</h1>
                    <p data-scramble class="mt-5 max-w-xl text-lg leading-8 text-slate-600">
                        Pantau kamar, pembayaran, dan laporan penghuni tanpa berpindah-pindah catatan. Pemilik, petugas,
                        dan penghuni mendapat akses yang sesuai perannya.
                    </p>

                    <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                        @auth
                            <a href="{{ auth()->user()->isResident() ? route('resident.account') : route('dashboard') }}"
                                class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-blue-700 px-5 text-base font-semibold text-white shadow-sm transition hover:bg-blue-800">
                                Buka dashboard
                                <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>
                            </a>
                        @else
                            <a href="{{ route('register') }}"
                                class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-blue-700 px-5 text-base font-semibold text-white shadow-sm transition hover:bg-blue-800">
                                Daftar sebagai penghuni
                                <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>
                            </a>
                            <a href="{{ route('login') }}"
                                class="inline-flex min-h-12 items-center justify-center rounded-xl border border-slate-300 bg-white px-5 text-base font-semibold text-slate-800 transition hover:bg-slate-50">Masuk
                                ke akun</a>
                        @endauth
                    </div>
                </div>

                <aside aria-label="Pengumuman KosKu" class="relative mx-auto w-full max-w-xl">
                    <div aria-hidden="true" class="absolute -inset-4 -z-10 rounded-[2rem] bg-blue-200/60 blur-2xl">
                    </div>
                    <article data-reveal-card
                        class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-xl shadow-slate-900/10">
                        <figure class="relative overflow-hidden border-b border-slate-100 bg-slate-900">
                            <img src="{{ asset('images/kosku-hero.jpg') }}"
                                alt="Tampak depan bangunan KosKu yang bersih, modern, dan aman"
                                width="1024"
                                height="576"
                                fetchpriority="high"
                                decoding="async"
                                class="h-52 w-full object-cover object-center sm:h-60">
                            <div aria-hidden="true"
                                class="pointer-events-none absolute inset-0 bg-gradient-to-t from-slate-950/65 via-slate-950/15 to-transparent">
                            </div>
                            <figcaption
                                class="absolute inset-x-4 bottom-3 flex items-center justify-between gap-2 text-xs font-semibold text-white">
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-950/65 px-3 py-1 backdrop-blur-sm">
                                    <span class="material-symbols-outlined text-sm text-amber-300" aria-hidden="true">apartment</span>
                                    KosKu — Nyaman, Aman, Terjangkau
                                </span>
                            </figcaption>
                        </figure>
                        <div class="flex items-start justify-between gap-4 border-b border-slate-100 p-5 sm:px-7 sm:py-5">
                            <div>
                                <p class="text-sm font-semibold uppercase tracking-[0.12em] text-blue-700">Pengumuman
                                    KosKu</p>
                                <h2 class="mt-1.5 text-xl font-bold tracking-tight text-navy-900 sm:text-2xl">Urusan penting, satu
                                    tempat</h2>
                            </div>
                            <span class="material-symbols-outlined rounded-2xl bg-blue-50 p-3 text-3xl text-blue-700"
                                aria-hidden="true">campaign</span>
                        </div>
                        <div class="space-y-4 p-5 sm:p-7">
                            <div class="flex gap-4 rounded-2xl bg-slate-50 p-4">
                                <span class="material-symbols-outlined mt-0.5 text-2xl text-blue-700"
                                    aria-hidden="true">payments</span>
                                <div>
                                    <h3 class="font-semibold text-slate-900">Pembayaran lebih jelas</h3>
                                    <p class="mt-1 text-sm leading-6 text-slate-600">Penghuni mengirim bukti pembayaran,
                                        lalu pemilik memeriksa dan memperbarui statusnya.</p>
                                </div>
                            </div>
                            <div class="flex gap-4 rounded-2xl bg-slate-50 p-4">
                                <span class="material-symbols-outlined mt-0.5 text-2xl text-blue-700"
                                    aria-hidden="true">support_agent</span>
                                <div>
                                    <h3 class="font-semibold text-slate-900">Laporan penghuni tercatat</h3>
                                    <p class="mt-1 text-sm leading-6 text-slate-600">Sampaikan kendala dari dashboard;
                                        pemilik dapat meninjau laporan di ruang kerjanya.</p>
                                </div>
                            </div>
                            <div class="flex items-center justify-between gap-3 border-t border-slate-100 pt-4">
                                <p class="text-sm text-slate-600">Baru di KosKu? Buat akun penghuni dalam beberapa
                                    langkah</p>
                            </div>
                        </div>
                    </article>
                </aside>
            </div>
        </section>

        <section id="fitur" class="landing-glass-band border-y border-slate-200/80 py-16 sm:py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="max-w-2xl">
                    <p class="text-sm font-semibold uppercase tracking-[0.14em] text-blue-700">Lebih mudah ditelusuri
                    </p>
                    <h2 data-scramble class="mt-3 text-3xl font-bold tracking-tight text-navy-900 sm:text-4xl">Semua
                        informasi penting tetap dekat.</h2>
                    <p class="mt-4 text-base leading-7 text-slate-600">Tampilan ringkas membantu setiap orang menemukan
                        hal yang dibutuhkan tanpa membuka menu yang tidak relevan.</p>
                </div>

                <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <article data-reveal-card
                        class="rounded-2xl border border-slate-200 bg-slate-50 p-6 shadow-sm transition hover:-translate-y-1 hover:shadow-md">
                        <span class="material-symbols-outlined rounded-xl bg-blue-50 p-3 text-2xl text-blue-700"
                            aria-hidden="true">meeting_room</span>
                        <h3 class="mt-5 text-lg font-bold text-slate-900">Kamar mudah dicari</h3>
                        <p class="mt-2 text-sm leading-6 text-slate-600">Cari nama penghuni atau nomor kamar dan lihat
                            status kamar dari dashboard.</p>
                    </article>
                    <article data-reveal-card
                        class="rounded-2xl border border-slate-200 bg-slate-50 p-6 shadow-sm transition hover:-translate-y-1 hover:shadow-md">
                        <span class="material-symbols-outlined rounded-xl bg-emerald-50 p-3 text-2xl text-emerald-700"
                            aria-hidden="true">task_alt</span>
                        <h3 class="mt-5 text-lg font-bold text-slate-900">Pembayaran terpantau</h3>
                        <p class="mt-2 text-sm leading-6 text-slate-600">Lihat tagihan, bukti transfer, dan status
                            konfirmasi dalam satu alur.</p>
                    </article>
                    <article data-reveal-card
                        class="rounded-2xl border border-slate-200 bg-slate-50 p-6 shadow-sm transition hover:-translate-y-1 hover:shadow-md">
                        <span class="material-symbols-outlined rounded-xl bg-violet-50 p-3 text-2xl text-violet-700"
                            aria-hidden="true">forum</span>
                        <h3 class="mt-5 text-lg font-bold text-slate-900">Komunikasi tercatat</h3>
                        <p class="mt-2 text-sm leading-6 text-slate-600">Penghuni dapat mengirim laporan, sementara
                            pengelola meninjaunya sesuai hak akses.</p>
                    </article>
                </div>
            </div>
        </section>

        <section id="peran" class="py-16 sm:py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="mx-auto max-w-2xl text-center">
                    <p class="text-sm font-semibold uppercase tracking-[0.14em] text-blue-700">Akses yang sesuai</p>
                    <h2 data-scramble class="mt-3 text-3xl font-bold tracking-tight text-navy-900 sm:text-4xl">Setiap
                        peran punya ruangnya.</h2>
                    <p class="mt-4 text-base leading-7 text-slate-600">Menu menyesuaikan akun, sehingga informasi dan
                        tindakan tetap berada pada orang yang tepat.</p>
                </div>

                <div class="mt-10 grid gap-4 md:grid-cols-3">
                    <article data-reveal-card class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                        <p class="text-sm font-semibold text-blue-700">Pemilik</p>
                        <h3 class="mt-2 text-xl font-bold text-navy-900">Kelola operasional</h3>
                        <p class="mt-3 text-sm leading-6 text-slate-600">Pantau kamar, tagihan, laporan keuangan,
                            laporan penghuni, dan akses petugas.</p>
                    </article>
                    <article data-reveal-card class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                        <p class="text-sm font-semibold text-emerald-700">Petugas</p>
                        <h3 class="mt-2 text-xl font-bold text-navy-900">Bantu pekerjaan harian</h3>
                        <p class="mt-3 text-sm leading-6 text-slate-600">Masuk melalui undangan pemilik dan akses
                            informasi sesuai properti yang ditugaskan.</p>
                    </article>
                    <article data-reveal-card class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                        <p class="text-sm font-semibold text-violet-700">Penghuni</p>
                        <h3 class="mt-2 text-xl font-bold text-navy-900">Akses mandiri</h3>
                        <p class="mt-3 text-sm leading-6 text-slate-600">Daftar sendiri untuk membuka dashboard
                            penghuni, melihat tagihan, dan mengirim laporan.</p>
                    </article>
                </div>
            </div>
        </section>

        <section id="pertanyaan" class="landing-glass-band border-t border-slate-200/80 py-16 sm:py-20">
            <div class="mx-auto max-w-3xl px-4 sm:px-6">
                <div class="mb-8 text-center">
                    <p class="text-sm font-semibold uppercase tracking-[0.14em] text-blue-700">Informasi singkat</p>
                    <h2 data-scramble class="mt-3 text-3xl font-bold tracking-tight text-navy-900">Pertanyaan yang
                        sering muncul.</h2>
                </div>
                <div class="space-y-3">
                    <details class="group rounded-xl border border-slate-200 bg-slate-50 p-4 open:bg-white">
                        <summary
                            class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-3 font-semibold text-slate-900">
                            Bagaimana penghuni mulai menggunakan KosKu?
                            <span class="material-symbols-outlined text-slate-500 transition group-open:rotate-180"
                                aria-hidden="true">expand_more</span>
                        </summary>
                        <p class="pt-2 text-sm leading-6 text-slate-600">Daftar sebagai penghuni. Dashboard dapat dibuka
                            setelah akun dibuat; detail tagihan tersedia jika akun sudah terhubung ke hunian.</p>
                    </details>
                    <details class="group rounded-xl border border-slate-200 bg-slate-50 p-4 open:bg-white">
                        <summary
                            class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-3 font-semibold text-slate-900">
                            Apakah petugas bisa membuat akun sendiri?
                            <span class="material-symbols-outlined text-slate-500 transition group-open:rotate-180"
                                aria-hidden="true">expand_more</span>
                        </summary>
                        <p class="pt-2 text-sm leading-6 text-slate-600">Akun petugas dibuat melalui undangan pemilik
                            agar aksesnya dapat diberikan sesuai kebutuhan.</p>
                    </details>
                    <details class="group rounded-xl border border-slate-200 bg-slate-50 p-4 open:bg-white">
                        <summary
                            class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-3 font-semibold text-slate-900">
                            Bagaimana pembayaran dinyatakan lunas?
                            <span class="material-symbols-outlined text-slate-500 transition group-open:rotate-180"
                                aria-hidden="true">expand_more</span>
                        </summary>
                        <p class="pt-2 text-sm leading-6 text-slate-600">Penghuni mengirim bukti pembayaran. Pemilik
                            memeriksa bukti lalu mengonfirmasi pembayaran dari akun pengelola.</p>
                    </details>
                </div>
            </div>
        </section>
    </main>

    <footer class="relative z-10 border-t border-slate-800 bg-slate-900 text-slate-300">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8">

                <!-- Brand & Ringkasan Sistem -->
                <div class="md:col-span-2">
                    <div class="flex items-center gap-2.5 mb-3">
                        <x-brand-lockup inverse />
                        <span class="text-lg font-semibold text-white">Manajemen Kos &amp; Tagihan</span>
                    </div>
                    <p class="text-sm text-slate-400 max-w-md leading-relaxed">
                        Sistem pencatatan data penghuni, status ketersediaan kamar, tagihan sewa bulanan, serta riwayat
                        pembayaran kos secara terstruktur.
                    </p>
                </div>

                <!-- Menu Utama -->
                <nav aria-label="Tautan footer">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-white mb-3">Menu Sistem</h3>
                    <ul class="space-y-2 text-sm">
                        <li><a href="#dashboard" class="hover:text-emerald-400 transition-colors">Dashboard</a></li>
                        <li><a href="#kamar" class="hover:text-emerald-400 transition-colors">Data Kamar</a></li>
                        <li><a href="#penghuni" class="hover:text-emerald-400 transition-colors">Penghuni</a></li>
                        <li><a href="#tagihan" class="hover:text-emerald-400 transition-colors">Tagihan &amp;
                                Pembayaran</a></li>
                    </ul>
                </nav>

                <!-- Informasi Pengelola -->
                <div>
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-white mb-3">Pengelola &amp; Bantuan
                    </h3>
                    <ul class="space-y-2 text-sm text-slate-400">
                        <li>Admin / Pengelola Kos</li>
                        <li>WhatsApp: <span class="text-slate-200">+62 812-3456-7890</span></li>
                        <li>Jam Layanan: <span class="text-slate-200">08.00 – 21.00 WIB</span></li>
                        <li>Jatuh Tempo: <span class="text-slate-200">Setiap Hari Ke 1–5</span></li>
                    </ul>
                </div>

            </div>

            <!-- Baris Bawah -->
            <div
                class="mt-8 pt-6 border-t border-slate-800 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-500">
                <p>© {{ now()->year }} KosKu. Seluruh hak cipta dilindungi.</p>
                <div class="flex items-center gap-4">
                    <a href="#aturan-kos" class="hover:text-slate-300 transition-colors">Aturan Kos</a>
                    <a href="#kebijakan-bayar" class="hover:text-slate-300 transition-colors">Ketentuan Pembayaran</a>
                </div>
            </div>
        </div>
    </footer>
    @include('components.flash-toast')
</body>

</html>