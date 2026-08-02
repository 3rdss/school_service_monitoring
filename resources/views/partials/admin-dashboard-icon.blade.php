@php($iconName = $name ?? 'dashboard')

<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($iconName)
        @case('calendar')
            <path d="M7 3v3M17 3v3M4.5 9.5h15M6 5h12a2 2 0 0 1 2 2v12H4V7a2 2 0 0 1 2-2Z"/>
            <path d="M8 13h2M14 13h2M8 16.5h2M14 16.5h2"/>
            @break
        @case('students')
            <path d="m3 8 9-4 9 4-9 4-9-4Z"/><path d="M7 10v4.5c2.7 2 7.3 2 10 0V10M20 9v5"/>
            @break
        @case('parents')
            <circle cx="8" cy="7" r="3"/><circle cx="16.5" cy="11" r="2.5"/><path d="M3 20v-2.5a5 5 0 0 1 9.4-2.4M13 20v-1.5a3.5 3.5 0 0 1 7 0V20"/>
            @break
        @case('driver')
            <circle cx="12" cy="7" r="3"/><path d="M7.5 4.5h9M5 20a7 7 0 0 1 14 0"/><circle cx="12" cy="17" r="3"/><path d="M9.2 16h5.6M12 17v3"/>
            @break
        @case('bus')
        @case('available-bus')
            <path d="M6 17h12M7 4h10a2 2 0 0 1 2 2v11H5V6a2 2 0 0 1 2-2Z"/><path d="M7 7h10v5H7zM7 20v-3M17 20v-3M8 14.5h.01M16 14.5h.01"/>
            @if ($iconName === 'available-bus')<path d="m14.5 5.5 1.2 1.2 2.3-2.3"/>@endif
            @break
        @case('route')
            <path d="M5 19c3-5 5-2 7-7s4-2 7-7"/><circle cx="5" cy="19" r="2"/><circle cx="19" cy="5" r="2"/>
            @break
        @case('schedule')
            <rect x="4" y="5" width="16" height="15" rx="2"/><path d="M8 3v4M16 3v4M4 10h16M8 14h3M14 14h2M8 17h2"/>
            @break
        @case('pickup')
            <path d="M19 10c0 5-7 11-7 11S5 15 5 10a7 7 0 1 1 14 0Z"/><circle cx="12" cy="10" r="2.5"/>
            @break
        @case('trip')
            <circle cx="12" cy="12" r="8"/><path d="M12 8v4l3 2M7 4.8 5 3M17 4.8 19 3"/>
            @break
        @case('waiting')
            <path d="M6 4h12M6 20h12M8 4v4l4 4-4 4v4M16 4v4l-4 4 4 4v4"/>
            @break
        @case('announcement')
            <path d="M4 11v2a2 2 0 0 0 2 2h2l2 4h3l-1.5-4H13l7 3V6l-7 3H6a2 2 0 0 0-2 2Z"/>
            @break
        @case('audit')
            <path d="M8 4h10a2 2 0 0 1 2 2v14H8a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2Z"/><path d="M4 7h4M4 12h4M4 17h4M12 9h4M12 13h4"/>
            @break
        @case('history')
            <path d="M4 12a8 8 0 1 0 2.3-5.7L4 8.6M4 4v4.6h4.6"/><path d="M12 8v4l3 2"/>
            @break
        @case('analytics')
            <path d="M5 20V10M12 20V4M19 20v-7M3 20h18"/>
            @break
        @case('speed')
            <path d="M4.9 18a8 8 0 1 1 14.2 0M12 13l4-4"/><path d="M7 16h.01M17 16h.01"/>
            @break
        @case('live')
            <path d="M15.8 10.2c0 3.1-3.8 7.1-3.8 7.1s-3.8-4-3.8-7.1a3.8 3.8 0 1 1 7.6 0Z"/><circle cx="12" cy="10.2" r="1.25"/><path d="M6.3 5.8a8 8 0 0 0 0 8.4M17.7 5.8a8 8 0 0 1 0 8.4M8.5 3.8a11 11 0 0 0 0 16.4M15.5 3.8a11 11 0 0 1 0 16.4"/>
            @break
        @case('feedback')
            <path d="M5 4h14a2 2 0 0 1 2 2v10H9l-5 4V6a2 2 0 0 1 2-2Z"/><path d="M8 8h8M8 12h5"/>
            @break
        @default
            <rect x="4" y="4" width="6" height="6" rx="1"/><rect x="14" y="4" width="6" height="6" rx="1"/><rect x="4" y="14" width="6" height="6" rx="1"/><rect x="14" y="14" width="6" height="6" rx="1"/>
    @endswitch
</svg>
