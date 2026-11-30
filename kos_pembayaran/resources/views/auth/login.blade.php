<x-guest-layout>
    {{-- Heading --}}
    <div class="auth-form-header">
        <h1 class="auth-form-heading">Selamat Datang Kembali</h1>
        <p class="auth-form-subtitle">Masuk ke akun sistem kos Anda</p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    @if ($errors->any())
        <div role="alert" class="auth-error-box">
            <span class="material-symbols-outlined text-base" aria-hidden="true">error</span>
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="auth-form" x-data="{ showPassword: false }">
        @csrf

        {{-- Email --}}
        <div class="auth-field">
            <label for="email" class="auth-label">Email</label>
            <div class="auth-input-wrapper">
                <span class="auth-input-icon material-symbols-outlined" aria-hidden="true">mail</span>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    placeholder="Masukkan email Anda"
                    autocomplete="username"
                    required
                    autofocus
                    class="auth-input auth-input--icon-left"
                >
            </div>
            <x-input-error :messages="$errors->get('email')" class="auth-field-error" />
        </div>

        {{-- Password --}}
        <div class="auth-field">
            <label for="password" class="auth-label">Password</label>
            <div class="auth-input-wrapper">
                <span class="auth-input-icon material-symbols-outlined" aria-hidden="true">lock</span>
                <input
                    id="password"
                    name="password"
                    :type="showPassword ? 'text' : 'password'"
                    placeholder="Masukkan password Anda"
                    autocomplete="current-password"
                    required
                    class="auth-input auth-input--icon-left auth-input--icon-right"
                >
                <button
                    type="button"
                    @click="showPassword = !showPassword"
                    :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
                    :aria-pressed="showPassword"
                    class="auth-eye-btn"
                >
                    <span class="material-symbols-outlined text-lg" aria-hidden="true" x-text="showPassword ? 'visibility_off' : 'visibility'">visibility</span>
                </button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="auth-field-error" />
        </div>

        {{-- Remember + Forgot --}}
        <div class="flex items-center justify-between gap-3">
            <label class="flex cursor-pointer items-center gap-2">
                <input type="checkbox" name="remember" class="auth-checkbox">
                <span class="text-sm font-medium text-slate-700">Ingat saya</span>
            </label>
            <a href="{{ route('password.request') }}" class="auth-link text-sm">Lupa Password?</a>
        </div>

        {{-- Submit --}}
        <button type="submit" class="auth-btn-primary">
            Masuk
        </button>

        {{-- Google --}}
        <button type="button" class="auth-btn-secondary">
            <svg class="h-5 w-5" viewBox="0 0 24 24" aria-hidden="true">
                <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
            </svg>
            <span>Lanjutkan dengan Google</span>
        </button>
    </form>

    {{-- Footer --}}
    <p class="auth-footer-text">
        Belum punya akun?
        <a href="{{ route('register') }}" class="auth-link font-semibold">Daftar</a>
    </p>
</x-guest-layout>
