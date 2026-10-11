{{-- Holi (Fagu Purnima): the chir pole of Basantapur with streaming cloth, bursts of colour, the full moon and plates of gulal. --}}
<svg class="festive-scene festive-scene--holi" viewBox="0 0 400 250" aria-hidden="true" focusable="false">
    <x-site.festive.defs/>

    {{-- Full moon --}}
    <circle cx="330" cy="48" r="40" fill="#fff1b8" opacity="0.35" filter="url(#fs-blur-10)"/>
    <circle cx="330" cy="48" r="24" fill="#fff7d6"/>
    <path d="M322 40a4 4 0 1 0 0.1 0M338 56a3 3 0 1 0 0.1 0" fill="#f1e3a8"/>

    {{-- Bursts of colour powder (abir) --}}
    @foreach ([[92, 112, '#ff006e', 0], [308, 128, '#3a86ff', 0.5], [140, 52, '#ffbe0b', 1.1], [262, 54, '#06d6a0', 1.6], [48, 176, '#fb5607', 2.1], [356, 180, '#8338ec', 2.6], [200, 160, '#ff4fa3', 0.8]] as [$x, $y, $color, $delay])
        <g transform="translate({{ $x }} {{ $y }})">
            <g class="fs-burst" style="animation-delay: -{{ $delay }}s" fill="{{ $color }}">
                <circle r="38" filter="url(#fs-blur-10)"/>
                <circle cx="14" cy="-10" r="22" opacity="0.8" filter="url(#fs-blur-4)"/>
                @foreach ([[-40, -6], [-30, 26], [6, 40], [36, 24], [42, -16], [16, -40], [-20, -38]] as [$dx, $dy])
                    <circle cx="{{ $dx }}" cy="{{ $dy }}" r="2.6"/>
                @endforeach
            </g>
        </g>
    @endforeach

    {{-- Chir pole --}}
    <path d="M200 40V248" stroke="#7c4a1e" stroke-width="6" stroke-linecap="round"/>
    @foreach ([[-30, 10, -42, 152, '#ff006e'], [30, -10, 44, 160, '#ffbe0b'], [-52, 22, -66, 128, '#3a86ff'], [52, -22, 68, 134, '#06d6a0'], [-14, -6, -22, 176, '#fb5607'], [16, 6, 24, 170, '#8338ec'], [-72, 30, -88, 108, '#ff4fa3'], [72, -30, 90, 112, '#ffd166']] as $i => [$a, $b, $c, $length, $color])
        <path class="fs-hang" style="animation-delay: -{{ $i * 0.35 }}s" d="M200 46C{{ 200 + $a }} 80 {{ 200 - $b }} {{ 46 + $length * 0.55 }} {{ 200 + $c }} {{ 46 + $length }}" fill="none" stroke="{{ $color }}" stroke-width="6" stroke-linecap="round"/>
    @endforeach
    <path d="M186 44H214L200 26Z" fill="url(#fs-gold)"/>
    <circle cx="200" cy="24" r="4" fill="#ffd166"/>

    {{-- Brass plates heaped with gulal --}}
    @foreach ([[62, 236, '#ff006e'], [124, 242, '#ffbe0b'], [276, 242, '#06d6a0'], [338, 236, '#8338ec']] as [$x, $y, $color])
        <g transform="translate({{ $x }} {{ $y }})">
            <ellipse rx="30" ry="7" fill="url(#fs-gold)"/>
            <path d="M-22-2C-16-22 16-22 22-2Z" fill="{{ $color }}"/>
            <path d="M-12-12C-6-18 4-19 10-14" fill="none" stroke="#fff" stroke-opacity="0.35" stroke-width="2" stroke-linecap="round"/>
            <ellipse cy="1" rx="30" ry="4" fill="none" stroke="#b7791f" stroke-width="1.5"/>
        </g>
    @endforeach

    {{-- Water drops --}}
    @foreach ([[120, 30, '#3a86ff', 0], [282, 104, '#ff006e', 0.9], [32, 92, '#06d6a0', 1.7], [374, 112, '#ffbe0b', 0.4], [150, 228, '#8338ec', 1.3], [256, 224, '#fb5607', 2.2]] as [$x, $y, $color, $delay])
        <g transform="translate({{ $x }} {{ $y }})">
            <path class="fs-twinkle" style="animation-delay: -{{ $delay }}s" d="M0-7C3-2 4 1 4 3A4 4 0 0 1-4 3C-4 1-3-2 0-7Z" fill="{{ $color }}"/>
        </g>
    @endforeach
</svg>
