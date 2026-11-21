@if ($name === 'instagram')
    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" focusable="false">
        <defs>
            <linearGradient id="footer-instagram-gradient" x1="2" y1="22" x2="22" y2="2" gradientUnits="userSpaceOnUse">
                <stop stop-color="#FEDA75"/>
                <stop offset=".3" stop-color="#FA7E1E"/>
                <stop offset=".6" stop-color="#D62976"/>
                <stop offset="1" stop-color="#7638FA"/>
            </linearGradient>
        </defs>
        <rect x="1" y="1" width="22" height="22" rx="6" fill="url(#footer-instagram-gradient)"/>
        <rect x="5.5" y="5.5" width="13" height="13" rx="4" stroke="#FFFFFF" stroke-width="1.7"/>
        <circle cx="12" cy="12" r="3.2" stroke="#FFFFFF" stroke-width="1.7"/>
        <circle cx="16.3" cy="7.8" r="1" fill="#FFFFFF"/>
    </svg>
@elseif ($name === 'youtube')
    <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
        <rect x="1" y="4" width="22" height="16" rx="5" fill="#FF0033"/>
        <path d="M10 8.5v7l6-3.5-6-3.5Z" fill="#FFFFFF"/>
    </svg>
@endif
