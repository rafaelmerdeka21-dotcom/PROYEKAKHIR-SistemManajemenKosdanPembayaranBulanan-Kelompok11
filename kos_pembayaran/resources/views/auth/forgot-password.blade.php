<x-guest-layout>
    {{-- Heading --}}
    <div class="auth-form-header">
        <h1 class="auth-form-heading">Lupa Password?</h1>
        <p class="auth-form-subtitle">Masukkan email terdaftar untuk menerima tautan reset kata sandi.</p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    @if ($errors->any())
        <div role="alert" class="auth-error-box">
            <span class="material-symbols-outlined text-base" aria-hidden="true">error</span>
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="auth-form">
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
                    placeholder="Masukkan alamat email terdaftar"
                    autocomplete="username"
                    spellcheck="false"
                    required
                    autofocus
                    class="auth-input auth-input--icon-left"
                >
            </div>
            <x-input-error :messages="$errors->get('email')" class="auth-field-error" />
        </div>

        {{-- Submit --}}
        <button type="submit" class="auth-btn-primary">
            Kirim Tautan Reset
        </button>

        {{-- Helper text --}}
        <p class="auth-helper-text">
            <span class="material-symbols-outlined text-sm" aria-hidden="true">info</span>
            Periksa kotak masuk atau folder spam email Anda setelah mengirim.
        </p>
    </form>

    {{-- Footer --}}
    <p class="auth-footer-text">
        <a href="{{ route('login') }}" class="auth-link inline-flex items-center gap-1">
            <span class="material-symbols-outlined text-sm" aria-hidden="true">arrow_back</span>
            Kembali ke halaman Masuk
        </a>
    </p>
</x-guest-layout>
