<x-guest-layout>
    {{-- Heading --}}
    <div class="auth-form-header">
        <h1 class="auth-form-heading">Buat Akun Baru</h1>
        <p class="auth-form-subtitle">Lengkapi data diri untuk mendaftar</p>
    </div>

    @if ($errors->any())
        <div role="alert" class="auth-error-box">
            <span class="material-symbols-outlined text-base" aria-hidden="true">error</span>
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('register') }}" class="auth-form" x-data="{ showPassword: false, showConfirm: false }">
        @csrf

        {{-- Nama Lengkap --}}
        <div class="auth-field">
            <label for="name" class="auth-label">Nama Lengkap</label>
            <div class="auth-input-wrapper">
                <span class="auth-input-icon material-symbols-outlined" aria-hidden="true">person</span>
                <input
                    id="name"
                    name="name"
                    type="text"
                    value="{{ old('name') }}"
                    placeholder="Masukkan nama lengkap Anda"
                    autocomplete="name"
                    required
                    autofocus
                    class="auth-input auth-input--icon-left"
                >
            </div>
            <x-input-error :messages="$errors->get('name')" class="auth-field-error" />
        </div>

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
                    placeholder="Contoh: nama@gmail.com"
                    pattern="[^@\s]+@[^@\s]+\.[a-zA-Z]{2,}"
                    title="Masukkan email lengkap dengan domain (contoh: nama@gmail.com)"
                    autocomplete="username"
                    spellcheck="false"
                    required
                    class="auth-input auth-input--icon-left"
                >
            </div>
            <x-input-error :messages="$errors->get('email')" class="auth-field-error" />
        </div>

        {{-- No. WhatsApp --}}
        <div class="auth-field">
            <label for="whatsapp_number" class="auth-label">No. WhatsApp</label>
            <div class="auth-input-wrapper">
                <span class="auth-input-icon material-symbols-outlined" aria-hidden="true">phone</span>
                <input
                    id="whatsapp_number"
                    name="whatsapp_number"
                    type="tel"
                    value="{{ old('whatsapp_number') }}"
                    placeholder="Contoh: 08123456789"
                    autocomplete="tel"
                    class="auth-input auth-input--icon-left"
                >
            </div>
            <x-input-error :messages="$errors->get('whatsapp_number')" class="auth-field-error" />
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
                    placeholder="Buat password (min. 8 karakter)"
                    autocomplete="new-password"
                    minlength="8"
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

        {{-- Konfirmasi Password --}}
        <div class="auth-field">
            <label for="password_confirmation" class="auth-label">Konfirmasi Password</label>
            <div class="auth-input-wrapper">
                <span class="auth-input-icon material-symbols-outlined" aria-hidden="true">lock_reset</span>
                <input
                    id="password_confirmation"
                    name="password_confirmation"
                    :type="showConfirm ? 'text' : 'password'"
                    placeholder="Ulangi password Anda"
                    autocomplete="new-password"
                    required
                    class="auth-input auth-input--icon-left auth-input--icon-right"
                >
                <button
                    type="button"
                    @click="showConfirm = !showConfirm"
                    :aria-label="showConfirm ? 'Sembunyikan konfirmasi' : 'Tampilkan konfirmasi'"
                    :aria-pressed="showConfirm"
                    class="auth-eye-btn"
                >
                    <span class="material-symbols-outlined text-lg" aria-hidden="true" x-text="showConfirm ? 'visibility_off' : 'visibility'">visibility</span>
                </button>
            </div>
            <x-input-error :messages="$errors->get('password_confirmation')" class="auth-field-error" />
        </div>

        {{-- Agreement checkbox --}}
        <label class="flex cursor-pointer items-start gap-2.5 pt-0.5">
            <input type="checkbox" required class="auth-checkbox mt-0.5 shrink-0">
            <span class="text-xs leading-snug text-slate-700">
                Saya menyetujui <span class="auth-link font-semibold">Syarat &amp; Ketentuan</span> yang berlaku
            </span>
        </label>

        {{-- Submit --}}
        <button type="submit" class="auth-btn-primary">
            Daftar Sekarang
        </button>
    </form>

    {{-- Footer --}}
    <p class="auth-footer-text">
        Sudah punya akun?
        <a href="{{ route('login') }}" class="auth-link font-semibold">Masuk</a>
    </p>
</x-guest-layout>
