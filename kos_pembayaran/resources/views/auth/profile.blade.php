@extends('layouts.app', ['title' => 'Profil Pemilik - KosKu'])

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-navy-900 tracking-tight">Profil Pemilik</h1>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
        <form method="POST" action="{{ route('profile.update') }}" class="space-y-5">
            @csrf

            <!-- Name -->
            <div>
                <label for="name" class="block text-sm font-semibold text-slate-700 mb-1.5">
                    Nama Pemilik <span class="text-red-500">*</span>
                </label>
                <input
                    type="text"
                    name="name"
                    id="name"
                    value="{{ old('name', $user->name) }}"
                    required
                    class="w-full h-12 px-3.5 bg-white border border-slate-500 rounded-lg text-base text-slate-800 focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20"
                >
            </div>

            <!-- Email -->
            <div>
                <label for="email" class="block text-sm font-semibold text-slate-700 mb-1.5">
                    Alamat Email <span class="text-red-500">*</span>
                </label>
                <input
                    type="email"
                    name="email"
                    id="email"
                    value="{{ old('email', $user->email) }}"
                    required
                    class="w-full h-12 px-3.5 bg-white border border-slate-500 rounded-lg text-base text-slate-800 focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20"
                >
            </div>

            <div class="pt-4 border-t border-slate-200">
                <h2 class="text-base font-bold text-navy-900 mb-1">Ganti Kata Sandi</h2>
                <p class="text-xs text-slate-500 mb-4">Kosongkan jika tidak ingin mengubah kata sandi.</p>

                <div class="space-y-4">
                    <div>
                        <label for="current_password" class="block text-sm font-semibold text-slate-700 mb-1.5">
                            Kata Sandi Saat Ini
                        </label>
                        <input
                            type="password"
                            name="current_password"
                            id="current_password"
                            autocomplete="current-password"
                            class="w-full h-12 px-3.5 bg-white border border-slate-500 rounded-lg text-base text-slate-800 focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20"
                        >
                    </div>

                    <div>
                        <label for="new_password" class="block text-sm font-semibold text-slate-700 mb-1.5">
                            Kata Sandi Baru (Minimal 8 karakter)
                        </label>
                        <input
                            type="password"
                            name="new_password"
                            id="new_password"
                            autocomplete="new-password"
                            class="w-full h-12 px-3.5 bg-white border border-slate-500 rounded-lg text-base text-slate-800 focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20"
                        >
                    </div>

                    <div>
                        <label for="new_password_confirmation" class="block text-sm font-semibold text-slate-700 mb-1.5">
                            Konfirmasi Kata Sandi Baru
                        </label>
                        <input
                            type="password"
                            name="new_password_confirmation"
                            id="new_password_confirmation"
                            autocomplete="new-password"
                            class="w-full h-12 px-3.5 bg-white border border-slate-500 rounded-lg text-base text-slate-800 focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20"
                        >
                    </div>
                </div>
            </div>

            <div class="pt-4 flex justify-end">
                <button
                    type="submit"
                    class="h-12 px-6 bg-blue-600 hover:bg-blue-700 active:bg-blue-800 text-white font-semibold rounded-lg shadow-sm transition flex items-center gap-2"
                >
                    <span class="material-symbols-outlined text-lg">save</span>
                    <span>Simpan Perubahan</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
