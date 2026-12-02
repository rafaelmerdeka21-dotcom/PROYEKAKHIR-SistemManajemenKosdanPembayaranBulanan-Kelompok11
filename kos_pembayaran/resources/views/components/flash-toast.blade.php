@php
    $roomFormIsOpen = in_array(old('form_action'), [
        'create_room',
        'update_room',
        'move_room',
        'check_out',
        'settle_deposit',
    ], true);
    $showValidationError = $errors->any() && ! $roomFormIsOpen && ! request()->routeIs('login');

    $feedbackMessage = $showValidationError
        ? $errors->first()
        : (session('toast_error')
            ?? session('toast_success')
            ?? session('toast_info')
            ?? session('toast_warning'));
    $feedbackType = $showValidationError || session('toast_error')
        ? 'error'
        : (session('toast_success') ? 'success' : 'info');
@endphp

@if ($feedbackMessage)
    <aside
        id="kosku-feedback"
        popover="manual"
        data-feedback-toast
        data-feedback-type="{{ $feedbackType }}"
        role="region"
        aria-label="Notifikasi"
        @class([
            'kosku-toast fixed left-4 right-4 top-4 bottom-auto z-[100] m-0 ml-auto flex w-auto max-w-sm flex-col overflow-hidden rounded-2xl border bg-white/95 text-slate-800 shadow-lg shadow-slate-900/10 backdrop-blur-md sm:left-auto sm:right-5',
            'border-red-200/90' => $feedbackType === 'error',
            'border-emerald-200/90' => $feedbackType === 'success',
            'border-blue-200/90' => $feedbackType === 'info',
        ])
    >
        <div class="flex items-start gap-3 p-3.5 sm:p-4">
            <div @class([
                'flex h-9 w-9 shrink-0 items-center justify-center rounded-xl',
                'bg-red-50 text-red-700' => $feedbackType === 'error',
                'bg-emerald-50 text-emerald-700' => $feedbackType === 'success',
                'bg-blue-50 text-blue-700' => $feedbackType === 'info',
            ])>
                <x-ui-icon
                    :name="$feedbackType === 'error' ? 'error' : ($feedbackType === 'success' ? 'check_circle' : 'info')"
                    class="h-5 w-5"
                />
            </div>

            <div class="min-w-0 flex-1 pt-0.5">
                <p class="text-sm font-bold text-navy-900">
                    {{ $feedbackType === 'error' ? 'Perlu diperiksa' : ($feedbackType === 'success' ? 'Berhasil' : 'Informasi') }}
                </p>
                <p
                    class="mt-0.5 break-words text-xs leading-5 text-slate-600 sm:text-sm"
                    @if ($feedbackType === 'error') role="alert" aria-live="assertive" @else role="status" aria-live="polite" @endif
                >{{ $feedbackMessage }}</p>
            </div>

            <button
                type="button"
                popovertarget="kosku-feedback"
                popovertargetaction="hide"
                data-dismiss-feedback
                aria-label="Tutup notifikasi"
                class="-mr-1 -mt-1 inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
            >
                <x-ui-icon name="close" class="h-4 w-4" />
            </button>
        </div>

        <div aria-hidden="true" class="h-1 w-full bg-slate-100">
            <div
                data-toast-progress
                @class([
                    'kosku-toast__progress h-full origin-left',
                    'bg-red-500' => $feedbackType === 'error',
                    'bg-emerald-500' => $feedbackType === 'success',
                    'bg-blue-600' => $feedbackType === 'info',
                ])
            ></div>
        </div>
    </aside>
@endif

@auth
    <x-logout-confirm-dialog />
@endauth
