@extends('layouts.app', ['title' => 'Manajemen Kamar - KosKu'])

@section('content')
<div class="space-y-5 max-w-4xl mx-auto">

    <!-- Top Action Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-navy-900 tracking-tight">Manajemen Kamar</h1>
            <p class="text-xs text-slate-500 mt-0.5">
                @if ($selectedProperty)
                    Kelola daftar kamar, tarif sewa, dan hunian aktif untuk <span class="font-semibold text-slate-700">{{ $selectedProperty->name }}</span>
                @else
                    Kelola daftar kamar, tarif sewa, dan hunian aktif
                @endif
            </p>
        </div>

        <div class="flex items-center gap-2 self-start sm:self-auto">
            @if ($selectedProperty)
                <button
                    type="button"
                    onclick="openModal('addRoomModal')"
                    class="flex h-11 items-center gap-2 rounded-lg bg-blue-700 px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-800 active:bg-blue-900"
                >
                    <span class="material-symbols-outlined text-lg" aria-hidden="true">add</span>
                    <span>Tambah kamar</span>
                </button>
            @else
                <span class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-900">
                    Belum ada properti aktif untuk dikelola.
                </span>
            @endif
        </div>
    </div>

    <!-- Active Property Context & Switcher -->
    <x-property-switcher :properties="$properties" :selected-property="$selectedProperty" route="rooms.index" />

    <!-- Counters -->
    <div class="grid grid-cols-2 gap-3 sm:max-w-md">
        <div data-reveal-card class="bg-white rounded-xl border border-slate-200 p-3.5 shadow-sm flex items-center gap-3">
            <div class="w-10 h-10 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center font-bold">
                <span class="material-symbols-outlined text-xl">person</span>
            </div>
            <div>
                <span class="text-xs text-slate-500 font-medium block">Kamar Terisi</span>
                <span class="text-lg font-bold text-navy-900 tabular-nums">{{ $occupiedCount }} kamar</span>
            </div>
        </div>

        <div data-reveal-card class="bg-white rounded-xl border border-slate-200 p-3.5 shadow-sm flex items-center gap-3">
            <div class="w-10 h-10 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold">
                <span class="material-symbols-outlined text-xl">bed</span>
            </div>
            <div>
                <span class="text-xs text-slate-500 font-medium block">Kamar Kosong</span>
                <span class="text-lg font-bold text-slate-700 tabular-nums">{{ $emptyCount }} kamar</span>
            </div>
        </div>
    </div>

    <!-- Rooms List -->
    <div data-reveal-card class="bg-white rounded-xl border border-slate-200 shadow-sm divide-y divide-slate-200 overflow-hidden">
        @if($rooms->isEmpty())
            <div class="p-12 text-center flex flex-col items-center">
                <span class="material-symbols-outlined text-4xl text-slate-400 mb-2">hotel</span>
                <h3 class="text-base font-bold text-slate-800 mb-1">Belum ada kamar</h3>
                <p class="text-xs text-slate-500 max-w-xs mb-4">Tambahkan kamar pertama beserta tarif sewanya.</p>
                @if ($selectedProperty)
                    <button type="button" onclick="openModal('addRoomModal')" class="flex h-11 items-center gap-2 rounded-lg bg-blue-700 px-4 text-sm font-semibold text-white transition hover:bg-blue-800">
                        <span class="material-symbols-outlined text-base" aria-hidden="true">add</span>
                        <span>Tambah kamar</span>
                    </button>
                @endif
            </div>
        @else
            @foreach($rooms as $room)
                @php
                    $tenancy = $room->activeTenancy;
                    $tenant = $tenancy?->tenant;
                    $isOccupied = ($room->status === 'occupied' && $tenancy);
                @endphp
                <div data-reveal-card class="p-4 sm:p-5 hover:bg-slate-50 transition flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-start gap-3.5">
                        @if ($room->photoUrl())
                            <img
                                src="{{ $room->photoUrl() }}"
                                alt="Foto Kamar {{ $room->number }}"
                                loading="lazy"
                                class="h-16 w-24 shrink-0 rounded-xl border border-slate-200 bg-slate-100 object-cover sm:h-20 sm:w-28"
                            >
                        @endif
                        <div class="space-y-1">
                        <div class="flex items-center gap-2">
                            <span class="text-base font-bold text-navy-900">Kamar {{ $room->number }}</span>
                            @if($isOccupied)
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 text-xs font-semibold rounded-full bg-blue-50 text-blue-700">
                                    <span class="material-symbols-outlined text-[13px]">person</span>
                                    Terisi
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 text-xs font-semibold rounded-full bg-slate-100 text-slate-600">
                                    <span class="material-symbols-outlined text-[13px]">radio_button_unchecked</span>
                                    Kosong
                                </span>
                            @endif
                        </div>

                        <div class="text-xs text-slate-600 flex items-center gap-2">
                            @if($isOccupied)
                                <span class="font-semibold text-slate-800">{{ $tenant->name }}</span>
                                <span>·</span>
                                <span>{{ $room->roomTypeLabel() }} · Tarif: Rp{{ number_format($tenancy->rent_amount, 0, ',', '.') }}/bln</span>
                            @else
                                <span class="text-slate-500">{{ $room->roomTypeLabel() }} · Rp{{ number_format($room->default_rent, 0, ',', '.') }}/bln</span>
                            @endif
                        </div>
                        @if ($room->roomTypeDetails())
                            <p class="max-w-2xl text-xs leading-5 text-slate-500">{{ $room->roomTypeDetails()['description'] }}</p>
                        @else
                            <p class="text-xs font-medium text-amber-800">Pilih tipe kamar sebelum mencatat penghuni masuk.</p>
                        @endif
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0 self-end sm:self-center">
                        @if($isOccupied)
                            <a
                                href="{{ route('tenancies.show', $tenancy->id) }}"
                                class="h-10 px-3.5 bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 text-xs font-semibold rounded-lg transition flex items-center gap-1"
                            >
                                <span class="material-symbols-outlined text-base">manage_accounts</span>
                                <span>Detail Hunian</span>
                            </a>
                        @else
                            <a
                                href="{{ route('tenancies.create', $room->id) }}"
                                class="h-10 px-4 bg-blue-600 hover:bg-blue-700 active:bg-blue-800 text-white text-xs font-bold rounded-lg transition flex items-center gap-1.5 shadow-sm"
                            >
                                <span class="material-symbols-outlined text-[16px]">person_add</span>
                                <span>Catat Masuk</span>
                            </a>
                        @endif

                        <!-- Edit Room Button -->
                        <button
                            type="button"
                            data-edit-room
                            data-room-id="{{ $room->id }}"
                            data-room-number="{{ $room->number }}"
                            data-room-type="{{ $room->room_type }}"
                            data-room-photo-url="{{ $room->photoUrl() ?? '' }}"
                            data-room-has-custom-photo="{{ $room->hasCustomPhoto() ? '1' : '0' }}"
                            data-room-action="{{ route('rooms.update', $room->id) }}"
                            class="w-10 h-10 flex items-center justify-center rounded-lg hover:bg-slate-100 text-slate-500 hover:text-slate-800 transition"
                            title="Edit tipe kamar"
                            aria-label="Edit kamar {{ $room->number }}"
                        >
                            <span class="material-symbols-outlined text-lg">edit</span>
                        </button>

                        @if(!$isOccupied)
                            <form method="POST" action="{{ route('rooms.destroy', $room->id) }}" data-confirm-room="{{ $room->number }}">
                                @csrf
                                @method('DELETE')
                                <button
                                    type="submit"
                                    class="w-10 h-10 flex items-center justify-center rounded-lg hover:bg-red-50 text-slate-400 hover:text-red-600 transition"
                                    title="Nonaktifkan Kamar"
                                >
                                    <span class="material-symbols-outlined text-lg">delete</span>
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @endforeach
        @endif
    </div>
