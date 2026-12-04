@php
    $sectionTitles = [
        'dashboard' => 'Dashboard penghuni',
        'tagihan' => 'Tagihan kamar',
        'pembayaran' => 'Pembayaran',
        'laporan' => 'Laporan kepada pemilik',
        'profil' => 'Profil penghuni',
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="light dark">
    @include('components.theme-init')
    <meta name="referrer" content="no-referrer">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $sectionTitles[$activeSection] }} · {{ $tenancy->room->property->name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-800 antialiased">
    <div data-app-loader class="app-loader" role="status" aria-live="polite" aria-label="Memuat dashboard penghuni" hidden>
        <div class="app-loader__content">
            <x-application-logo class="h-auto w-44" />
            <progress class="loading-spinner" aria-label="Memuat dashboard penghuni"></progress>
            <p class="text-sm font-medium text-slate-600">Menyiapkan informasi hunian...</p>
        </div>
    </div>

    @php
        $openInvoiceCount = $invoices->whereIn('status', ['unpaid', 'partial', 'overdue'])->count();
        $outstandingTotal = $invoices->sum(fn ($invoice) => max(0, $invoice->total - $invoice->paidAmount()));
        $pendingPaymentCount = $payments->where('status', 'pending')->count();
    @endphp

    <div data-dashboard-shell class="dashboard-shell min-h-screen">
        @include('resident.partials.navigation')

        <main class="dashboard-canvas min-h-screen min-w-0 px-4 pb-28 pt-24 sm:px-6 lg:px-8 lg:pb-12 lg:pt-8">
            <div class="mx-auto w-full max-w-5xl space-y-5">
        <header id="resident-page-title" data-reveal-card class="rounded-2xl bg-gradient-to-br from-navy-900 via-blue-900 to-blue-700 p-6 text-white shadow-xl shadow-blue-950/15 sm:p-8">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                <x-brand-lockup :inverse="true" class="mb-4" />
                <p class="text-sm font-semibold uppercase tracking-wide text-blue-200">{{ $tenancy->room->property->name }}</p>
                <h1 data-scramble class="mt-2 text-2xl font-bold tracking-tight sm:text-3xl">{{ $sectionTitles[$activeSection] }}</h1>
                <p class="mt-2 text-base text-slate-200">Tagihan kamar {{ $tenancy->room->number }} · {{ $tenancy->tenant->name }}</p>
                <p class="mt-1 text-sm text-slate-300">{{ auth()->user()->email }}</p>
                </div>
            </div>
        </header>

        @if ($activeSection === 'dashboard')
        <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan penghuni">
            <article data-reveal-card class="rounded-2xl border border-slate-200 bg-white p-4 shadow-lg shadow-slate-900/5">
                <p class="text-sm font-semibold text-slate-600">Tagihan aktif</p>
                <p data-count-up="{{ $openInvoiceCount }}" class="mt-2 text-2xl font-extrabold tabular-nums text-navy-900">{{ $openInvoiceCount }}</p>
                <p class="mt-1 text-xs text-slate-500">Perlu dibayar atau dikonfirmasi</p>
            </article>
            <article data-reveal-card class="rounded-2xl border border-slate-200 bg-white p-4 shadow-lg shadow-slate-900/5">
                <p class="text-sm font-semibold text-slate-600">Sisa tagihan</p>
                <p data-count-up="{{ $outstandingTotal }}" data-count-prefix="Rp" class="mt-2 text-xl font-extrabold tabular-nums text-navy-900">Rp{{ number_format($outstandingTotal, 0, ',', '.') }}</p>
                <p class="mt-1 text-xs text-slate-500">Total dari semua periode</p>
            </article>
            <article data-reveal-card class="rounded-2xl border border-slate-200 bg-white p-4 shadow-lg shadow-slate-900/5">
                <p class="text-sm font-semibold text-slate-600">Menunggu validasi</p>
                <p data-count-up="{{ $pendingPaymentCount }}" class="mt-2 text-2xl font-extrabold tabular-nums text-amber-900">{{ $pendingPaymentCount }}</p>
                <p class="mt-1 text-xs text-slate-500">Pembayaran menunggu pemilik</p>
            </article>
            <article data-reveal-card class="rounded-2xl border border-slate-200 bg-white p-4 shadow-lg shadow-slate-900/5">
                <p class="text-sm font-semibold text-slate-600">Laporan terkirim</p>
                <p data-count-up="{{ $reports->count() }}" class="mt-2 text-2xl font-extrabold tabular-nums text-navy-900">{{ $reports->count() }}</p>
                <p class="mt-1 text-xs text-slate-500">Catatan yang Anda kirim</p>
            </article>
        </section>
        @endif

        @if ($errors->any())
            <div class="rounded-xl border border-red-300 bg-red-50 p-4 text-base text-red-900" role="alert">
                <p class="font-semibold">Periksa kembali informasi berikut:</p>
                <ul class="mt-2 list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($activeSection === 'tagihan')
        <section id="resident-invoices" tabindex="-1" data-reveal-card class="scroll-mt-24 rounded-2xl border border-slate-200 bg-white p-5 shadow-lg shadow-slate-900/5 sm:p-6" aria-labelledby="invoice-heading">
            <div class="flex flex-wrap items-end justify-between gap-2">
                <div>
                    <h2 id="invoice-heading" class="text-xl font-bold text-navy-900">Tagihan dan riwayat</h2>
                    <p class="mt-1 text-base text-slate-600">Periksa status pembayaran untuk setiap periode.</p>
                </div>
            </div>

            @if ($invoices->isEmpty())
                <p class="mt-5 rounded-lg bg-slate-50 p-4 text-base text-slate-700">Belum ada tagihan untuk hunian ini.</p>
            @else
                <div class="mt-4 divide-y divide-slate-200">
                    @foreach ($invoices as $invoice)
                        @php
                            $paidAmount = $invoice->paidAmount();
                            $remainingAmount = max(0, $invoice->total - $paidAmount);
                            $isCurrentPeriod = $invoice->period === now()->format('Y-m');
                        @endphp
                        <article class="py-4 first:pt-1">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <h3 data-scramble class="font-semibold text-slate-900">
                                        {{ $isCurrentPeriod ? 'Tagihan bulan berjalan · ' : '' }}{{ \App\Services\InvoiceService::formatIndonesianPeriod($invoice->period) }}
                                    </h3>
                                    <p class="mt-1 text-sm text-slate-600">Jatuh tempo {{ $invoice->due_date->translatedFormat('d M Y') }}</p>
                                </div>
                                <span class="rounded-full px-3 py-1 text-sm font-semibold {{ $remainingAmount > 0 ? 'bg-amber-100 text-amber-900' : 'bg-emerald-100 text-emerald-900' }}">
                                    {{ $remainingAmount > 0 ? $invoice->status_label : 'Lunas' }}
                                </span>
                            </div>
                            <dl class="mt-3 grid grid-cols-1 gap-3 text-base sm:grid-cols-3">
                                <div><dt class="text-sm text-slate-600">Total</dt><dd data-count-up="{{ $invoice->total }}" data-count-prefix="Rp" class="mt-0.5 font-semibold tabular-nums">Rp{{ number_format($invoice->total, 0, ',', '.') }}</dd></div>
                                <div><dt class="text-sm text-slate-600">Sudah dibayar</dt><dd data-count-up="{{ $paidAmount }}" data-count-prefix="Rp" class="mt-0.5 font-semibold tabular-nums text-emerald-800">Rp{{ number_format($paidAmount, 0, ',', '.') }}</dd></div>
                                <div><dt class="text-sm text-slate-600">Sisa</dt><dd data-count-up="{{ $remainingAmount }}" data-count-prefix="Rp" class="mt-0.5 font-semibold tabular-nums {{ $remainingAmount > 0 ? 'text-amber-900' : 'text-emerald-800' }}">Rp{{ number_format($remainingAmount, 0, ',', '.') }}</dd></div>
                            </dl>
                            @if ($invoice->items->isNotEmpty())
                                <dl class="mt-4 space-y-2 border-t border-slate-100 pt-3">
                                    <dt class="text-sm font-semibold text-slate-700">Rincian tagihan</dt>
                                    @foreach ($invoice->items as $item)
                                        @php
                                            $effectiveAmount = $item->amount - $item->waived_amount;
                                        @endphp
                                        <div class="flex items-start justify-between gap-3 text-sm">
                                            <dt class="text-slate-600">{{ $item->description }}</dt>
                                            <dd class="shrink-0 font-medium tabular-nums text-slate-900">
                                                {{ $effectiveAmount < 0 ? '-Rp' : 'Rp' }}{{ number_format(abs($effectiveAmount), 0, ',', '.') }}
                                            </dd>
                                        </div>
                                    @endforeach
                                </dl>
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
        @endif

        @if ($activeSection === 'pembayaran')
        <section id="resident-history" data-reveal-card class="scroll-mt-24 rounded-2xl border border-slate-200 bg-white p-5 shadow-lg shadow-slate-900/5 sm:p-6" aria-labelledby="history-heading">
            <h2 id="history-heading" class="text-xl font-bold text-navy-900">Riwayat pembayaran</h2>
            @if ($payments->isEmpty())
                <p class="mt-4 rounded-lg bg-slate-50 p-4 text-base text-slate-700">Belum ada pembayaran untuk hunian ini.</p>
            @else
                <ul class="mt-3 divide-y divide-slate-200">
                    @foreach ($payments as $payment)
                        <li class="flex flex-wrap items-start justify-between gap-3 py-3 first:pt-1">
                            <div>
                                <p class="font-semibold text-slate-900">Rp{{ number_format($payment->amount, 0, ',', '.') }}</p>
                                <p class="mt-1 text-sm text-slate-600">
                                    {{ $payment->paid_at->translatedFormat('d M Y') }}
                                    · {{ $payment->method === 'transfer' ? 'Transfer' : 'Tunai' }}
                                    @if ($payment->reference_note) · {{ $payment->reference_note }} @endif
                                </p>
                            </div>
                            <span class="rounded-full px-3 py-1 text-sm font-semibold {{ $payment->status === 'confirmed' ? 'bg-emerald-100 text-emerald-900' : 'bg-amber-100 text-amber-900' }}">
                                {{ $payment->status === 'confirmed' ? 'Terkonfirmasi' : 'Menunggu konfirmasi' }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section id="resident-payments" tabindex="-1" data-reveal-card class="scroll-mt-24 rounded-2xl border border-blue-200 bg-blue-50 p-5 shadow-lg shadow-blue-900/5 sm:p-6" aria-labelledby="bank-heading">
            <h2 id="bank-heading" class="text-lg font-bold text-navy-900">Rekening tujuan transfer</h2>
            @if ($tenancy->room->property->bank_name || $tenancy->room->property->bank_account_no)
                <dl class="mt-3 grid gap-3 text-base sm:grid-cols-2">
                    @if ($tenancy->room->property->bank_name)
                        <div><dt class="text-sm text-slate-600">Bank</dt><dd class="mt-0.5 font-semibold text-slate-900">{{ $tenancy->room->property->bank_name }}</dd></div>
                    @endif
                    @if ($tenancy->room->property->bank_account_no)
                        <div><dt class="text-sm text-slate-600">Nomor rekening</dt><dd class="mt-0.5 font-semibold tabular-nums text-slate-900">{{ $tenancy->room->property->bank_account_no }}</dd></div>
                    @endif
                    @if ($tenancy->room->property->bank_account_name)
                        <div class="sm:col-span-2"><dt class="text-sm text-slate-600">Atas nama</dt><dd class="mt-0.5 font-semibold text-slate-900">{{ $tenancy->room->property->bank_account_name }}</dd></div>
                    @endif
                </dl>
            @else
                <p class="mt-3 text-base leading-6 text-slate-700">Rekening tujuan belum dicantumkan. Silakan hubungi pengelola kos melalui WhatsApp sebelum melakukan transfer.</p>
            @endif
        </section>

        @if ($invoices->contains(fn ($invoice) => in_array($invoice->status, ['unpaid', 'partial', 'overdue'], true)))
            <section data-reveal-card class="rounded-2xl border border-slate-200 bg-white p-5 shadow-lg shadow-slate-900/5 sm:p-6" aria-labelledby="proof-heading">
                <h2 id="proof-heading" class="text-xl font-bold text-navy-900">Kirim bukti transfer</h2>
                <p class="mt-1 text-base leading-6 text-slate-600">Unggah 1–3 foto JPG atau PNG, maksimal 5 MB per foto. Bukti akan diperiksa sebelum pembayaran dinyatakan lunas.</p>

                <form method="POST" action="{{ $proofAction }}" enctype="multipart/form-data" aria-labelledby="proof-heading" class="mt-5 space-y-4">
                    @csrf
                    <div>
                        <label for="invoice_id" class="block text-base font-semibold text-slate-800">Tagihan yang dibayar</label>
                        <select id="invoice_id" name="invoice_id" required class="mt-1 min-h-12 w-full rounded-lg border border-slate-400 bg-white px-3 text-base text-slate-900">
                            <option value="">Pilih periode tagihan</option>
                            @foreach ($invoices->whereIn('status', ['unpaid', 'partial', 'overdue']) as $invoice)
                                <option value="{{ $invoice->id }}" @selected(old('invoice_id') == $invoice->id)>
                                    {{ \App\Services\InvoiceService::formatIndonesianPeriod($invoice->period) }} · sisa Rp{{ number_format(max(0, $invoice->total - $invoice->paidAmount()), 0, ',', '.') }}
                                </option>
                            @endforeach
                        </select>
                        @error('invoice_id')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="amount" class="block text-base font-semibold text-slate-800">Nominal transfer (Rp)</label>
                        <input id="amount" name="amount" type="number" min="1000" step="1" value="{{ old('amount') }}" placeholder="Contoh: 850000" required inputmode="numeric" class="mt-1 min-h-12 w-full rounded-lg border border-slate-400 bg-white px-3 text-base text-slate-900 placeholder:text-slate-400">
                        @error('amount')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="paid_at" class="block text-base font-semibold text-slate-800">Tanggal transfer</label>
                        <input id="paid_at" name="paid_at" type="date" max="{{ now()->toDateString() }}" value="{{ old('paid_at', now()->toDateString()) }}" required class="mt-1 min-h-12 w-full rounded-lg border border-slate-400 bg-white px-3 text-base text-slate-900">
                        @error('paid_at')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="proofs" class="block text-base font-semibold text-slate-800">Foto bukti transfer</label>
                        <input id="proofs" name="proofs[]" type="file" accept=".jpg,.jpeg,.png,image/jpeg,image/png" multiple required aria-describedby="proof-help" class="mt-1 min-h-12 w-full rounded-lg border border-slate-400 bg-white p-2 text-base text-slate-800 file:mr-3 file:min-h-9 file:rounded-md file:border-0 file:bg-blue-50 file:px-3 file:font-semibold file:text-blue-800">
                        <p id="proof-help" class="mt-1 text-sm text-slate-600">Maksimal 3 foto. Jangan unggah gambar yang memuat informasi selain bukti pembayaran.</p>
                        @error('proofs')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                        @error('proofs.*')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="reference_note" class="block text-base font-semibold text-slate-800">Catatan (opsional)</label>
                        <input id="reference_note" name="reference_note" type="text" maxlength="255" value="{{ old('reference_note') }}" placeholder="Contoh: Transfer dari rekening BCA a.n. Budi" class="mt-1 min-h-12 w-full rounded-lg border border-slate-400 bg-white px-3 text-base text-slate-900 placeholder:text-slate-400">
                    </div>
                    <label class="flex items-start gap-3 text-sm text-slate-700">
                        <input type="checkbox" name="confirm_duplicate" value="1" @checked(old('confirm_duplicate')) class="mt-1 h-5 w-5 rounded border-slate-500 text-blue-800">
                        <span>Saya memastikan belum mengirim nominal dan tanggal pembayaran yang sama beberapa menit terakhir.</span>
                    </label>
                    <button type="submit" class="min-h-12 w-full rounded-lg bg-blue-800 px-5 text-base font-semibold text-white hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Kirim untuk diperiksa</button>
                </form>
            </section>
        @endif
        @endif

        @if ($activeSection === 'laporan')
        <section id="resident-reports" tabindex="-1" data-reveal-card class="scroll-mt-24 rounded-2xl border border-slate-200 bg-white p-5 shadow-lg shadow-slate-900/5 sm:p-6" aria-labelledby="resident-report-heading">
            <h2 id="resident-report-heading" class="text-xl font-bold text-navy-900">Lapor kepada pemilik</h2>
            <p class="mt-1 text-base leading-6 text-slate-600">Sampaikan kendala atau kebutuhan terkait kamar dan hunian Anda.</p>

            <form method="POST" action="{{ route('resident.reports.store') }}" aria-labelledby="resident-report-heading" class="mt-5 space-y-4">
                @csrf
                <div>
                    <label for="report-subject" class="block text-base font-semibold text-slate-800">Judul laporan</label>
                    <input id="report-subject" name="subject" type="text" maxlength="150" value="{{ old('subject') }}" placeholder="Contoh: Keran kamar mandi bocor" required class="mt-1 min-h-12 w-full rounded-lg border border-slate-400 bg-white px-3 text-base text-slate-900 placeholder:text-slate-400">
                    @error('subject')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="report-message" class="block text-base font-semibold text-slate-800">Pesan</label>
                    <textarea id="report-message" name="message" rows="5" maxlength="5000" placeholder="Jelaskan detail kendala atau kebutuhan Anda..." required class="mt-1 w-full rounded-lg border border-slate-400 bg-white px-3 py-2 text-base text-slate-900 placeholder:text-slate-400">{{ old('message') }}</textarea>
                    @error('message')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="min-h-12 rounded-lg bg-blue-800 px-5 text-base font-semibold text-white hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Kirim laporan</button>
            </form>

            <div class="mt-6 border-t border-slate-200 pt-5">
                <h3 class="font-semibold text-slate-900">Laporan yang sudah dikirim</h3>
                @if ($reports->isEmpty())
                    <p class="mt-2 text-sm text-slate-600">Belum ada laporan yang dikirim.</p>
                @else
                    <ul class="mt-3 divide-y divide-slate-200">
                        @foreach ($reports as $report)
                            <li class="py-3 first:pt-0">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h4 class="font-semibold text-slate-900">{{ $report->subject }}</h4>
                                        @if ($report->owner_reply)
                                            <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-900">Sudah direspon</span>
                                        @else
                                            <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-900">Menunggu respon</span>
                                        @endif
                                    </div>
                                    <time class="text-sm text-slate-500" datetime="{{ $report->created_at->toIso8601String() }}">{{ $report->created_at->translatedFormat('d M Y, H:i') }}</time>
                                </div>
                                <p class="mt-1 whitespace-pre-line break-words text-sm leading-6 text-slate-700">{{ $report->message }}</p>
                                @if ($report->owner_reply)
                                    <div class="mt-2.5 rounded-lg border border-blue-200 bg-blue-50 p-3">
                                        <p class="text-xs font-semibold text-blue-800">
                                            Respon Pemilik
                                            @if ($report->replied_at) · {{ $report->replied_at->translatedFormat('d M Y, H:i') }} @endif
                                        </p>
                                        <p class="mt-1 whitespace-pre-line break-words text-sm leading-6 text-slate-800">{{ $report->owner_reply }}</p>
                                    </div>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>
        @endif

        @if ($activeSection === 'profil')
        <section id="resident-profile" tabindex="-1" data-reveal-card class="scroll-mt-24 rounded-2xl border border-slate-200 bg-white p-5 shadow-lg shadow-slate-900/5 sm:p-6" aria-labelledby="resident-profile-heading">
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-4">
                <div>
                    <h2 id="resident-profile-heading" class="text-xl font-bold text-navy-900">Kelola Profil Penghuni</h2>
                    <p class="mt-1 text-sm text-slate-600">{{ $tenancy->room->property->name }} · Kamar {{ $tenancy->room->number }}</p>
                    <p class="mt-0.5 text-xs text-slate-500">Perubahan nama dan nomor WhatsApp otomatis tersinkron ke data penyewa di akun pemilik.</p>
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
                        <input id="profile-name" name="name" type="text" required maxlength="255" value="{{ old('name', auth()->user()->name) }}" class="mt-1 min-h-12 w-full rounded-lg border border-slate-400 bg-white px-3 text-base text-slate-900">
                        @error('name')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="profile-email" class="block text-sm font-semibold text-slate-800">Email</label>
                        <input id="profile-email" name="email" type="email" required maxlength="255" value="{{ old('email', auth()->user()->email) }}" class="mt-1 min-h-12 w-full rounded-lg border border-slate-400 bg-white px-3 text-base text-slate-900">
                        @error('email')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div>
                    <label for="profile-wa" class="block text-sm font-semibold text-slate-800">Nomor WhatsApp</label>
                    <input id="profile-wa" name="whatsapp_number" type="tel" required maxlength="30" value="{{ old('whatsapp_number', auth()->user()->whatsapp_number ?: $tenancy->tenant->whatsapp_number) }}" placeholder="Contoh: 081234567890" class="mt-1 min-h-12 w-full rounded-lg border border-slate-400 bg-white px-3 text-base text-slate-900 placeholder:text-slate-400">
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
        <footer class="pb-4 text-center text-sm text-slate-600">Informasi ini hanya menampilkan hunian aktif yang ditautkan ke akun Anda.</footer>
        @endif
            </div>
        </main>
    </div>
    @if (session('payment_submitted'))
        @php($submitted = session('payment_submitted'))
        <div
            x-data="{ open: true }"
            x-show="open"
            x-transition.opacity
            @keydown.escape.window="open = false"
            role="dialog"
            aria-modal="true"
            aria-labelledby="payment-submitted-title"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm"
        >
            <div @click.outside="open = false" class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 text-center shadow-2xl">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                    <x-ui-icon name="check_circle" class="h-8 w-8" />
                </div>
                <h2 id="payment-submitted-title" class="mt-4 text-xl font-bold text-navy-900">Pembayaran Sudah Dikirim</h2>
                <p class="mt-2 text-sm leading-6 text-slate-600">
                    Bukti pembayaran sebesar <span class="font-semibold text-slate-900">Rp{{ number_format((int) ($submitted['amount'] ?? 0), 0, ',', '.') }}</span>
                    @if (! empty($submitted['period']))
                        untuk tagihan <span class="font-semibold text-slate-900">{{ $submitted['period'] }}</span>
                    @endif
                    telah diterima. Silakan tunggu pemilik atau petugas kos memvalidasi pembayaran Anda.
                </p>
                <div class="mt-6 flex flex-col gap-2 sm:flex-row sm:justify-center">
                    <button
                        type="button"
                        @click="open = false"
                        class="inline-flex min-h-11 items-center justify-center rounded-xl bg-blue-800 px-5 text-sm font-semibold text-white transition hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                    >
                        Mengerti, lihat riwayat
                    </button>
                </div>
            </div>
        </div>
    @endif
    @include('components.flash-toast')
</body>
</html>
