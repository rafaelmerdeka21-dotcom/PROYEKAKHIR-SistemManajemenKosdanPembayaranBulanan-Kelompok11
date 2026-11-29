<x-guest-layout>
    <div class="space-y-2 text-center">
        <h1 class="text-2xl font-bold tracking-tight text-navy-900">Lupa kata sandi?</h1>
        <p class="text-sm leading-6 text-slate-600">Masukkan email akun Anda. Kami akan mengirimkan tautan untuk membuat kata sandi baru.</p>
    </div>

    <x-auth-session-status class="mt-4" :status="session('status')" />

    @if ($errors->any())
        <div role="alert" class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-5">
        @csrf

        <div class="space-y-2">
            <label for="email" class="block text-sm font-semibold text-slate-700">Email akun</label>
            <div class="relative">
                <span class="material-symbols-outlined pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-xl text-slate-500" aria-hidden="true">mail</span>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    placeholder="nama@user.com"
                    autocomplete="username"
                    spellcheck="false"
                    required
                    autofocus
                    class="min-h-12 w-full rounded-lg border border-slate-300 bg-slate-50 py-3 pl-11 pr-4 text-base text-slate-800 placeholder:text-slate-500 focus:border-blue-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                >
            </div>
            <x-input-error :messages="$errors->get('email')" class="text-sm text-red-700" />
        </div>

        <button type="submit" class="flex min-h-12 w-full items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 text-base font-semibold text-white transition hover:bg-blue-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700 active:bg-blue-800">
            <span>Kirim tautan reset kata sandi</span>
            <span class="material-symbols-outlined text-xl" aria-hidden="true">arrow_forward</span>
        </button>
    </form>

    <p class="mt-5 text-center text-sm text-slate-600">
        Ingat kata sandi Anda?
        <a href="{{ route('login') }}" class="font-semibold text-blue-700 underline decoration-blue-300 underline-offset-4 hover:text-blue-900">Kembali ke halaman masuk</a>
    </p>
</x-guest-layout>
