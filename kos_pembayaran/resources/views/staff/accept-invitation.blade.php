<x-guest-layout title="Terima Undangan Petugas - KosKu">
    <div class="space-y-2">
        <p class="text-sm font-semibold text-blue-700">Undangan petugas kos</p>
        <h1 class="text-2xl font-bold tracking-tight text-navy-900">Buat akun petugas</h1>
        <p class="text-base leading-6 text-slate-600">Akun ini memberi akses melihat status pembayaran dan mencatat pembayaran tunai di properti yang ditugaskan.</p>
    </div>

    @if ($errors->any())
        <div role="alert" class="mt-4 rounded-lg border border-red-300 bg-red-50 p-4 text-base text-red-800">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="mt-5 rounded-xl border border-slate-200 bg-slate-50 p-4">
        <p class="text-sm font-semibold text-slate-600">Email undangan</p>
        <p class="mt-1 break-all text-base font-medium text-slate-800">{{ $invitation->email }}</p>
        <p class="mt-3 text-sm font-semibold text-slate-600">Properti yang ditugaskan</p>
        <ul class="mt-1 list-inside list-disc text-base text-slate-800">
            @foreach ($invitation->properties as $property)
                <li>{{ $property->name }}</li>
            @endforeach
        </ul>
    </div>

    <form method="POST" action="{{ route('staff.invite.store', ['token' => $token]) }}" class="mt-5 space-y-4" x-data="{ showPassword: false, showConfirm: false }">
        @csrf
        <div>
            <label for="staff-name" class="block text-base font-semibold text-slate-700">Nama</label>
            <input id="staff-name" name="name" value="{{ old('name', $invitation->name) }}" autocomplete="name" required autofocus class="mt-1 min-h-12 w-full rounded-lg border border-slate-500 bg-white px-3 text-base text-slate-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
        </div>
        <div>
            <label for="staff-password" class="block text-base font-semibold text-slate-700">Password</label>
            <div class="relative mt-1">
                <input id="staff-password" name="password" :type="showPassword ? 'text' : 'password'" placeholder="Minimal 8 karakter" autocomplete="new-password" minlength="8" required aria-describedby="password-hint" class="min-h-12 w-full rounded-lg border border-slate-500 bg-white px-3 pr-12 text-base text-slate-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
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
            <p id="password-hint" class="mt-1 text-sm text-slate-600">Minimal 8 karakter.</p>
        </div>
        <div>
            <label for="staff-password-confirmation" class="block text-base font-semibold text-slate-700">Ulangi password</label>
            <div class="relative mt-1">
                <input id="staff-password-confirmation" name="password_confirmation" :type="showConfirm ? 'text' : 'password'" placeholder="Ulangi password" autocomplete="new-password" minlength="8" required class="min-h-12 w-full rounded-lg border border-slate-500 bg-white px-3 pr-12 text-base text-slate-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                <button
                    type="button"
                    @click="showConfirm = !showConfirm"
                    :aria-label="showConfirm ? 'Sembunyikan ulangi password' : 'Tampilkan ulangi password'"
                    :aria-pressed="showConfirm"
                    class="auth-eye-btn"
                >
                    <span class="material-symbols-outlined text-lg" aria-hidden="true" x-text="showConfirm ? 'visibility_off' : 'visibility'">visibility</span>
                </button>
            </div>
        </div>
        <button type="submit" class="min-h-12 w-full rounded-lg bg-blue-600 px-5 text-base font-semibold text-white transition hover:bg-blue-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
            Buat akun dan masuk
        </button>
    </form>
</x-guest-layout>
