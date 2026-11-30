<section>
    <header>
        <h2 id="profile-information-title" class="text-lg font-semibold text-navy-900">
            Informasi profil
        </h2>

        <p class="mt-1 text-sm leading-6 text-slate-600">
            Perbarui nama pemilik dan alamat email untuk akun KosKu.
        </p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form
        method="post"
        action="{{ route('profile.update') }}"
        enctype="multipart/form-data"
        aria-labelledby="profile-information-title"
        class="mt-6 space-y-6"
        x-data="{ profilePhotoPreview: @js($user->profile_photo_path ? \Illuminate\Support\Facades\Storage::disk(config('filesystems.uploads.public'))->url($user->profile_photo_path) : null) }"
    >
        @csrf
        @method('patch')

        <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
            <div class="flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-full border border-slate-200 bg-blue-50 text-blue-700">
                <template x-if="profilePhotoPreview">
                    <img
                        :src="profilePhotoPreview"
                        alt="Pratinjau foto profil pemilik"
                        class="h-full w-full object-cover"
                    >
                </template>
                <span
                    x-show="!profilePhotoPreview"
                    class="material-symbols-outlined text-3xl"
                    aria-hidden="true"
                >person</span>
            </div>

            <div class="min-w-0 flex-1">
                <x-input-label for="profile_photo" value="Foto profil" />
                <input
                    id="profile_photo"
                    name="profile_photo"
                    type="file"
                    accept=".jpg,.jpeg,.png,.webp,.gif,.avif,image/jpeg,image/png,image/webp,image/gif,image/avif"
                    aria-invalid="{{ $errors->has('profile_photo') ? 'true' : 'false' }}"
                    aria-describedby="profile-photo-help{{ $errors->has('profile_photo') ? ' profile-photo-error' : '' }}"
                    @change="
                        const file = $event.target.files?.[0];
                        if (file) {
                            if (profilePhotoPreview?.startsWith('blob:')) {
                                URL.revokeObjectURL(profilePhotoPreview);
                            }
                            profilePhotoPreview = URL.createObjectURL(file);
                        }
                    "
                    class="mt-1 block w-full cursor-pointer rounded-lg border border-slate-300 bg-slate-50 text-sm text-slate-700 file:mr-3 file:border-0 file:bg-blue-50 file:px-4 file:py-3 file:font-semibold file:text-blue-800 hover:file:bg-blue-100"
                >
                <p id="profile-photo-help" class="mt-1.5 text-xs leading-5 text-slate-500">
                    JPG, PNG, WEBP, GIF, atau AVIF · Maksimal 3 MB.
                </p>
                @error('profile_photo')
                    <p id="profile-photo-error" class="mt-2 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div>
            <x-input-label for="name" value="Nama pemilik" />
            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $user->name)" required autofocus autocomplete="name" />
            <x-input-error class="mt-2" :messages="$errors->get('name')" />
        </div>

        <div>
            <x-input-label for="email" value="Alamat email" />
            <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $user->email)" required autocomplete="username" />
            <x-input-error class="mt-2" :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div>
                    <p class="mt-2 text-sm text-slate-700">
                        Email Anda belum diverifikasi.

                        <button form="send-verification" class="text-sm font-semibold text-blue-700 underline hover:text-blue-800">
                            Kirim ulang email verifikasi
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-2 text-sm font-medium text-emerald-700">
                            Tautan verifikasi baru telah dikirim ke alamat email Anda.
                        </p>
                    @endif
                </div>
            @endif
        </div>

        <div class="flex items-center gap-4">
            <x-primary-button>Simpan perubahan</x-primary-button>

            @if (session('status') === 'profile-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2000)"
                    class="text-sm text-gray-600"
                >Tersimpan.</p>
            @endif
        </div>
    </form>
</section>
