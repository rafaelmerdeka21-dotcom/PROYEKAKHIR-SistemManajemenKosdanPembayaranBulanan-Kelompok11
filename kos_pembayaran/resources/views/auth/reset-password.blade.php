<x-guest-layout>
    <div class="space-y-2 text-center">
        <h1 class="text-2xl font-bold tracking-tight text-navy-900">Buat kata sandi baru</h1>
        <p class="text-sm leading-6 text-slate-600">Masukkan kata sandi baru untuk akun Anda. Setelah berhasil, Anda akan diarahkan kembali ke halaman masuk.</p>
    </div>

    @if ($errors->any())
        <div role="alert" class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('password.store') }}" class="mt-6 space-y-5" x-data="{ showPassword: false, showConfirmPassword: false }">
        @csrf

        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div class="space-y-2">
            <label for="email" class="block text-sm font-semibold text-slate-700">Email akun</label>
            <div class="relative">
                <span class="material-symbols-outlined pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-xl text-slate-500" aria-hidden="true">mail</span>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email', $request->email) }}"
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

        <div class="space-y-2">
            <label for="password" class="block text-sm font-semibold text-slate-700">Kata sandi baru</label>
            <div class="relative">
                <span class="material-symbols-outlined pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-xl text-slate-500" aria-hidden="true">lock</span>
                <input
                    id="password"
                    name="password"
                    :type="showPassword ? 'text' : 'password'"
                    placeholder="Masukkan kata sandi baru"
                    autocomplete="new-password"
                    minlength="8"
                    aria-describedby="password-help"
                    required
                    class="min-h-12 w-full rounded-lg border border-slate-300 bg-slate-50 py-3 pl-11 pr-16 text-base text-slate-800 placeholder:text-slate-500 focus:border-blue-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                >
                <button
                    type="button"
                    @click="showPassword = !showPassword"
                    aria-label="Tampilkan kata sandi"
                    :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                    aria-pressed="false"
                    :aria-pressed="showPassword"
                    aria-controls="password"
                    class="absolute inset-y-0 right-0 flex min-h-12 min-w-12 items-center justify-center rounded-r-lg px-3 text-blue-700 hover:text-blue-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700"
                >
                    <span class="material-symbols-outlined text-xl" aria-hidden="true" x-text="showPassword ? 'visibility_off' : 'visibility'">visibility</span>
                </button>
            </div>
            <p id="password-help" class="text-xs text-slate-500">Gunakan minimal 8 karakter.</p>
            <x-input-error :messages="$errors->get('password')" class="text-sm text-red-700" />
        </div>

        <div class="space-y-2">
            <label for="password_confirmation" class="block text-sm font-semibold text-slate-700">Konfirmasi kata sandi baru</label>
            <div class="relative">
                <span class="material-symbols-outlined pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-xl text-slate-500" aria-hidden="true">lock</span>
                <input
                    id="password_confirmation"
                    name="password_confirmation"
                    :type="showConfirmPassword ? 'text' : 'password'"
                    placeholder="Ulangi kata sandi baru"
                    autocomplete="new-password"
                    minlength="8"
                    required
                    class="min-h-12 w-full rounded-lg border border-slate-300 bg-slate-50 py-3 pl-11 pr-16 text-base text-slate-800 placeholder:text-slate-500 focus:border-blue-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                >
                <button
                    type="button"
                    @click="showConfirmPassword = !showConfirmPassword"
                    aria-label="Tampilkan konfirmasi kata sandi"
                    :aria-label="showConfirmPassword ? 'Sembunyikan konfirmasi kata sandi' : 'Tampilkan konfirmasi kata sandi'"
                    aria-pressed="false"
                    :aria-pressed="showConfirmPassword"
                    aria-controls="password_confirmation"
                    class="absolute inset-y-0 right-0 flex min-h-12 min-w-12 items-center justify-center rounded-r-lg px-3 text-blue-700 hover:text-blue-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700"
                >
                    <span class="material-symbols-outlined text-xl" aria-hidden="true" x-text="showConfirmPassword ? 'visibility_off' : 'visibility'">visibility</span>
                </button>
            </div>
            <x-input-error :messages="$errors->get('password_confirmation')" class="text-sm text-red-700" />
        </div>

        <button type="submit" class="flex min-h-12 w-full items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 text-base font-semibold text-white transition hover:bg-blue-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700 active:bg-blue-800">
            <span>Simpan kata sandi baru</span>
            <span class="material-symbols-outlined text-xl" aria-hidden="true">arrow_forward</span>
        </button>
    </form>

    <p class="mt-5 text-center text-sm text-slate-600">
        Ingat kata sandi Anda?
        <a href="{{ route('login') }}" class="font-semibold text-blue-700 underline decoration-blue-300 underline-offset-4 hover:text-blue-900">Kembali ke halaman masuk</a>
    </p>
</x-guest-layout>