</div>

<!-- Modal Tambah Kamar -->
<dialog id="addRoomModal" data-lenis-prevent aria-labelledby="add-room-title" class="w-[calc(100%-2rem)] max-w-md overflow-hidden rounded-2xl border-0 p-0 shadow-xl">
    <div class="flex max-h-[90dvh] flex-col">
        <div class="flex shrink-0 items-center justify-between border-b border-slate-100 px-5 py-4 sm:px-6">
            <h2 id="add-room-title" class="text-lg font-bold text-navy-900">Tambah kamar</h2>
            <button type="button" onclick="closeModal('addRoomModal')" aria-label="Tutup dialog tambah kamar" class="flex h-9 w-9 items-center justify-center rounded-full text-slate-500 transition hover:bg-slate-100">
                <span class="material-symbols-outlined text-xl" aria-hidden="true">close</span>
            </button>
        </div>

        <form id="addRoomForm" method="POST" action="{{ route('rooms.store') }}" enctype="multipart/form-data" aria-labelledby="add-room-title" class="min-h-0 flex-1 space-y-4 overflow-y-auto overscroll-contain p-5 sm:p-6">
            @csrf
            <input type="hidden" name="form_action" value="create_room">
            <input type="hidden" name="property_id" value="{{ $selectedProperty?->id }}">

            <div>
                <label for="room_number" class="block text-sm font-semibold text-slate-700 mb-1">
                    Nomor atau Nama Kamar <span class="text-red-500">*</span>
                </label>
                <input
                    type="text"
                    name="number"
                    id="room_number"
                    value="{{ old('number') }}"
                    required
                    maxlength="50"
                    autofocus
                    aria-invalid="{{ $errors->has('number') ? 'true' : 'false' }}"
                    @if ($errors->has('number')) aria-describedby="room-number-error" @endif
                    placeholder="Contoh: A1, B2, 101"
                    class="w-full h-12 rounded-lg border border-slate-300 bg-slate-50 px-3.5 text-sm text-slate-800 focus:border-blue-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                >
                @error('number')
                    <p id="room-number-error" class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <fieldset class="space-y-2" @if ($errors->has('room_type')) aria-describedby="room-type-error" @endif>
                <legend class="block text-sm font-semibold text-slate-700">Tipe kamar dan harga tetap</legend>
                @foreach ($roomTypeOptions as $roomType => $details)
                    <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-slate-300 p-3 hover:bg-slate-50">
                        <input
                            type="radio"
                            name="room_type"
                            value="{{ $roomType }}"
                            data-default-photo="{{ asset($details['default_photo']) }}"
                            required
                            @checked(old('room_type') === $roomType)
                            aria-invalid="{{ $errors->has('room_type') ? 'true' : 'false' }}"
                            class="mt-1 h-4 w-4 border-slate-400 text-blue-700 focus:ring-blue-700"
                        >
                        <img
                            src="{{ asset($details['default_photo']) }}"
                            alt="Contoh {{ $details['label'] }}"
                            loading="lazy"
                            class="h-12 w-20 shrink-0 rounded-md border border-slate-200 object-cover"
                        >
                        <span>
                            <span class="block text-sm font-semibold text-slate-800">{{ $details['label'] }} · Rp{{ number_format($details['monthly_rent'], 0, ',', '.') }}/bulan</span>
                            <span class="mt-1 block text-xs leading-5 text-slate-600">{{ $details['description'] }}</span>
                        </span>
                    </label>
                @endforeach
                @error('room_type')
                    <p id="room-type-error" class="text-sm text-red-700">{{ $message }}</p>
                @enderror
            </fieldset>

            <div>
                <label for="room_photo" class="block text-sm font-semibold text-slate-700 mb-1">
                    Foto Kamar (Opsional)
                </label>
                <div class="mb-2 hidden overflow-hidden rounded-xl border border-slate-200 bg-slate-50" id="addRoomPhotoPreviewWrap">
                    <img id="addRoomPhotoPreview" src="" alt="Pratinjau foto kamar" class="h-36 w-full object-cover">
                </div>
                <input
                    type="file"
                    name="photo"
                    id="room_photo"
                    accept="image/jpeg,image/png,image/webp"
                    aria-invalid="{{ $errors->has('photo') ? 'true' : 'false' }}"
                    aria-describedby="room-photo-help @if ($errors->has('photo')) room-photo-error @endif"
                    class="block w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-xs text-slate-700 file:mr-3 file:rounded-md file:border-0 file:bg-blue-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-blue-700 hover:file:bg-blue-100"
                >
                <p id="room-photo-help" class="mt-1 text-xs text-slate-500">
                    JPG, PNG, atau WEBP (maks. 2 MB). Jika kosong, otomatis memakai foto standar tipe kamar.
                </p>
                @error('photo')
                    <p id="room-photo-error" class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="closeModal('addRoomModal')" class="h-11 rounded-lg px-4 text-sm font-semibold text-slate-600 transition hover:bg-slate-100">
                    Batal
                </button>
                <button type="submit" class="h-11 rounded-lg bg-blue-700 px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-800">
                    Simpan kamar
                </button>
            </div>
        </form>
    </div>
