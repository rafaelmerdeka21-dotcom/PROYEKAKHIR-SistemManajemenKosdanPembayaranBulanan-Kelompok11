@props(['name', 'class' => 'h-5 w-5'])

<svg {{ $attributes->class([$class]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($name)
        @case('home')
        @case('home_work')
            <path d="m3 10 9-7 9 7" />
            <path d="M5 9.5V21h14V9.5M9 21v-7h6v7" />
            @break
        @case('dashboard')
            <rect x="3" y="3" width="8" height="8" rx="1.5" />
            <rect x="13" y="3" width="8" height="5" rx="1.5" />
            <rect x="13" y="10" width="8" height="11" rx="1.5" />
            <rect x="3" y="13" width="8" height="8" rx="1.5" />
            @break
        @case('meeting_room')
            <path d="M5 21V4a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v17" />
            <path d="M3 21h18M14 12h.01" />
            @break
        @case('notifications_active')
            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9" />
            <path d="M10 21h4M3 4 2 3M21 4l1-1" />
            @break
        @case('bar_chart')
            <path d="M4 20V10M10 20V4M16 20v-7M22 20H2" />
            @break
        @case('campaign')
            <path d="m3 11 18-7v16L3 13v-2Z" />
            <path d="M11 16.1 13 22h-4l-2-6.7M3 11v2" />
            @break
        @case('tune')
            <path d="M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3" />
            <path d="M2 14h4M10 8h4M18 16h4" />
            @break
        @case('group')
            <path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
            <circle cx="10" cy="7" r="4" />
            <path d="M20 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" />
            @break
        @case('manage_accounts')
        @case('account_circle')
            <circle cx="12" cy="12" r="9" />
            <circle cx="12" cy="9" r="3" />
            <path d="M6.5 19a6 6 0 0 1 11 0" />
            @break
        @case('menu')
            <path d="M4 6h16M4 12h16M4 18h16" />
            @break
        @case('close')
            <path d="m18 6-12 12M6 6l12 12" />
            @break
        @case('logout')
            <path d="M10 17l5-5-5-5M15 12H3" />
            <path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6" />
            @break
        @case('sun')
            <circle cx="12" cy="12" r="4" />
            <path d="M12 2v2M12 20v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42" />
            @break
        @case('moon')
            <path d="M20.9 13A9 9 0 0 1 11 3.1 9 9 0 1 0 20.9 13Z" />
            @break
        @case('chevron_left')
            <path d="m15 18-6-6 6-6" />
            @break
        @case('chevron_right')
            <path d="m9 18 6-6-6-6" />
            @break
        @case('calendar_month')
            <rect x="3" y="5" width="18" height="16" rx="2" />
            <path d="M16 3v4M8 3v4M3 10h18M8 14h.01M12 14h.01M16 14h.01M8 17h.01M12 17h.01" />
            @break
        @case('warning')
            <path d="m10.3 3.9-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.7-3.1l-8-14a2 2 0 0 0-3.4 0Z" />
            <path d="M12 9v4m0 4h.01" />
            @break
        @case('pending_actions')
            <circle cx="12" cy="12" r="9" />
            <path d="M12 7v5l3 2M8 2v2M16 2v2" />
            @break
        @case('timelapse')
            <path d="M12 3v3m0 12v3M3 12h3m12 0h3" />
            <path d="M12 12 7 7m5 5 5-5" />
            <circle cx="12" cy="12" r="9" />
            @break
        @case('hourglass_top')
            <path d="M6 3h12M6 21h12M7 3c0 5 5 5 5 9s-5 4-5 9m10-18c0 5-5 5-5 9s5 4 5 9" />
            @break
        @case('info')
            <circle cx="12" cy="12" r="9" />
            <path d="M12 11v5m0-8h.01" />
            @break
        @case('request_quote')
            <path d="M4 3h16v18l-3-2-3 2-3-2-3 2-4-2V3Z" />
            <path d="M9 9h6m-6 4h6m-6 4h3" />
            @break
        @case('payments')
            <rect x="3" y="5" width="18" height="14" rx="2" />
            <path d="M3 10h18m-14 5h4" />
            @break
        @case('check_circle')
            <circle cx="12" cy="12" r="9" />
            <path d="m8 12 2.5 2.5L16 9" />
            @break
        @case('cancel')
            <circle cx="12" cy="12" r="9" />
            <path d="m9 9 6 6m0-6-6 6" />
            @break
        @case('error')
            <circle cx="12" cy="12" r="9" />
            <path d="M12 8v5m0 3h.01" />
            @break
        @case('search')
            <circle cx="10.8" cy="10.8" r="6.8" />
            <path d="m16 16 5 5" />
            @break
        @case('check')
            <path d="m5 12 4 4L19 6" />
            @break
        @case('search_off')
            <circle cx="10" cy="10" r="6.5" />
            <path d="m15 15 5 5M3 21 21 3" />
            @break
        @case('circle')
            <circle cx="12" cy="12" r="8" />
            @break
        @case('chat')
            <path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8v.5Z" />
            @break
        @case('person_add')
            <circle cx="9" cy="8" r="4" />
            <path d="M3 21v-2a6 6 0 0 1 6-6h2M19 8v6m-3-3h6" />
            @break
        @case('more_horiz')
            <circle cx="5" cy="12" r="1" />
            <circle cx="12" cy="12" r="1" />
            <circle cx="19" cy="12" r="1" />
            @break
        @case('cleaning_services')
            <path d="M12 3v4M9 7h6l1 5H8l1-5ZM6 12h12l1.5 9h-15L6 12ZM10 16v5M14 16v5" />
            @break
        @case('assignment_late')
            <rect x="4" y="4" width="16" height="17" rx="2" />
            <path d="M9 4h6M12 9v4m0 3h.01" />
            @break
        @case('upload')
            <path d="M12 15V4m0 0-4 4m4-4 4 4M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2" />
            @break
        @case('photo')
            <rect x="3" y="4" width="18" height="16" rx="2" />
            <circle cx="8.5" cy="9.5" r="1.5" />
            <path d="m21 15-5-5-4 4-2-2-7 7" />
            @break
        @case('send')
            <path d="m22 2-7 20-4-9-9-4 20-7ZM22 2 11 13" />
            @break
        @case('schedule')
            <circle cx="12" cy="12" r="9" />
            <path d="M12 7v5l3 2" />
            @break
        @default
            <circle cx="12" cy="12" r="9" />
    @endswitch
</svg>
