{{-- Nepali New Year: the sun rising over the Himalaya, a pagoda, the Bisket Jatra lingo pole, prayer flags and laliguras in bloom. --}}
@use('App\Support\FestiveArt')
<svg class="festive-scene festive-scene--nepali-new-year" viewBox="0 0 400 250" aria-hidden="true" focusable="false">
    <x-site.festive.defs/>
    <defs>
        <radialGradient id="nny-sun" cx="50%" cy="45%">
            <stop offset="0" stop-color="#fffbe0"/>
            <stop offset="0.55" stop-color="#fcd34d"/>
            <stop offset="1" stop-color="#f59e0b"/>
        </radialGradient>
        <linearGradient id="nny-range" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="#2dd4bf" stop-opacity="0.55"/>
            <stop offset="1" stop-color="#0f766e" stop-opacity="0.9"/>
        </linearGradient>
    </defs>

    {{-- Rising sun --}}
    <g class="fs-rise">
        <g transform="translate(200 132)">
            <circle r="70" fill="#fcd34d" opacity="0.28" filter="url(#fs-blur-10)"/>
            <g class="fs-spin" stroke="#fde68a" stroke-opacity="0.55" stroke-width="2.4" stroke-linecap="round">
                @foreach (FestiveArt::rays(20, 48, 68) as $ray)
                    <line x1="{{ $ray['x1'] }}" y1="{{ $ray['y1'] }}" x2="{{ $ray['x2'] }}" y2="{{ $ray['y2'] }}"/>
                @endforeach
            </g>
            <circle r="38" fill="url(#nny-sun)"/>
        </g>
    </g>

    {{-- Birds --}}
    @foreach ([[70, 0], [86, 1.2], [60, 6.5]] as [$y, $delay])
        <g class="fs-fly" style="animation-delay: -{{ $delay }}s">
            <path d="M0 {{ $y }}q5-5 10 0q5-5 10 0" fill="none" stroke="#f0fdfa" stroke-width="1.4" stroke-linecap="round"/>
        </g>
    @endforeach

    {{-- Himalaya --}}
    <path d="M0 182L52 150 82 164 132 110 162 136 200 96 240 132 276 108 322 142 360 124 400 150V250H0Z" fill="url(#nny-range)"/>
    <path d="M132 110L118 125 127 122 133 129 140 121 147 125ZM200 96L184 112 193 109 200 117 207 108 216 113ZM276 108L263 122 271 119 277 126 284 118 291 122Z" fill="#f0fdfa"/>
    <path d="M0 214C60 194 110 208 160 199 220 189 262 207 320 196 360 190 386 197 400 194V250H0Z" fill="#134e4a"/>

    {{-- Pagoda --}}
    <g transform="translate(96 220)">
        <rect x="-30" y="-8" width="60" height="8" fill="#7c2d12"/>
        <rect x="-18" y="-34" width="36" height="26" fill="#9a3412"/>
        <path d="M-8-8V-26H8V-8" fill="#451a03"/>
        <path d="M-38-34H38L24-48H-24Z" fill="#3b1d0e" stroke="#fbbf24" stroke-width="0.8"/>
        <rect x="-13" y="-60" width="26" height="12" fill="#9a3412"/>
        <path d="M-29-60H29L18-71H-18Z" fill="#3b1d0e" stroke="#fbbf24" stroke-width="0.8"/>
        <rect x="-9" y="-80" width="18" height="9" fill="#9a3412"/>
        <path d="M-20-80H20L11-90H-11Z" fill="#3b1d0e" stroke="#fbbf24" stroke-width="0.8"/>
        <path d="M0-104L3.5-90H-3.5Z" fill="url(#fs-gold)"/>
        <circle cy="-105" r="2.5" fill="#fde68a"/>
    </g>

    {{-- Bisket Jatra lingo pole with its long banners --}}
    <g transform="translate(312 228)">
        <path d="M0 0V-150" stroke="#a16207" stroke-width="4" stroke-linecap="round"/>
        <path d="M-15-138H15" stroke="#a16207" stroke-width="3" stroke-linecap="round"/>
        <g class="fs-flutter"><path d="M-13-138H-5L-4-48-9-55-14-48Z" fill="#dc2626"/></g>
        <g class="fs-flutter" style="animation-delay: -0.7s"><path d="M5-138H13L14-62 9-69 4-62Z" fill="#fbbf24"/></g>
        <circle cy="-152" r="3" fill="#fde68a"/>
    </g>

    {{-- Prayer flags --}}
    <path d="M-4 18Q200 78 404 18" fill="none" stroke="#e2e8f0" stroke-opacity="0.6"/>
    @foreach (FestiveArt::along(-4, 404, 18, 30, 17) as $i => $point)
        @continue($i === 0 || $i === 16)
        <g transform="translate({{ $point['x'] - 7 }} {{ $point['y'] }})">
            <rect class="fs-flutter" style="animation-delay: -{{ $i * 0.23 }}s" width="14" height="17" fill="{{ ['#2563eb', '#f8fafc', '#dc2626', '#16a34a', '#facc15'][$i % 5] }}"/>
        </g>
    @endforeach

    {{-- Laliguras, Nepal's national flower --}}
    @foreach ([[32, 228, 1], [368, 226, -1]] as [$x, $y, $flip])
        <g transform="translate({{ $x }} {{ $y }}) scale({{ $flip }} 1)">
            @foreach ([[-14, 4, -30], [12, 2, 40], [2, -14, 10], [-22, -10, -70], [20, -12, 75]] as [$lx, $ly, $angle])
                <ellipse cx="{{ $lx }}" cy="{{ $ly }}" rx="14" ry="5" transform="rotate({{ $angle }} {{ $lx }} {{ $ly }})" fill="#166534"/>
            @endforeach
            @foreach ([[0, 0, 0], [18, -12, 0.4], [-14, -18, 0.8], [6, -28, 1.2]] as [$fx, $fy, $delay])
                <g transform="translate({{ $fx }} {{ $fy }})">
                    <g class="fs-bloom" style="animation-delay: {{ 0.6 + $delay }}s">
                        @for ($p = 0; $p < 5; $p++)
                            <path d="{{ FestiveArt::roundPetal(11, 6) }}" transform="rotate({{ $p * 72 }})" fill="{{ $p % 2 ? '#ef4444' : '#dc2626' }}"/>
                        @endfor
                        <circle r="2.6" fill="#fde68a"/>
                    </g>
                </g>
            @endforeach
        </g>
    @endforeach
</svg>
