@props(['name', 'size' => 24])
<svg {{ $attributes->merge(['class' => 'icon']) }} width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($name)
        @case('atp')
            <path d="M13 2 4 14h7l-1 8 9-12h-7l1-8Z" fill="#ffc43d" stroke="#b26c12" stroke-width="1.6"/>
            @break
        @case('ca')
            <path d="M12 2 21 12 12 22 3 12Z" fill="#5bc8ff" stroke="#1a6fb0" stroke-width="1.6"/>
            @break
        @case('glukosa')
            <path d="M12 2 20.7 7v10L12 22l-8.7-5V7Z" fill="#6ee7a0" stroke="#1d8a55" stroke-width="1.6"/>
            @break
        @case('book')
            <path d="M3 5h6a3 3 0 0 1 3 3v12a2 2 0 0 0-2-2H3Z"/><path d="M21 5h-6a3 3 0 0 0-3 3v12a2 2 0 0 1 2-2h7Z"/>
            @break
        @case('info')
            <circle cx="12" cy="12" r="9"/><path d="M12 11v6"/><path d="M12 7.5v.01"/>
            @break
        @case('trophy')
            <path d="M7 4h10v5a5 5 0 0 1-10 0Z"/><path d="M12 14v4"/><path d="M8 20h8"/>
            @break
        @case('warning')
            <path d="M12 3 2 20h20Z"/><path d="M12 10v4"/><path d="M12 17v.01"/>
            @break
        @case('qr')
            <rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><path d="M14 14h3v3h-3zM20 14v.01M14 20h.01M17 20h4v-3"/>
            @break
        @case('users')
            <circle cx="9" cy="8" r="3.2"/><path d="M3 20a6 6 0 0 1 12 0"/><circle cx="17" cy="9" r="2.5"/><path d="M16 14a5 5 0 0 1 5 6"/>
            @break
        @case('layers')
            <path d="M12 3 2 8l10 5 10-5Z"/><path d="m2 13 10 5 10-5"/>
            @break
        @case('phone')
            <rect x="6" y="2" width="12" height="20" rx="2.5"/><path d="M11 18h2"/>
            @break
        @case('cube')
            <path d="M12 2 21 7v10l-9 5-9-5V7Z"/><path d="m3 7 9 5 9-5"/><path d="M12 12v10"/>
            @break
        @case('board')
            <rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M3 15h18M9 3v18M15 3v18"/>
            @break
        @case('gate')
            <path d="M5 21V10a7 7 0 0 1 14 0v11"/><path d="M3 21h18"/><path d="M10 21v-6h4v6"/>
            @break
        @case('battle')
            <path d="m5 5 14 14M19 5 5 19"/>
            @break
        @case('save')
            <path d="M5 3h11l3 3v15H5Z"/><path d="M8 3v5h7V3"/><rect x="8" y="13" width="8" height="5"/>
            @break
        @case('printer')
            <path d="M6 9V3h12v6"/><rect x="3" y="9" width="18" height="8" rx="2"/><path d="M7 14h10v7H7Z"/>
            @break
        @case('check')
            <path d="m5 12 5 5 9-10"/>
            @break
        @case('arrow')
            <path d="M5 12h14M13 6l6 6-6 6"/>
            @break
        @case('download')
            <path d="M12 3v12M7 10l5 5 5-5"/><path d="M4 20h16"/>
            @break
        @case('user')
            <circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>
            @break
        @case('eye')
            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>
            @break
        @case('logout')
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>
            @break
        @case('id')
            <rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="11" r="2.2"/><path d="M5.5 16a3.5 3.5 0 0 1 7 0M15 10h3M15 13h3"/>
            @break
        @case('lock')
            <rect x="5" y="11" width="14" height="10" rx="1"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>
            @break
    @endswitch
</svg>
