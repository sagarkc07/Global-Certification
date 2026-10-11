{{-- Gradients and glows shared by the festival illustrations. Only one illustration is on a page, so the ids are unique. --}}
<defs>
    <radialGradient id="fs-flame" cx="50%" cy="78%" r="72%">
        <stop offset="0" stop-color="#fffbe6"/>
        <stop offset="0.32" stop-color="#ffe08a"/>
        <stop offset="0.7" stop-color="#ff8a1f"/>
        <stop offset="1" stop-color="#e5383b"/>
    </radialGradient>
    <linearGradient id="fs-bowl" x1="0" y1="0" x2="0" y2="1">
        <stop offset="0" stop-color="#d9773a"/>
        <stop offset="1" stop-color="#6b2410"/>
    </linearGradient>
    <linearGradient id="fs-gold" x1="0" y1="0" x2="0" y2="1">
        <stop offset="0" stop-color="#fff3c4"/>
        <stop offset="0.45" stop-color="#ffd166"/>
        <stop offset="1" stop-color="#c98a06"/>
    </linearGradient>
    <filter id="fs-blur-4" x="-60%" y="-60%" width="220%" height="220%">
        <feGaussianBlur stdDeviation="4"/>
    </filter>
    <filter id="fs-blur-10" x="-80%" y="-80%" width="260%" height="260%">
        <feGaussianBlur stdDeviation="10"/>
    </filter>
</defs>
