@php
    $sectionTitles = [
        'dashboard' => 'Dashboard penghuni',
        'tagihan' => 'Tagihan kamar',
        'pembayaran' => 'Pembayaran',
        'laporan' => 'Laporan kepada pemilik',
        'profil' => 'Profil akun',
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="light dark">
    @include('components.theme-init')
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $sectionTitles[$activeSection] }} · KosKu</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-800 antialiased">
    <div data-app-loader class="app-loader" role="status" aria-live="polite" aria-label="Memuat dashboard penghuni" hidden>
        <div class="app-loader__content">
            <x-brand-lockup />
            <progress class="loading-spinner" aria-label="Memuat dashboard penghuni"></progress>
            <p class="text-sm font-medium text-slate-600">Menyiapkan dashboard penghuni...</p>
        </div>
    </div>

    <div data-dashboard-shell class="dashboard-shell min-h-screen">
        @include('resident.partials.navigation')

        <main class="dashboard-canvas min-h-screen min-w-0 px-4 pb-28 pt-24 sm:px-6 lg:px-8 lg:pb-12 lg:pt-8">
            <div class="mx-auto w-full max-w-7xl space-y-6">
                @php
                    $sectionDescriptions = [
                        'tagihan' => 'Tagihan dan rincian sewa akan muncul setelah akun Anda terhubung ke hunian.',
                        'pembayaran' => 'Rekening tujuan dan formulir bukti pembayaran tersedia setelah akun terhubung ke hunian.',
                        'laporan' => 'Form laporan akan tersedia setelah akun Anda terhubung agar pesan sampai ke pemilik yang tepat.',
                        'profil' => 'Periksa informasi akun yang digunakan untuk masuk ke KosKu.',
                    ];
                @endphp
                <header id="resident-dashboard" tabindex="-1" data-reveal-card class="scroll-mt-24 overflow-hidden rounded-[1.75rem] bg-gradient-to-br from-navy-900 via-blue-900 to-blue-700 p-6 text-white shadow-xl shadow-blue-950/15 sm:p-8 lg:p-10">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <x-brand-lockup :inverse="true" />
                        <span class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-2 text-sm font-semibold text-blue-50">
                            <x-ui-icon name="home_work" class="h-4 w-4" />
                            Belum terhubung ke hunian
                        </span>
                    </div>
                    <div class="mt-8 max-w-3xl">
                        <p class="text-sm font-bold uppercase tracking-[0.16em] text-blue-200">{{ $sectionTitles[$activeSection] }}</p>
                        <h1 data-scramble class="mt-3 text-3xl font-extrabold tracking-tight sm:text-4xl lg:text-5xl">{{ $activeSection === 'dashboard' ? 'Semua urusan kos, satu dashboard' : $sectionTitles[$activeSection] }}</h1>
                        <p class="mt-4 max-w-2xl text-base leading-7 text-blue-50 sm:text-lg">
                            @if ($activeSection === 'dashboard')
                                Selamat datang, {{ $resident->name }}. Akun Anda sudah aktif. Setelah pemilik menghubungkan akun ini ke hunian, tagihan, pembayaran, dan laporan akan tersedia di sini.
                            @else
                                {{ $sectionDescriptions[$activeSection] }}
                            @endif
                        </p>
                        <p class="mt-2 text-sm text-blue-100">{{ $resident->email }}</p>
                    </div>
                    @if ($activeSection === 'dashboard')
                        <a href="{{ route('resident.section', ['section' => 'tagihan']) }}" class="mt-7 inline-flex min-h-11 items-center gap-2 rounded-xl bg-white px-5 text-sm font-bold text-blue-900 shadow-sm transition hover:bg-blue-50">
                            Lihat tagihan
                            <x-ui-icon name="chevron_right" class="h-4 w-4" />
                        </a>
                    @endif
                </header>

                @if ($activeSection === 'dashboard')
                <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan penghuni">
                    <article data-reveal-card class="rounded-2xl border border-slate-200 bg-white p-5 shadow-lg shadow-slate-900/5">
                        <span class="grid h-11 w-11 place-items-center rounded-xl bg-blue-50 text-blue-700"><x-ui-icon name="home_work" class="h-5 w-5" /></span>
                        <h2 class="mt-4 text-sm font-semibold text-slate-600">Status hunian</h2>
                        <p class="mt-1 text-lg font-bold text-amber-900">Belum terhubung</p>
                    </article>
                    <article data-reveal-card class="rounded-2xl border border-slate-200 bg-white p-5 shadow-lg shadow-slate-900/5">
                        <span class="grid h-11 w-11 place-items-center rounded-xl bg-indigo-50 text-indigo-700"><x-ui-icon name="request_quote" class="h-5 w-5" /></span>
                        <h2 class="mt-4 text-sm font-semibold text-slate-600">Tagihan bulan ini</h2>
                        <p class="mt-1 text-lg font-bold text-slate-800">Belum tersedia</p>
                    </article>
                    <article data-reveal-card class="rounded-2xl border border-slate-200 bg-white p-5 shadow-lg shadow-slate-900/5">
                        <span class="grid h-11 w-11 place-items-center rounded-xl bg-emerald-50 text-emerald-700"><x-ui-icon name="payments" class="h-5 w-5" /></span>
                        <h2 class="mt-4 text-sm font-semibold text-slate-600">Pembayaran</h2>
                        <p class="mt-1 text-lg font-bold text-slate-800">Belum tersedia</p>
                    </article>
                    <article data-reveal-card class="rounded-2xl border border-slate-200 bg-white p-5 shadow-lg shadow-slate-900/5">
                        <span class="grid h-11 w-11 place-items-center rounded-xl bg-violet-50 text-violet-700"><x-ui-icon name="campaign" class="h-5 w-5" /></span>
                        <h2 class="mt-4 text-sm font-semibold text-slate-600">Laporan ke pemilik</h2>
                        <p class="mt-1 text-lg font-bold text-slate-800">Siap setelah terhubung</p>
                    </article>
                </section>

                <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Fitur dashboard penghuni">
                    <a data-reveal-card href="{{ route('resident.section', ['section' => 'tagihan']) }}" class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-md shadow-slate-900/5 transition hover:shadow-xl">
                        <x-ui-icon name="request_quote" class="h-6 w-6 text-blue-700" />
                        <h2 class="mt-4 font-bold text-navy-900">Tagihan kamar</h2>
                        <p class="mt-2 text-sm leading-6 text-slate-600">Lihat nominal, rincian, dan tanggal jatuh tempo.</p>
                        <span class="mt-4 inline-flex items-center gap-1 text-sm font-bold text-blue-800">Lihat detail <x-ui-icon name="chevron_right" class="h-4 w-4" /></span>
                    </a>
                    <a data-reveal-card href="{{ route('resident.section', ['section' => 'pembayaran']) }}" class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-md shadow-slate-900/5 transition hover:shadow-xl">
                        <x-ui-icon name="payments" class="h-6 w-6 text-emerald-700" />
                        <h2 class="mt-4 font-bold text-navy-900">Pembayaran</h2>
                        <p class="mt-2 text-sm leading-6 text-slate-600">Kirim bukti transfer dan pantau konfirmasi pemilik.</p>
                        <span class="mt-4 inline-flex items-center gap-1 text-sm font-bold text-blue-800">Lihat detail <x-ui-icon name="chevron_right" class="h-4 w-4" /></span>
                    </a>
                    <a data-reveal-card href="{{ route('resident.section', ['section' => 'laporan']) }}" class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-md shadow-slate-900/5 transition hover:shadow-xl">
                        <x-ui-icon name="campaign" class="h-6 w-6 text-violet-700" />
                        <h2 class="mt-4 font-bold text-navy-900">Lapor kendala</h2>
                        <p class="mt-2 text-sm leading-6 text-slate-600">Sampaikan masalah kamar langsung kepada pemilik.</p>
                        <span class="mt-4 inline-flex items-center gap-1 text-sm font-bold text-blue-800">Lihat detail <x-ui-icon name="chevron_right" class="h-4 w-4" /></span>
                    </a>
                    <a data-reveal-card href="{{ route('resident.section', ['section' => 'profil']) }}" class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-md shadow-slate-900/5 transition hover:shadow-xl">
                        <x-ui-icon name="account_circle" class="h-6 w-6 text-slate-600" />
                        <h2 class="mt-4 font-bold text-navy-900">Akun Anda</h2>
                        <p class="mt-2 text-sm leading-6 text-slate-600">Periksa profil akun yang digunakan untuk masuk.</p>
                        <span class="mt-4 inline-flex items-center gap-1 text-sm font-bold text-blue-800">Lihat profil <x-ui-icon name="chevron_right" class="h-4 w-4" /></span>
                    </a>
                </section>
                @endif

                @if ($activeSection === 'tagihan')
                <section id="resident-invoices" tabindex="-1" data-reveal-card class="scroll-mt-24 rounded-2xl border border-slate-200 bg-white p-6 shadow-lg shadow-slate-900/5 sm:p-8" aria-labelledby="resident-invoices-heading">
                    <div class="flex items-start gap-4">
                        <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-blue-50 text-blue-700"><x-ui-icon name="request_quote" class="h-6 w-6" /></span>
                        <div>
                            <h2 id="resident-invoices-heading" class="text-xl font-bold text-navy-900">Tagihan bulanan</h2>
                            <p class="mt-2 max-w-3xl text-base leading-7 text-slate-600">Belum ada data hunian yang ditautkan ke akun ini. Tagihan dan rincian sewa akan muncul di sini setelah pemilik kos menghubungkan akun Anda ke kamar.</p>
                        </div>
                    </div>
                </section>
                @endif

                @if ($activeSection === 'pembayaran')
                <section id="resident-payments" tabindex="-1" data-reveal-card class="scroll-mt-24 rounded-2xl border border-slate-200 bg-white p-6 shadow-lg shadow-slate-900/5 sm:p-8" aria-labelledby="resident-payments-heading">
                    <div class="flex items-start gap-4">
                        <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-emerald-50 text-emerald-700"><x-ui-icon name="payments" class="h-6 w-6" /></span>
                        <div>
                            <h2 id="resident-payments-heading" class="text-xl font-bold text-navy-900">Pembayaran dan bukti transfer</h2>
                            <p class="mt-2 max-w-3xl text-base leading-7 text-slate-600">Setelah terhubung ke hunian, Anda dapat melihat rekening tujuan, mengirim bukti pembayaran, dan memantau status validasi dari pemilik.</p>
                        </div>
                    </div>
                </section>
                @endif

                @if ($activeSection === 'laporan')
                <section id="resident-reports" tabindex="-1" data-reveal-card class="scroll-mt-24 rounded-2xl border border-slate-200 bg-white p-6 shadow-lg shadow-slate-900/5 sm:p-8" aria-labelledby="resident-reports-heading">
                    <div class="flex items-start gap-4">
                        <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-violet-50 text-violet-700"><x-ui-icon name="campaign" class="h-6 w-6" /></span>
                        <div>
                            <h2 id="resident-reports-heading" class="text-xl font-bold text-navy-900">Laporan kepada pemilik</h2>
                            <p class="mt-2 max-w-3xl text-base leading-7 text-slate-600">Form laporan tersedia setelah akun terhubung agar pesan Anda masuk ke pemilik dan tercatat pada hunian yang benar.</p>
                        </div>
                    </div>
                </section>
                @endif

                @if ($activeSection === 'profil')
                <section id="resident-profile" tabindex="-1" data-reveal-card class="scroll-mt-24 rounded-2xl border border-slate-200 bg-white p-6 shadow-lg shadow-slate-900/5 sm:p-8" aria-labelledby="resident-profile-heading">
                    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-4">
                        <div>
                            <h2 id="resident-profile-heading" class="text-xl font-bold text-navy-900">Kelola Profil Penghuni</h2>
                            <p class="mt-1 text-sm text-slate-600">Lengkapi nama, email, dan nomor WhatsApp aktif Anda agar pemilik mudah menghubungkan akun ke kamar.</p>
                        </div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-slate-300 px-4 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                                <x-ui-icon name="logout" class="h-4 w-4" />
                                Keluar
                            </button>
                        </form>
                    </div>

                    <form method="POST" action="{{ route('resident.profile.update') }}" class="mt-5 space-y-4">
                        @csrf
                        @method('PUT')
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="profile-name" class="block text-sm font-semibold text-slate-800">Nama lengkap</label>
                                <input id="profile-name" name="name" type="text" required maxlength="255" value="{{ old('name', $resident->name) }}" class="mt-1 min-h-12 w-full rounded-lg border border-slate-400 bg-white px-3 text-base text-slate-900">
                                @error('name')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="profile-email" class="block text-sm font-semibold text-slate-800">Email</label>
                                <input id="profile-email" name="email" type="email" required maxlength="255" value="{{ old('email', $resident->email) }}" class="mt-1 min-h-12 w-full rounded-lg border border-slate-400 bg-white px-3 text-base text-slate-900">
                                @error('email')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                            </div>
                        </div>
                        <div>
                            <label for="profile-wa" class="block text-sm font-semibold text-slate-800">Nomor WhatsApp</label>
                            <input id="profile-wa" name="whatsapp_number" type="tel" required maxlength="30" value="{{ old('whatsapp_number', $resident->whatsapp_number) }}" placeholder="Contoh: 081234567890" class="mt-1 min-h-12 w-full rounded-lg border border-slate-400 bg-white px-3 text-base text-slate-900 placeholder:text-slate-400">
                            @error('whatsapp_number')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                        </div>
                        <div class="grid gap-4 border-t border-slate-200 pt-4 sm:grid-cols-2">
                            <div>
                                <label for="profile-password" class="block text-sm font-semibold text-slate-800">Kata sandi baru (opsional)</label>
                                <input id="profile-password" name="password" type="password" minlength="8" autocomplete="new-password" placeholder="Kosongkan jika tidak diganti" class="mt-1 min-h-12 w-full rounded-lg border border-slate-400 bg-white px-3 text-base text-slate-900 placeholder:text-slate-400">
                                @error('password')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="profile-password-confirm" class="block text-sm font-semibold text-slate-800">Konfirmasi kata sandi baru</label>
                                <input id="profile-password-confirm" name="password_confirmation" type="password" minlength="8" autocomplete="new-password" placeholder="Ulangi kata sandi baru" class="mt-1 min-h-12 w-full rounded-lg border border-slate-400 bg-white px-3 text-base text-slate-900 placeholder:text-slate-400">
                            </div>
                        </div>
                        <button type="submit" class="inline-flex min-h-12 items-center justify-center rounded-xl bg-blue-800 px-5 text-base font-semibold text-white transition hover:bg-blue-900">
                            Simpan Perubahan Profil
                        </button>
                    </form>
                </section>
                @endif

                @if ($activeSection === 'dashboard')
                    <footer class="pb-2 text-center text-sm text-slate-500">Akun Anda sudah dapat digunakan untuk masuk. Minta pengelola kos menautkannya ke hunian agar semua fitur aktif.</footer>
                @endif
            </div>
        </main>
    </div>
    @include('components.flash-toast')
</body>
</html>
