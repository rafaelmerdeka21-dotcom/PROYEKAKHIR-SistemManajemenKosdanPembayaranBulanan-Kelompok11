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
    </form>

    {{-- Footer --}}
    <p class="auth-footer-text">
        Belum punya akun?
        <a href="{{ route('register') }}" class="auth-link font-semibold">Daftar</a>
    </p>
</x-guest-layout>