</dialog>

<!-- Modal Edit Kamar -->
<dialog id="editRoomModal" data-lenis-prevent aria-labelledby="edit-room-title" class="w-[calc(100%-2rem)] max-w-md overflow-hidden rounded-2xl border-0 p-0 shadow-xl">
    <div class="flex max-h-[90dvh] flex-col">
        <div class="flex shrink-0 items-center justify-between border-b border-slate-100 px-5 py-4 sm:px-6">
            <h2 id="edit-room-title" class="text-lg font-bold text-navy-900">Ubah data kamar</h2>
            <button type="button" onclick="closeModal('editRoomModal')" aria-label="Tutup dialog edit kamar" class="flex h-9 w-9 items-center justify-center rounded-full text-slate-500 transition hover:bg-slate-100">
                <span class="material-symbols-outlined text-xl" aria-hidden="true">close</span>
            </button>
        </div>

        <form
            id="editRoomForm"
            method="POST"
            action="{{ old('room_id') ? route('rooms.update', old('room_id')) : route('rooms.index') }}"
            enctype="multipart/form-data"
            aria-labelledby="edit-room-title"
            class="min-h-0 flex-1 space-y-4 overflow-y-auto overscroll-contain p-5 sm:p-6"
        >
            @csrf
            @method('PUT')
            <input type="hidden" name="form_action" value="update_room">
            <input type="hidden" name="room_id" value="{{ old('room_id') }}">

            <div>
                <label for="edit_room_number" class="block text-sm font-semibold text-slate-700 mb-1">
                    Nomor atau Nama Kamar <span class="text-red-500">*</span>
                </label>
                <input
                    type="text"
                    name="number"
                    id="edit_room_number"
                    value="{{ old('number') }}"
                    required
                    maxlength="50"
                    aria-invalid="{{ $errors->has('number') ? 'true' : 'false' }}"
                    @if ($errors->has('number')) aria-describedby="edit-room-number-error" @endif
                    class="w-full h-12 rounded-lg border border-slate-300 bg-slate-50 px-3.5 text-sm text-slate-800 focus:border-blue-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                >
                @error('number')
                    <p id="edit-room-number-error" class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <fieldset class="space-y-2" @if ($errors->has('room_type')) aria-describedby="edit-room-type-error" @endif>
                <legend class="block text-sm font-semibold text-slate-700">Tipe kamar dan harga tetap</legend>
                @foreach ($roomTypeOptions as $roomType => $details)
                    <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-slate-300 p-3 hover:bg-slate-50">
                        <input
                            type="radio"
                            name="room_type"
                            value="{{ $roomType }}"
                            data-default-photo="{{ asset($details['default_photo']) }}"
                            required
                            aria-invalid="{{ $errors->has('room_type') ? 'true' : 'false' }}"
                            class="mt-1 h-4 w-4 border-slate-400 text-blue-700 focus:ring-blue-700"
                        >
                        <img
                            src="{{ asset($details['default_photo']) }}"
                            alt="Contoh {{ $details['label'] }}"
                            loading="lazy"
                            class="h-12 w-20 shrink-0 rounded-md border border-slate-200 object-cover"
                        >
                        <span>
                            <span class="block text-sm font-semibold text-slate-800">{{ $details['label'] }} · Rp{{ number_format($details['monthly_rent'], 0, ',', '.') }}/bulan</span>
                            <span class="mt-1 block text-xs leading-5 text-slate-600">{{ $details['description'] }}</span>
                        </span>
                    </label>
                @endforeach
                @error('room_type')
                    <p id="edit-room-type-error" class="text-sm text-red-700">{{ $message }}</p>
                @enderror
            </fieldset>

            <div>
                <label for="edit_room_photo" class="block text-sm font-semibold text-slate-700 mb-1">
                    Foto Kamar (Opsional)
                </label>
                <div class="mb-2 hidden overflow-hidden rounded-xl border border-slate-200 bg-slate-50" id="editRoomPhotoPreviewWrap">
                    <img id="editRoomPhotoPreview" src="" alt="Pratinjau foto kamar" class="h-36 w-full object-cover">
                </div>
                <input
                    type="file"
                    name="photo"
                    id="edit_room_photo"
                    accept="image/jpeg,image/png,image/webp"
                    aria-invalid="{{ $errors->has('photo') ? 'true' : 'false' }}"
                    aria-describedby="edit-room-photo-help @if ($errors->has('photo')) edit-room-photo-error @endif"
                    class="block w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-xs text-slate-700 file:mr-3 file:rounded-md file:border-0 file:bg-blue-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-blue-700 hover:file:bg-blue-100"
                >
                <p id="edit-room-photo-help" class="mt-1 text-xs text-slate-500">
                    Unggah foto baru (JPG, PNG, WEBP, maks. 2 MB) untuk mengganti foto saat ini.
                </p>
                <label id="editRemovePhotoWrap" class="mt-2 hidden items-center gap-2 text-xs font-medium text-slate-700">
                    <input type="checkbox" name="remove_photo" id="edit_remove_photo" value="1" class="h-4 w-4 rounded border-slate-400 text-blue-700 focus:ring-blue-700">
                    <span>Hapus foto unggahan dan gunakan foto standar tipe kamar</span>
                </label>
                @error('photo')
                    <p id="edit-room-photo-error" class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="closeModal('editRoomModal')" class="h-11 rounded-lg px-4 text-sm font-semibold text-slate-600 transition hover:bg-slate-100">
                    Batal
                </button>
                <button type="submit" class="h-11 rounded-lg bg-blue-700 px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-800">
                    Perbarui
                </button>
            </div>
        </form>
    </div>
