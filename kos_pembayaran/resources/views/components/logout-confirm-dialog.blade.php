<dialog
    id="kosku-logout-dialog"
    aria-labelledby="kosku-logout-title"
    class="m-auto w-[min(24rem,calc(100%-2rem))] rounded-2xl border border-slate-200 bg-white p-6 text-slate-800 shadow-2xl backdrop:bg-slate-950/60"
>
    <div class="text-center">
        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-red-50 text-red-600">
            <x-ui-icon name="logout" class="h-6 w-6" />
        </div>
        <h2 id="kosku-logout-title" class="mt-4 text-lg font-bold text-navy-900">Keluar dari akun?</h2>
        <p class="mt-1.5 text-sm leading-6 text-slate-600">Apakah Anda yakin ingin keluar dari sesi KosKu saat ini?</p>
        <div class="mt-6 grid grid-cols-2 gap-3">
            <button
                type="button"
                data-logout-cancel
                class="min-h-11 rounded-xl border border-slate-300 px-4 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
            >
                Batal
            </button>
            <button
                type="button"
                data-logout-confirm
                class="min-h-11 rounded-xl bg-red-600 px-4 text-sm font-semibold text-white transition hover:bg-red-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600"
            >
                Ya, Keluar
            </button>
        </div>
    </div>
</dialog>

<dialog
    id="kosku-action-confirm-dialog"
    aria-labelledby="kosku-action-confirm-title"
    class="m-auto w-[min(26rem,calc(100%-2rem))] rounded-2xl border border-slate-200 bg-white p-6 text-slate-800 shadow-2xl backdrop:bg-slate-950/60 backdrop:backdrop-blur-sm"
>
    <div class="text-center">
        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-amber-50 text-amber-600">
            <x-ui-icon name="warning" class="h-6 w-6" />
        </div>
        <h2 id="kosku-action-confirm-title" data-confirm-title class="mt-4 text-lg font-bold text-navy-900">Konfirmasi Tindakan</h2>
        <p data-confirm-message class="mt-2 text-sm leading-6 text-slate-600">Apakah Anda yakin ingin melanjutkan tindakan ini?</p>
        <div class="mt-6 grid grid-cols-2 gap-3">
            <button
                type="button"
                data-confirm-cancel
                class="min-h-11 rounded-xl border border-slate-300 px-4 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
            >
                Batal
            </button>
            <button
                type="button"
                data-confirm-proceed
                class="min-h-11 rounded-xl bg-red-600 px-4 text-sm font-semibold text-white transition hover:bg-red-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600"
            >
                Ya, Lanjutkan
            </button>
        </div>
    </div>
</dialog>
