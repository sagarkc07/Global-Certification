{{-- Tihar card: Laxmi Mata seated on a lotus in a turning halo, gold coins falling from her hand, over a marigold rangoli ringed with diyos. The title sits at the top, under a marigold garland. --}}
@use('App\Support\FestiveArt')
@php
    $skin = '#f3c696';
    $hair = '#21120b';
@endphp
<svg class="festive-scene festive-scene--full festive-scene--tihar" viewBox="0 0 400 500" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false">
    <x-site.festive.defs/>
    <defs>
        <radialGradient id="thr-bg" cx="50%" cy="58%" r="78%">
            <stop offset="0" stop-color="#e3171b"/>
            <stop offset="0.45" stop-color="#b10d13"/>
            <stop offset="0.82" stop-color="#6c060b"/>
            <stop offset="1" stop-color="#3f0307"/>
        </radialGradient>
        <radialGradient id="thr-halo">
            <stop offset="0" stop-color="#fff4c2" stop-opacity="0.95"/>
            <stop offset="0.55" stop-color="#ffcf4d" stop-opacity="0.55"/>
            <stop offset="1" stop-color="#ff9f1c" stop-opacity="0"/>
        </radialGradient>
        <linearGradient id="thr-lotus" x1="0" y1="1" x2="0" y2="0">
            <stop offset="0" stop-color="#d63c74"/>
            <stop offset="1" stop-color="#ffc2d6"/>
        </linearGradient>
        <linearGradient id="thr-saree" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="#e01e37"/>
            <stop offset="1" stop-color="#9d0a1e"/>
        </linearGradient>
    </defs>

    <rect width="400" height="500" fill="url(#thr-bg)"/>

    {{-- Soft lights in the background --}}
    @foreach ([[40, 190, 22, '#ff8a3d', 0], [356, 168, 28, '#ffb703', 1.4], [90, 300, 14, '#ffd166', 2.6], [318, 300, 18, '#ff6b4a', 0.7], [24, 380, 26, '#ff4d4d', 3.1], [384, 392, 20, '#ffb703', 1.9], [142, 196, 10, '#fff1c1', 3.6], [270, 210, 12, '#ffd166', 0.3]] as [$x, $y, $r, $color, $delay])
        <circle class="fs-bokeh" style="animation-delay: -{{ $delay }}s" cx="{{ $x }}" cy="{{ $y }}" r="{{ $r }}" fill="{{ $color }}" opacity="0.16" filter="url(#fs-blur-4)"/>
    @endforeach

    {{-- Halo --}}
    <g transform="translate(200 250)">
        <g class="fs-pulse"><circle r="98" fill="url(#thr-halo)" opacity="0.75"/></g>
        <g class="fs-spin" stroke="#ffd166" stroke-width="2" stroke-linecap="round" stroke-opacity="0.55">
            @foreach (FestiveArt::rays(36, 60, 84) as $i => $ray)
                @php($reach = $i % 2 ? 0.88 : 1)
                <line x1="{{ $ray['x1'] }}" y1="{{ $ray['y1'] }}" x2="{{ $ray['x2'] * $reach }}" y2="{{ $ray['y2'] * $reach }}" @if ($i % 2) stroke-opacity="0.25" @endif/>
            @endforeach
        </g>
        <circle r="54" fill="none" stroke="#ffd166" stroke-width="2.5"/>
        <circle r="48" fill="none" stroke="#ffd166" stroke-width="1" stroke-dasharray="2 4"/>
    </g>

    <g class="fs-rise">
        {{-- Upper hands raised, each holding a lotus --}}
        @foreach ([-1, 1] as $side)
            <path d="M{{ 200 + 15 * $side }} 284Q{{ 200 + 44 * $side }} 284 {{ 200 + 50 * $side }} 254" fill="none" stroke="{{ $skin }}" stroke-width="7" stroke-linecap="round"/>
            <path d="M{{ 200 + 47 * $side }} 266l{{ 6 * $side }} 1" stroke="#ffd166" stroke-width="2.5" stroke-linecap="round"/>
            <g transform="translate({{ 200 + 51 * $side }} 248)">
                @foreach ([-56, -28, 0, 28, 56] as $angle)
                    <path d="{{ FestiveArt::petal(abs($angle) > 40 ? 14 : 18, 6) }}" transform="rotate({{ $angle }})" fill="url(#thr-lotus)" stroke="#fff0f5" stroke-width="0.6"/>
                @endforeach
                <ellipse rx="7" ry="2.4" fill="#2d6a4f"/>
            </g>
        @endforeach

        {{-- Hair falling behind the shoulders --}}
        <path d="M181 246Q172 284 182 304H218Q228 284 219 246Z" fill="{{ $hair }}"/>

        {{-- Lotus seat, back petals --}}
        <g transform="translate(200 362)">
            @foreach ([-84, -60, -36, -12, 12, 36, 60, 84] as $angle)
                <path d="{{ FestiveArt::petal(52, 17) }}" transform="rotate({{ $angle }})" fill="url(#thr-lotus)" stroke="#ffe3ec" stroke-width="0.8"/>
            @endforeach
        </g>

        {{-- Body: blouse, saree pallu, necklace --}}
        <path d="M181 272Q200 264 219 272L224 310H176Z" fill="url(#thr-saree)"/>
        <path d="M181 272Q194 296 224 310L215 312Q190 300 178 281Z" fill="#ffd166"/>
        <path d="M180 279Q193 300 218 311" fill="none" stroke="#c98a06" stroke-width="0.8"/>
        <rect x="195" y="258" width="10" height="12" fill="{{ $skin }}"/>
        <path d="M189 270Q200 284 211 270" fill="none" stroke="#ffd166" stroke-width="2.6"/>
        <path d="M192 271Q200 279 208 271" fill="none" stroke="#e01e37" stroke-width="1" stroke-dasharray="1.4 2"/>
        <circle cx="200" cy="281" r="3.2" fill="#ffd166" stroke="#c98a06" stroke-width="0.8"/>

        {{-- Seated in padmasana: the saree over her lap, with a gold border --}}
        <path d="M177 306C148 314 136 340 146 354Q200 366 254 354C264 340 252 314 223 306Z" fill="url(#thr-saree)"/>
        <path d="M146 354Q200 366 254 354" fill="none" stroke="#ffd166" stroke-width="3.5"/>
        <path d="M168 318Q186 334 200 348M232 318Q214 334 200 348" fill="none" stroke="#ff6b6b" stroke-opacity="0.45" stroke-width="1.2"/>

        {{-- Lotus seat, front petals and leaf --}}
        <ellipse cx="200" cy="384" rx="78" ry="9" fill="#1f5c3f"/>
        <g transform="translate(200 360)">
            @foreach ([110, 135, 160, 180, 200, 225, 250] as $angle)
                <path d="{{ FestiveArt::petal(30, 15) }}" transform="rotate({{ $angle }})" fill="url(#thr-lotus)" stroke="#ffe3ec" stroke-width="0.8"/>
            @endforeach
        </g>

        {{-- Head: face, hair, crown, earrings --}}
        <ellipse cx="200" cy="245" rx="15.5" ry="18" fill="{{ $skin }}"/>
        <path d="M184.5 243Q185 226 200 226Q215 226 215.5 243Q209 233 200 234Q191 233 184.5 243Z" fill="{{ $hair }}"/>
        <path d="M200 234V240" stroke="#d00000" stroke-width="1.6" stroke-linecap="round"/>
        <circle cx="200" cy="242.6" r="1.6" fill="#d00000"/>
        <path d="M191 247.5Q194.5 250.5 198 247.5M202 247.5Q205.5 250.5 209 247.5" fill="none" stroke="#3b2416" stroke-width="1.3" stroke-linecap="round"/>
        <path d="M190.5 244Q194.5 241.5 198 243.5M202 243.5Q205.5 241.5 209.5 244" fill="none" stroke="#3b2416" stroke-width="0.9" stroke-linecap="round"/>
        <path d="M197 256Q200 258.5 203 256Q200 255 197 256Z" fill="#c0392b"/>
        <circle cx="184.5" cy="251" r="2.6" fill="#ffd166"/>
        <circle cx="215.5" cy="251" r="2.6" fill="#ffd166"/>
        <path d="M183.5 233L185.5 214 191.5 220 200 199 208.5 220 214.5 214 216.5 233Q200 226 183.5 233Z" fill="url(#fs-gold)" stroke="#b7791f" stroke-width="0.8" stroke-linejoin="round"/>
        <circle cx="200" cy="221" r="3.2" fill="#e01e37" stroke="#fff3c4" stroke-width="0.8"/>
        <circle cx="189" cy="226" r="1.6" fill="#2a9d8f"/>
        <circle cx="211" cy="226" r="1.6" fill="#2a9d8f"/>

        {{-- Lower hands: the right one blesses and pours coins, the left one holds a kalash --}}
        <path d="M180 280Q168 300 176 318" fill="none" stroke="{{ $skin }}" stroke-width="7" stroke-linecap="round"/>
        <path d="M172 306l7 1.5" stroke="#ffd166" stroke-width="2.5" stroke-linecap="round"/>
        <ellipse cx="177" cy="322" rx="5.5" ry="7" fill="{{ $skin }}"/>
        <circle cx="177" cy="322" r="1.4" fill="#d00000"/>
        <path d="M220 280Q234 298 228 314" fill="none" stroke="{{ $skin }}" stroke-width="7" stroke-linecap="round"/>
        <path d="M222 303l7 1" stroke="#ffd166" stroke-width="2.5" stroke-linecap="round"/>
        <g transform="translate(232 322)">
            <path d="M-9-6C-14 4-9 14 0 14 9 14 14 4 9-6Z" fill="url(#fs-gold)" stroke="#b7791f" stroke-width="0.8"/>
            <rect x="-5" y="-10" width="10" height="5" rx="1" fill="#ffd166" stroke="#b7791f" stroke-width="0.6"/>
            <path d="M-5-10C-12-16-14-10-8-9M5-10C12-16 14-10 8-9M0-10C-2-18 2-18 0-10" fill="#2d6a4f"/>
            <circle cy="-15" r="4" fill="#8d5a2b"/>
            <path d="M-6 4H6" stroke="#e01e37" stroke-width="1.6"/>
        </g>
    </g>

    {{-- Gold coins pouring from her hand --}}
    @foreach ([0, 0.5, 1, 1.5, 2] as $i => $delay)
        <g transform="translate({{ 177 + ($i % 2 ? 3 : -3) }} 332)">
            <g class="fs-coin" style="animation-delay: -{{ $delay }}s">
                <ellipse rx="4.2" ry="4.2" fill="url(#fs-gold)" stroke="#b7791f" stroke-width="0.8"/>
                <path d="M-1.6 0h3.2" stroke="#b7791f" stroke-width="0.8"/>
            </g>
        </g>
    @endforeach

    {{-- Rangoli of marigold petals on the floor --}}
    <g transform="translate(200 444) scale(1 0.24)">
        <g class="fs-spin-slow">
            <circle r="176" fill="none" stroke="#ff9f1c" stroke-width="16"/>
            <circle r="176" fill="none" stroke="#ffd60a" stroke-width="5" stroke-dasharray="3 9"/>
            <circle r="150" fill="none" stroke="#fff" stroke-width="5" stroke-linecap="round" stroke-dasharray="0.1 14"/>
            @for ($i = 0; $i < 16; $i++)
                <path d="{{ FestiveArt::petal(130, 30) }}" transform="rotate({{ $i * 22.5 }})" fill="{{ $i % 2 ? '#c9184a' : '#7b2cbf' }}" opacity="0.85"/>
            @endfor
            @for ($i = 0; $i < 8; $i++)
                <path d="{{ FestiveArt::petal(80, 26) }}" transform="rotate({{ $i * 45 + 22.5 }})" fill="#ff9f1c"/>
            @endfor
            <circle r="34" fill="#ffd60a"/>
        </g>
    </g>

    {{-- Diyos around the rangoli, larger in front --}}
    @foreach ([[44, 438, 0.62, 0.3], [356, 438, 0.62, 1.1], [26, 474, 0.82, 0.8], [374, 474, 0.82, 0.1], [116, 484, 0.92, 1.5], [284, 484, 0.92, 0.6], [200, 490, 1, 1.9]] as [$x, $y, $scale, $delay])
        <x-site.festive.diyo :x="$x" :y="$y" :scale="$scale" :delay="$delay"/>
    @endforeach

    {{-- Marigold garland along the top --}}
    <x-site.festive.garland :x1="-6" :x2="406" :y="-2" :droop="20" :count="26" :size="6.5"/>

    @foreach ([[60, 120, 0.6, 0.4], [340, 128, 0.7, 1.6], [112, 236, 0.5, 2.2], [292, 240, 0.55, 0.9], [36, 300, 0.45, 1.2], [366, 306, 0.5, 2.8]] as [$x, $y, $size, $delay])
        <x-site.festive.sparkle :x="$x" :y="$y" :size="$size" :delay="$delay" color="#ffe8a3"/>
    @endforeach
</svg>
