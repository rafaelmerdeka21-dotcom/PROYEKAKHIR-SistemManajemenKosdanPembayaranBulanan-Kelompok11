@props(['status'])

@php
    switch ($status) {
        case 'paid':
            $label = 'Lunas';
            $icon = 'check_circle';
            $bg = 'bg-status-success-bg';
            $text = 'text-status-success-text';
            $iconColor = 'text-status-success-icon';
            break;
        case 'overdue':
            $label = 'Terlambat';
            $icon = 'warning';
            $bg = 'bg-status-danger-bg';
            $text = 'text-status-danger-text';
            $iconColor = 'text-status-danger-icon';
            break;
        case 'partial':
            $label = 'Sebagian';
            $icon = 'timelapse';
            $bg = 'bg-status-warning-bg';
            $text = 'text-status-warning-text';
            $iconColor = 'text-status-warning-icon';
            break;
        case 'pending':
            $label = 'Menunggu konfirmasi';
            $icon = 'hourglass_top';
            $bg = 'bg-status-warning-bg';
            $text = 'text-status-warning-text';
            $iconColor = 'text-status-warning-icon';
            break;
        case 'void':
            $label = 'Dibatalkan';
            $icon = 'cancel';
            $bg = 'bg-status-neutral-bg';
            $text = 'text-status-neutral-text';
            $iconColor = 'text-status-neutral-icon';
            break;
        case 'unpaid':
        default:
            $label = 'Belum bayar';
            $icon = 'radio_button_unchecked';
            $bg = 'bg-status-neutral-bg';
            $text = 'text-status-neutral-text';
            $iconColor = 'text-status-neutral-icon';
            break;
    }
@endphp

<span class="inline-flex items-center gap-1.5 px-3 py-1 text-xs font-semibold rounded-full {{ $bg }} {{ $text }} select-none shrink-0 border border-transparent">
    <x-ui-icon :name="$icon" class="h-4 w-4 {{ $iconColor }}" />
    <span>{{ $label }}</span>
</span>
