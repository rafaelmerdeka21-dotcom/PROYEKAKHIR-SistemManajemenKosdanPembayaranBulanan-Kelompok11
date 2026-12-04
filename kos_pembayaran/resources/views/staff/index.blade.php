@extends('layouts.app', ['title' => 'Kelola Petugas - KosKu'])

@section('content')
    <div class="mx-auto max-w-4xl space-y-6">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-sm font-semibold text-blue-700">Pengaturan</p>
                <h1 data-scramble class="mt-1 text-2xl font-bold tracking-tight text-navy-900">Kelola petugas</h1>
                <p class="mt-2 max-w-2xl text-base leading-6 text-slate-600">Atur akses petugas ke properti dan catatan pembayaran tunai. Petugas tidak dapat mengubah tarif atau membuka laporan.</p>
            </div>
            <button type="button" data-open-invitation @disabled($staffCount >= $staffCapacity) class="inline-flex min-h-12 items-center justify-center gap-2 rounded-lg bg-blue-600 px-5 text-base font-semibold text-white transition hover:bg-blue-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700 disabled:cursor-not-allowed disabled:bg-slate-400">
                <span class="material-symbols-outlined" aria-hidden="true">person_add</span>
                Undang petugas
            </button>
        </header>

        <p id="staff-capacity" class="text-sm text-slate-600">
            {{ $staffCount }}/{{ $staffCapacity }} petugas aktif atau undangan.
            @if ($staffCount >= $staffCapacity)
                Batas petugas telah tercapai.
            @endif
        </p>

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-red-300 bg-red-50 p-4 text-base text-red-800">
                <p class="font-semibold">Perubahan belum tersimpan.</p>
                <ul class="mt-2 list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($invitationUrl)
            <section class="rounded-xl border border-blue-200 bg-blue-50 p-4 sm:p-5" aria-labelledby="invitation-created-heading">
                <h2 id="invitation-created-heading" class="text-lg font-semibold text-navy-900">Undangan siap dibagikan</h2>
                <p class="mt-1 text-base leading-6 text-slate-700">Salin tautan ini dan kirim sendiri lewat WhatsApp. Tautan berlaku selama 7 hari dan hanya dapat digunakan sekali.</p>
                <label for="invitation-url" class="mt-4 block text-sm font-semibold text-slate-700">Tautan undangan</label>
                <input id="invitation-url" readonly value="{{ $invitationUrl }}" class="mt-1 min-h-12 w-full rounded-lg border border-slate-500 bg-white px-3 text-base text-slate-800" data-copy-source>
                <button type="button" data-copy-link class="mt-3 inline-flex min-h-12 items-center justify-center gap-2 rounded-lg border border-blue-700 bg-white px-4 text-base font-semibold text-blue-800 hover:bg-blue-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                    <span class="material-symbols-outlined" aria-hidden="true">content_copy</span>
                    Salin tautan
                </button>
                <p class="mt-2 text-sm text-slate-700" data-copy-status role="status" aria-live="polite"></p>
            </section>
        @endif

        <section class="space-y-3" aria-labelledby="active-staff-heading">
            <h2 id="active-staff-heading" class="text-xl font-semibold text-navy-900">Akun petugas</h2>

            @forelse ($staffMembers as $staff)
                <article class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm transition hover:shadow-md sm:p-5">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-lg font-semibold text-slate-800">{{ $staff->name }}</h3>
                                @if ($staff->status === 'active')
                                    <span class="rounded-full bg-emerald-50 px-3 py-1 text-sm font-semibold text-emerald-800">Aktif</span>
                                @else
                                    <span class="rounded-full bg-slate-100 px-3 py-1 text-sm font-semibold text-slate-700">Nonaktif</span>
                                @endif
                            </div>
                            <p class="mt-1 break-all text-base text-slate-600">{{ $staff->email }}</p>
                            <p class="mt-1 text-sm text-slate-600">
                                Terakhir masuk:
                                {{ $staff->last_login_at?->translatedFormat('d M Y, H:i') ?? 'Belum pernah masuk' }}
                            </p>
                            <p class="mt-2 text-sm font-medium text-slate-700">
                                Properti: {{ $staff->assignedProperties->pluck('name')->join(', ') ?: 'Belum ditugaskan' }}
                            </p>
                        </div>
                    </div>

                    @if ($staff->status === 'active')
                        <details class="mt-4 border-t border-slate-200 pt-3">
                            <summary class="min-h-12 cursor-pointer py-3 text-base font-semibold text-blue-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Ubah akses dan password</summary>
                            <div class="grid gap-5 pt-2 md:grid-cols-2">
                                <form method="POST" action="{{ route('staff.assignments.update', $staff) }}" class="space-y-3">
                                    @csrf
                                    @method('PUT')
                                    <fieldset class="space-y-2">
                                        <legend class="text-base font-semibold text-slate-800">Properti yang ditugaskan</legend>
                                        @foreach ($properties as $property)
                                            <label class="flex min-h-12 items-center gap-3 rounded-lg border border-slate-200 px-3 text-base text-slate-700 hover:bg-slate-50">
                                                <input type="checkbox" name="property_ids[]" value="{{ $property->id }}" @checked($staff->assignedProperties->contains('id', $property->id)) class="h-5 w-5 rounded border-slate-500 text-blue-700 focus:ring-blue-700">
                                                <span>{{ $property->name }}</span>
                                            </label>
                                        @endforeach
                                    </fieldset>
                                    <button type="submit" class="min-h-12 rounded-lg border border-blue-700 px-4 text-base font-semibold text-blue-800 hover:bg-blue-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Simpan penugasan</button>
                                </form>

                                <form method="POST" action="{{ route('staff.password.update', $staff) }}" class="space-y-3" x-data="{ showPassword: false, showConfirm: false }">
                                    @csrf
                                    @method('PUT')
                                    <h4 class="text-base font-semibold text-slate-800">Atur ulang password</h4>
                                    <p class="text-sm leading-5 text-slate-600">Semua sesi lama petugas akan berakhir setelah password diperbarui.</p>
                                    <div>
                                        <label for="password-{{ $staff->id }}" class="block text-sm font-semibold text-slate-700">Password baru</label>
                                        <div class="relative mt-1">
                                            <input id="password-{{ $staff->id }}" name="password" :type="showPassword ? 'text' : 'password'" placeholder="Minimal 8 karakter" autocomplete="new-password" minlength="8" required class="min-h-12 w-full rounded-lg border border-slate-500 bg-white px-3 pr-12 text-base text-slate-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                                            <button
                                                type="button"
                                                @click="showPassword = !showPassword"
                                                :aria-label="showPassword ? 'Sembunyikan password baru' : 'Tampilkan password baru'"
                                                :aria-pressed="showPassword"
                                                class="absolute inset-y-0 right-0 flex min-h-12 min-w-12 items-center justify-center rounded-r-lg px-3 text-slate-600 hover:text-slate-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700"
                                            >
                                                <span class="material-symbols-outlined text-xl" aria-hidden="true" x-text="showPassword ? 'visibility_off' : 'visibility'">visibility</span>
                                            </button>
                                        </div>
                                    </div>
                                    <div>
                                        <label for="password-confirmation-{{ $staff->id }}" class="block text-sm font-semibold text-slate-700">Ulangi password baru</label>
                                        <div class="relative mt-1">
                                            <input id="password-confirmation-{{ $staff->id }}" name="password_confirmation" :type="showConfirm ? 'text' : 'password'" placeholder="Ulangi password baru" autocomplete="new-password" minlength="8" required class="min-h-12 w-full rounded-lg border border-slate-500 bg-white px-3 pr-12 text-base text-slate-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                                            <button
                                                type="button"
                                                @click="showConfirm = !showConfirm"
                                                :aria-label="showConfirm ? 'Sembunyikan ulangi password baru' : 'Tampilkan ulangi password baru'"
                                                :aria-pressed="showConfirm"
                                                class="absolute inset-y-0 right-0 flex min-h-12 min-w-12 items-center justify-center rounded-r-lg px-3 text-slate-600 hover:text-slate-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700"
                                            >
                                                <span class="material-symbols-outlined text-xl" aria-hidden="true" x-text="showConfirm ? 'visibility_off' : 'visibility'">visibility</span>
                                            </button>
                                        </div>
                                    </div>
                                    <button type="submit" class="min-h-12 rounded-lg border border-blue-700 px-4 text-base font-semibold text-blue-800 hover:bg-blue-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Perbarui password</button>
                                </form>
                            </div>
                        </details>
                        <form method="POST" action="{{ route('staff.deactivate', $staff) }}" class="mt-3 border-t border-slate-200 pt-3" data-confirm-form data-confirm-message="Nonaktifkan akun {{ $staff->name }}? Sesi aktif akan berakhir, tetapi riwayat pembayaran tetap tersimpan.">
                            @csrf
                            <button type="submit" class="min-h-12 rounded-lg px-3 text-base font-semibold text-red-700 hover:bg-red-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-700">Nonaktifkan akun</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('staff.activate', $staff) }}" class="mt-4 border-t border-slate-200 pt-3">
                            @csrf
                            <p class="text-sm leading-5 text-slate-600">Penugasan sebelumnya akan dipulihkan jika propertinya masih aktif.</p>
                            <button type="submit" class="mt-2 min-h-12 rounded-lg border border-blue-700 px-4 text-base font-semibold text-blue-800 hover:bg-blue-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Aktifkan kembali</button>
                        </form>
                    @endif
                </article>
            @empty
                <div class="rounded-xl border border-slate-200 bg-white p-6 text-center shadow-sm">
                    <span class="material-symbols-outlined text-4xl text-slate-500" aria-hidden="true">group_add</span>
                    <h3 class="mt-2 text-lg font-semibold text-slate-800">Belum ada petugas</h3>
                    <p class="mt-1 text-base text-slate-600">Undang petugas untuk membantu mencatat pembayaran tunai.</p>
                </div>
            @endforelse
        </section>

        @if ($invitations->isNotEmpty())
            <section class="space-y-3" aria-labelledby="pending-invitations-heading">
                <h2 id="pending-invitations-heading" class="text-xl font-semibold text-navy-900">Undangan menunggu</h2>
                @foreach ($invitations as $invitation)
                    <article class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h3 class="text-base font-semibold text-slate-800">{{ $invitation->name }} · {{ $invitation->email }}</h3>
                            <p class="mt-1 text-sm text-slate-600">Berlaku sampai {{ $invitation->expires_at->translatedFormat('d M Y, H:i') }}</p>
                            <p class="mt-1 text-sm text-slate-600">Properti: {{ $invitation->properties->pluck('name')->join(', ') }}</p>
                        </div>
                        <form method="POST" action="{{ route('staff.invitation.revoke', $invitation) }}" data-confirm-form data-confirm-message="Cabut undangan untuk {{ $invitation->email }}? Tautan tidak dapat digunakan lagi.">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="min-h-12 rounded-lg border border-red-700 px-4 text-base font-semibold text-red-700 hover:bg-red-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-700">Cabut undangan</button>
                        </form>
                    </article>
                @endforeach
            </section>
        @endif
    </div>

    <dialog data-invitation-dialog data-lenis-prevent aria-labelledby="invitation-dialog-title" class="w-[min(100%-2rem,34rem)] overflow-hidden rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-xl backdrop:bg-slate-950/50">
        <form method="POST" action="{{ route('staff.invite') }}" class="max-h-[90dvh] space-y-5 overflow-y-auto overscroll-contain p-5 sm:p-6">
            @csrf
            <input type="hidden" name="form_action" value="invite_staff">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h2 id="invitation-dialog-title" class="text-xl font-semibold text-navy-900">Undang petugas</h2>
                    <p class="mt-1 text-base leading-6 text-slate-600">Tautan akan berlaku selama 7 hari dan dikirim secara manual.</p>
                </div>
                <button type="button" data-close-invitation aria-label="Tutup dialog undang petugas" class="flex min-h-12 min-w-12 items-center justify-center rounded-lg text-slate-600 hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                    <span class="material-symbols-outlined" aria-hidden="true">close</span>
                </button>
            </div>
            <div>
                <label for="invite-name" class="block text-base font-semibold text-slate-700">Nama petugas</label>
                <input id="invite-name" name="name" autocomplete="name" required value="{{ old('name') }}" class="mt-1 min-h-12 w-full rounded-lg border border-slate-500 px-3 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
            </div>
            <div>
                <label for="invite-email" class="block text-base font-semibold text-slate-700">Email petugas</label>
                <input id="invite-email" name="email" type="email" autocomplete="email" autocapitalize="none" required value="{{ old('email') }}" class="mt-1 min-h-12 w-full rounded-lg border border-slate-500 px-3 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
            </div>
            <fieldset class="space-y-2">
                <legend class="text-base font-semibold text-slate-700">Properti yang ditugaskan</legend>
                @forelse ($properties as $property)
                    <label class="flex min-h-12 items-center gap-3 rounded-lg border border-slate-200 px-3 text-base text-slate-700 hover:bg-slate-50">
                        <input type="checkbox" name="property_ids[]" value="{{ $property->id }}" @checked(in_array($property->id, old('property_ids', []))) class="h-5 w-5 rounded border-slate-500 text-blue-700 focus:ring-blue-700">
                        <span>{{ $property->name }}</span>
                    </label>
                @empty
                    <p class="text-base text-slate-600">Tambahkan properti aktif terlebih dahulu untuk mengundang petugas.</p>
                @endforelse
            </fieldset>
            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <button type="button" data-close-invitation class="min-h-12 rounded-lg border border-slate-400 px-5 text-base font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
                <button type="submit" @disabled($properties->isEmpty()) class="min-h-12 rounded-lg bg-blue-600 px-5 text-base font-semibold text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:bg-slate-300">Buat undangan</button>
            </div>
        </form>
    </dialog>
@endsection

@push('scripts')
    <script>
        const invitationDialog = document.querySelector('[data-invitation-dialog]');
        document.querySelector('[data-open-invitation]')?.addEventListener('click', () => invitationDialog?.showModal());
        document.querySelectorAll('[data-close-invitation]').forEach((button) => {
            button.addEventListener('click', () => invitationDialog?.close());
        });
        @if (old('form_action') === 'invite_staff')
            invitationDialog?.showModal();
        @endif
    </script>
@endpush