</dialog>

@push('scripts')
<script>
    function openModal(id) {
        const dialog = document.getElementById(id);
        if (dialog instanceof HTMLDialogElement && !dialog.open) {
            dialog.showModal();
        }
    }

    function closeModal(id) {
        const dialog = document.getElementById(id);
        if (dialog instanceof HTMLDialogElement && dialog.open) {
            dialog.close();
        }
    }

    let activePreviewObjectUrl = null;

    function updatePhotoPreview(imgEl, wrapEl, src) {
        if (!src) {
            wrapEl.classList.add('hidden');
            imgEl.removeAttribute('src');
            return;
        }
        imgEl.src = src;
        wrapEl.classList.remove('hidden');
    }

    function bindPhotoPreview(fileInputId, imgId, wrapId, formId) {
        const fileInput = document.getElementById(fileInputId);
        const imgEl = document.getElementById(imgId);
        const wrapEl = document.getElementById(wrapId);
        const formEl = document.getElementById(formId);

        fileInput?.addEventListener('change', () => {
            if (activePreviewObjectUrl) {
                URL.revokeObjectURL(activePreviewObjectUrl);
                activePreviewObjectUrl = null;
            }
            const file = fileInput.files?.[0];
            if (file) {
                activePreviewObjectUrl = URL.createObjectURL(file);
                updatePhotoPreview(imgEl, wrapEl, activePreviewObjectUrl);
            }
        });

        formEl?.querySelectorAll('input[name="room_type"]').forEach((radio) => {
            radio.addEventListener('change', () => {
                if (!fileInput?.files?.length) {
                    updatePhotoPreview(imgEl, wrapEl, radio.dataset.defaultPhoto || '');
                }
            });
        });
    }

    bindPhotoPreview('room_photo', 'addRoomPhotoPreview', 'addRoomPhotoPreviewWrap', 'addRoomForm');
    bindPhotoPreview('edit_room_photo', 'editRoomPhotoPreview', 'editRoomPhotoPreviewWrap', 'editRoomForm');

    document.querySelectorAll('[data-edit-room]').forEach((button) => {
        button.addEventListener('click', () => {
            const form = document.getElementById('editRoomForm');
            form.action = button.dataset.roomAction;
            form.elements.namedItem('room_id').value = button.dataset.roomId;
            document.getElementById('edit_room_number').value = button.dataset.roomNumber;
            document.getElementById('edit_room_photo').value = '';
            const removeCheckbox = document.getElementById('edit_remove_photo');
            const removeWrap = document.getElementById('editRemovePhotoWrap');
            if (removeCheckbox && removeWrap) {
                removeCheckbox.checked = false;
                removeWrap.classList.toggle('hidden', button.dataset.roomHasCustomPhoto !== '1');
                removeWrap.classList.toggle('flex', button.dataset.roomHasCustomPhoto === '1');
            }
            form.querySelectorAll('input[name="room_type"]').forEach((input) => {
                input.checked = input.value === button.dataset.roomType;
            });
            updatePhotoPreview(
                document.getElementById('editRoomPhotoPreview'),
                document.getElementById('editRoomPhotoPreviewWrap'),
                button.dataset.roomPhotoUrl || ''
            );
            openModal('editRoomModal');
        });
    });

    document.querySelectorAll('[data-confirm-room]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(`Nonaktifkan kamar ${form.dataset.confirmRoom}?`)) {
                event.preventDefault();
            }
        });
    });

    document.querySelectorAll('dialog input[aria-describedby]').forEach((input) => {
        input.addEventListener('input', () => {
            const error = document.getElementById(input.getAttribute('aria-describedby'));

            if (error) {
                error.hidden = true;
                input.removeAttribute('aria-describedby');
                input.setAttribute('aria-invalid', 'false');
            }
        });
    });

    @if (old('form_action') === 'create_room')
        openModal('addRoomModal');
    @elseif (old('form_action') === 'update_room' && old('room_id'))
        document.querySelectorAll('#editRoomForm input[name="room_type"]').forEach((input) => {
            input.checked = input.value === @json(old('room_type'));
        });
        openModal('editRoomModal');
    @endif
</script>
@endpush

@endsection
