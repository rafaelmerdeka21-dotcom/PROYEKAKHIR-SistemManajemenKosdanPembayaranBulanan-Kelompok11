<x-guest-layout>
    <div class="space-y-2 text-center">
        <h1 class="text-2xl font-bold tracking-tight text-navy-900">Verifikasi email Penghuni</h1>
        <p class="text-sm leading-6 text-slate-600">Masukkan kode 6 angka yang kami kirim ke <strong class="break-all text-slate-800">{{ auth()->user()->email }}</strong>.</p>
    </div>

    @if (session('status') === 'verification-code-sent')
        <div class="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900" role="status">
            Kode OTP sudah dikirim. Periksa kotak masuk atau folder spam.
        </div>
    @elseif (session('status') === 'verification-code-wait')
        <div class="mt-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900" role="status">
            Kode baru saja dikirim. Tunggu 1 menit sebelum meminta kode baru.
        </div>
    @endif

    @if (config('mail.default') === 'log')
        <div class="mt-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm leading-6 text-amber-900" role="note">
            Pengiriman email belum diaktifkan. Kode OTP hanya tercatat di log aplikasi; atur SMTP agar kode terkirim ke email Anda.
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('verification.verify') }}" class="mt-6 space-y-4" aria-labelledby="otp-heading">
        @csrf
        <div class="space-y-2">
            <label id="otp-heading" for="code" class="block text-sm font-semibold text-slate-700">Kode OTP</label>
            <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" minlength="6" maxlength="6" required autofocus
                aria-describedby="otp-help" aria-invalid="{{ $errors->has('code') ? 'true' : 'false' }}"
                class="min-h-12 w-full rounded-lg border border-slate-300 bg-slate-50 px-4 py-3 text-center font-mono text-2xl tracking-[0.3em] text-slate-900 focus:border-blue-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-600/20">
            <p id="otp-help" class="text-xs leading-5 text-slate-600">Kode berlaku selama 10 menit. Jangan bagikan kode ini kepada siapa pun.</p>
            <x-input-error :messages="$errors->get('code')" class="text-sm text-red-700" />
        </div>

        <button type="submit" class="flex min-h-12 w-full items-center justify-center gap-2 rounded-lg bg-blue-700 px-4 text-base font-semibold text-white transition hover:bg-blue-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
            <span>Verifikasi akun</span>
            <span class="material-symbols-outlined text-xl" aria-hidden="true">verified_user</span>
        </button>
    </form>

    <div class="mt-5 flex flex-wrap items-center justify-between gap-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="min-h-11 rounded-lg border border-blue-700 px-4 text-sm font-semibold text-blue-800 hover:bg-blue-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Kirim ulang kode</button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="min-h-11 rounded-lg border border-slate-300 px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Keluar</button>
        </form>
    </div>
</x-guest-layout>
