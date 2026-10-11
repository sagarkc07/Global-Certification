{{-- Dashain card: a child swinging on a bamboo ping under the autumn sun, kites in the sky, jamara and a thaal of red tika. The title sits in the open sky below the ping. --}}
@use('App\Support\FestiveArt')
@php
    // Bamboo poles of the ping: [x1, y1, x2, y2] from the ground up to the leafy top. Each pair crosses where the swing hangs.
    $poles = [
        'back' => [[62, 288, 182, 22], [232, 288, 112, 22]],
        'front' => [[37, 292, 156, 28], [205, 292, 86, 28]],
    ];
@endphp
<svg class="festive-scene festive-scene--full festive-scene--dashain" viewBox="0 0 400 500" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false">
    <x-site.festive.defs/>
    <defs>
        <radialGradient id="dsh-sky" cx="62%" cy="24%" r="95%">
            <stop offset="0" stop-color="#fff7cf"/>
            <stop offset="0.22" stop-color="#ffd76e"/>
            <stop offset="0.55" stop-color="#ffb13f"/>
            <stop offset="1" stop-color="#ee7424"/>
        </radialGradient>
        <linearGradient id="dsh-hill" gradientUnits="userSpaceOnUse" x1="0" y1="270" x2="0" y2="345">
            <stop offset="0" stop-color="#e2772c"/>
            <stop offset="1" stop-color="#e2772c" stop-opacity="0"/>
        </linearGradient>
        <linearGradient id="dsh-grass" gradientUnits="userSpaceOnUse" x1="0" y1="0" x2="0" y2="-100">
            <stop offset="0" stop-color="#8aa83a"/>
            <stop offset="1" stop-color="#f1f7a6"/>
        </linearGradient>
        <linearGradient id="dsh-field" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="#7da634"/>
            <stop offset="1" stop-color="#4c7a22"/>
        </linearGradient>
    </defs>

    <rect width="400" height="500" fill="url(#dsh-sky)"/>

    {{-- Sun --}}
    <g transform="translate(262 112)">
        <circle r="96" fill="#fffbe0" opacity="0.55" filter="url(#fs-blur-10)"/>
        <g class="fs-spin-slow" fill="#fff8d6" opacity="0.35">
            @foreach (FestiveArt::rays(16, 54, 150) as $i => $ray)
                <path d="M0 0L{{ $ray['x2'] - $ray['y2'] * 0.08 }} {{ $ray['y2'] + $ray['x2'] * 0.08 }}L{{ $ray['x2'] + $ray['y2'] * 0.08 }} {{ $ray['y2'] - $ray['x2'] * 0.08 }}Z"/>
            @endforeach
        </g>
        <circle r="44" fill="#fffbea"/>
    </g>

    {{-- Distant Himalaya and hills --}}
    <path d="M0 246L38 220 66 232 112 196 150 222 194 198 236 226 288 186 330 216 368 202 400 220V300H0Z" fill="#fff" opacity="0.22"/>
    <path d="M112 196L103 205 110 203 114 209 119 203 124 206ZM288 186L278 196 285 194 290 200 295 194 301 197Z" fill="#fff" opacity="0.5"/>
    <path d="M0 282Q70 252 150 276T300 268 400 278V345H0Z" fill="url(#dsh-hill)"/>

    {{-- Birds --}}
    @foreach ([[0, 0], [22, 9], [-16, 12]] as $i => [$dx, $dy])
        <g transform="translate({{ $dx }} {{ 64 + $dy }})">
            <path class="fs-fly" style="animation-delay: -{{ 3 + $i * 1.4 }}s" d="M0 0Q5-5 10 0Q15-5 20 0" fill="none" stroke="#8a3b12" stroke-opacity="0.55" stroke-width="1.6" stroke-linecap="round"/>
        </g>
    @endforeach

    {{-- Kites, with their strings running down out of the card --}}
    @foreach ([[334, 58, 1.15, ['#e5383b', '#ff7a90', '#c9184a', '#ff4d6d'], 0], [258, 170, 0.85, ['#3a86ff', '#7fb2ff', '#2f5fd0', '#5aa0ff'], 1.6], [372, 214, 0.55, ['#ffb000', '#ffd166', '#e08900', '#ffc23d'], 0.8], [60, 34, 0.5, ['#7b2cbf', '#b07ae0', '#5a189a', '#9d4edd'], 2.4]] as [$x, $y, $scale, $colors, $delay])
        <path d="M{{ $x }} {{ $y + 4 }}Q{{ $x + 10 }} {{ $y + 160 }} {{ $x > 200 ? 430 : -30 }} 520" fill="none" stroke="#fff" stroke-opacity="0.5" stroke-width="0.8"/>
        <g transform="translate({{ $x }} {{ $y }}) scale({{ $scale }})">
            <g class="fs-float" style="animation-delay: -{{ $delay }}s">
                <path d="M0-24L17 0H0Z" fill="{{ $colors[0] }}"/>
                <path d="M0-24L-17 0H0Z" fill="{{ $colors[1] }}"/>
                <path d="M-17 0L0 30V0Z" fill="{{ $colors[2] }}"/>
                <path d="M17 0L0 30V0Z" fill="{{ $colors[3] }}"/>
                <path d="M0-24V30M-17 0H17" stroke="#fff" stroke-opacity="0.7" stroke-width="1"/>
                <path d="M0 30C8 40-7 48 2 58 9 66-4 74 3 84" fill="none" stroke="{{ $colors[1] }}" stroke-width="1.6"/>
                <path d="M-4 44L4 41M-4 58L4 55M-4 72L4 69" stroke="{{ $colors[0] }}" stroke-width="3" stroke-linecap="round"/>
            </g>
        </g>
    @endforeach

    {{-- Ping: two pairs of bamboo poles, tied where they cross, with leafy tops --}}
    @foreach ($poles as $row => $pair)
        <g @if ($row === 'back') opacity="0.62" @endif>
            @foreach ($pair as [$x1, $y1, $x2, $y2])
                <path d="M{{ $x1 }} {{ $y1 }}L{{ $x2 }} {{ $y2 }}" stroke="#a87b23" stroke-width="7" stroke-linecap="round"/>
                <path d="M{{ $x1 + 1.5 }} {{ $y1 }}L{{ $x2 + 1.5 }} {{ $y2 }}" stroke="#e2bd5a" stroke-width="2" stroke-linecap="round" opacity="0.8"/>
                @for ($t = 0.1; $t < 0.95; $t += 0.11)
                    @php($nx = $x1 + ($x2 - $x1) * $t)
                    @php($ny = $y1 + ($y2 - $y1) * $t)
                    <path d="M{{ $nx - 4 }} {{ $ny }}H{{ $nx + 4 }}" stroke="#6e4c10" stroke-width="1.8" stroke-linecap="round"/>
                @endfor
                <g transform="translate({{ $x2 }} {{ $y2 }})" fill="#4f7a28">
                    @foreach ([-70, -40, -12, 16, 44, 72, 104, -100] as $i => $angle)
                        <path d="{{ FestiveArt::petal(22 + ($i % 3) * 6, 4.5) }}" transform="rotate({{ $angle + ($x2 > $x1 ? 10 : -10) }})" @if ($i % 2) fill="#6b9a34" @endif/>
                    @endforeach
                </g>
            @endforeach
        </g>
    @endforeach
    <path d="M121 106L147 100" stroke="#7a4a1f" stroke-width="5" stroke-linecap="round"/>
    <path d="M117 100L126 112M143 94L152 106" stroke="#7a4a1f" stroke-width="3" stroke-linecap="round"/>

    {{-- The swing and the child on it --}}
    <g class="fs-ping">
        <path d="M128 104L121 277M140 104L147 277" stroke="#7a4a1f" stroke-width="2.4"/>
        <rect x="114" y="276" width="40" height="6" rx="2" fill="#6b3b17"/>
        <path d="M128 258L126 276M140 258L143 276" stroke="#24324a" stroke-width="6.5" stroke-linecap="round"/>
        <path d="M122 280h9M137 280h9" stroke="#3b2416" stroke-width="3" stroke-linecap="round"/>
        <path d="M123 236Q134 230 145 236L148 261H120Z" fill="#c1121f"/>
        <path d="M134 233V260" stroke="#8a0f17" stroke-width="1"/>
        <rect x="120" y="255" width="28" height="4" rx="1" fill="#f4d35e"/>
        <path d="M125 239L122.5 226M143 239L145.5 226" stroke="#c1121f" stroke-width="5.5" stroke-linecap="round"/>
        <circle cx="122.4" cy="224.5" r="3" fill="#b9784a"/>
        <circle cx="145.6" cy="224.5" r="3" fill="#b9784a"/>
        <circle cx="134" cy="223" r="8" fill="#b9784a"/>
        <path d="M126 218L127.5 208Q134 205 140.5 208L142 218Q134 215 126 218Z" fill="#1d3557"/>
        <path d="M128 213.5Q134 211 140 213.5M127.4 216Q134 213.5 140.6 216" fill="none" stroke="#e63946" stroke-width="1"/>
        <path d="M130 210.2Q134 208.8 138 210.2" fill="none" stroke="#ffd166" stroke-width="1"/>
    </g>

    {{-- Field --}}
    <path d="M0 448Q120 426 200 438T400 440V500H0Z" fill="url(#dsh-field)"/>
    <path d="M0 470Q140 452 260 466T400 462V500H0Z" fill="#3f6b1c" opacity="0.6"/>

    {{-- Jamara bundles tied with red thread, with a red sayapatri flower --}}
    @foreach ([[46, 488, 0, 1], [354, 488, 1.3, -1]] as [$x, $y, $delay, $side])
        <g transform="translate({{ $x }} {{ $y }})">
            <g class="fs-sway" style="animation-delay: -{{ $delay }}s">
                <g fill="none" stroke="url(#dsh-grass)" stroke-width="3" stroke-linecap="round">
                    @foreach ([[-24, 70], [-18, 84], [-12, 94], [-7, 102], [-2, 108], [3, 106], [8, 100], [13, 92], [18, 82], [24, 70], [-4, 96], [6, 92]] as [$dx, $height])
                        <path d="M{{ $dx * 0.2 }} 0Q{{ $dx * 0.45 }} {{ -$height * 0.5 }} {{ $dx }} {{ -$height }}"/>
                    @endforeach
                </g>
                <rect x="-11" y="-24" width="22" height="9" rx="2" fill="#d00000"/>
                <path d="M-11-20H11" stroke="#ffd166" stroke-width="1.2"/>
                <g transform="translate({{ 16 * $side }} -26)">
                    @foreach (FestiveArt::rays(12, 5, 5) as $dot)
                        <circle cx="{{ $dot['x1'] }}" cy="{{ $dot['y1'] }}" r="4.2" fill="#c1121f"/>
                    @endforeach
                    <circle r="5" fill="#e5383b"/>
                    <circle r="2" fill="#ffb3b3"/>
                </g>
            </g>
        </g>
    @endforeach

    {{-- Thaal of red tika with rice, jamara and a diyo --}}
    <g transform="translate(200 474)">
        <ellipse cy="4" rx="64" ry="13" fill="#7a4a12" opacity="0.35"/>
        <ellipse rx="62" ry="13" fill="url(#fs-gold)"/>
        <ellipse rx="52" ry="9.5" fill="#d99a1e"/>
        <ellipse cy="-1" rx="52" ry="9.5" fill="none" stroke="#fff3c4" stroke-opacity="0.6"/>
        <path d="M-30-2C-26-20-4-22 0-4Z" fill="#d00000"/>
        <path d="M-25-8h1.5M-18-14h1.5M-12-9h1.5M-8-15h1.5M-20-4h1.5M-5-7h1.5" stroke="#fff6e0" stroke-width="2" stroke-linecap="round"/>
        <g fill="none" stroke="url(#dsh-grass)" stroke-width="2.2" stroke-linecap="round">
            <path d="M8-3Q16-18 30-26M10-3Q20-14 36-18M12-2Q24-8 40-8"/>
        </g>
        <path d="M6-4h10" stroke="#d00000" stroke-width="3" stroke-linecap="round"/>
        <circle cx="-38" cy="-5" r="4.5" fill="#ff8c00"/>
        <circle cx="-38" cy="-5" r="1.8" fill="#b45309"/>
    </g>
    <x-site.festive.diyo :x="286" :y="474" :scale="0.75" :delay="0.4"/>
</svg>
