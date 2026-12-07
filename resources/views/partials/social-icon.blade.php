@if ($name === 'instagram')
    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" focusable="false">
        <defs>
            <linearGradient id="{{ $gradientId ?? 'footer-instagram-gradient' }}" x1="2" y1="22" x2="22" y2="2" gradientUnits="userSpaceOnUse">
                <stop stop-color="#FEDA75"/>
                <stop offset=".3" stop-color="#FA7E1E"/>
                <stop offset=".6" stop-color="#D62976"/>
                <stop offset="1" stop-color="#7638FA"/>
            </linearGradient>
        </defs>
        <rect x="1" y="1" width="22" height="22" rx="6" fill="url(#{{ $gradientId ?? 'footer-instagram-gradient' }})"/>
        <rect x="5.5" y="5.5" width="13" height="13" rx="4" stroke="#FFFFFF" stroke-width="1.7"/>
        <circle cx="12" cy="12" r="3.2" stroke="#FFFFFF" stroke-width="1.7"/>
        <circle cx="16.3" cy="7.8" r="1" fill="#FFFFFF"/>
    </svg>
@elseif ($name === 'whatsapp')
    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" focusable="false">
        <path d="M12 1a11 11 0 0 0-9.5 16.5L1 23l5.6-1.5A11 11 0 1 0 12 1Z" fill="#25D366"/>
        <path d="M8 6.5c-.5 0-1.5 1-1.5 2.2 0 2.5 4.2 6.8 6.9 7.3 1.3.3 3.1-.4 3.1-1.5v-1l-2.7-1.3-1.1 1.3c-1.3-.6-2.9-2.2-3.5-3.5l1.1-1-1.2-2.5H8Z" fill="#FFFFFF"/>
    </svg>
@elseif ($name === 'youtube')
    <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
        <rect x="1" y="4" width="22" height="16" rx="5" fill="#FF0033"/>
        <path d="M10 8.5v7l6-3.5-6-3.5Z" fill="#FFFFFF"/>
    </svg>
@endif
