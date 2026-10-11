{{-- Christmas and New Year: a tree with twinkling lights and a turning star, gifts and falling snow over the Himalaya. --}}
@use('App\Support\FestiveArt')
<svg class="festive-scene festive-scene--christmas-new-year" viewBox="0 0 400 250" aria-hidden="true" focusable="false">
    <x-site.festive.defs/>

    <path d="M0 210L52 170 90 190 140 146 180 176 230 138 276 172 320 150 400 196V250H0Z" fill="#fff" opacity="0.07"/>
    <path d="M140 146L128 157 135 155 141 161 147 155 152 158ZM230 138L218 149 225 147 231 153 237 147 243 150Z" fill="#fff" opacity="0.3"/>

    {{-- Tree --}}
    <g transform="translate(200 230)">
        <rect x="-8" y="-6" width="16" height="16" fill="#7c4a1e"/>
        <path d="M-74 0H74L0-66Z" fill="#1d7a4f"/>
        <path d="M-58-42H58L0-104Z" fill="#1f8a58"/>
        <path d="M-42-80H42L0-138Z" fill="#23a067"/>
        <path d="M-60-8Q0 8 60-14M-46-48Q0-34 46-54M-32-86Q0-74 30-92" fill="none" stroke="#f4d35e" stroke-opacity="0.7" stroke-width="1.6"/>
        @foreach ([[-44, -6, '#e63946'], [-14, 0, '#f4d35e'], [18, -4, '#4f9cf9'], [46, -10, '#e63946'], [-30, -44, '#4f9cf9'], [0, -40, '#e63946'], [30, -48, '#f4d35e'], [-16, -82, '#f4d35e'], [14, -86, '#4f9cf9'], [-28, -20, '#fff'], [34, -28, '#fff'], [0, -110, '#e63946']] as $i => [$x, $y, $color])
            <circle class="fs-twinkle" style="animation-delay: -{{ $i * 0.37 }}s" cx="{{ $x }}" cy="{{ $y }}" r="4" fill="{{ $color }}"/>
        @endforeach
        <g transform="translate(0 -146)">
            <circle r="22" fill="#f4d35e" opacity="0.45" filter="url(#fs-blur-10)"/>
            <path class="fs-spin" d="{{ FestiveArt::star(15, 6.5) }}" fill="url(#fs-gold)"/>
        </g>
    </g>

    {{-- Gifts --}}
    @foreach ([[104, 216, 34, 28, '#e63946', '#f4d35e'], [282, 222, 28, 22, '#2a9d8f', '#fff'], [310, 214, 22, 30, '#f4d35e', '#e63946']] as [$x, $y, $width, $height, $box, $ribbon])
        <g transform="translate({{ $x }} {{ $y }})">
            <rect x="{{ -$width / 2 }}" width="{{ $width }}" height="{{ $height }}" rx="2" fill="{{ $box }}"/>
            <path d="M0 0V{{ $height }}M{{ -$width / 2 }} {{ $height / 2 }}H{{ $width / 2 }}" stroke="{{ $ribbon }}" stroke-width="3"/>
            <path d="M0 0C-8-9-14-2-6 0M0 0C8-9 14-2 6 0" fill="none" stroke="{{ $ribbon }}" stroke-width="2.4"/>
        </g>
    @endforeach

    {{-- Fairy lights --}}
    @php($bulbs = FestiveArt::along(-6, 406, 8, 34, 21))
    <path d="M-6 8Q200 68 406 8" fill="none" stroke="#1d3b2a" stroke-width="1.5"/>
    @foreach ($bulbs as $i => $bulb)
        <g transform="translate({{ $bulb['x'] }} {{ $bulb['y'] + 5 }})">
            <circle class="fs-twinkle" style="animation-delay: -{{ ($i % 4) * 0.6 }}s" r="4.2" fill="{{ ['#e63946', '#f4d35e', '#4f9cf9', '#2a9d8f'][$i % 4] }}"/>
        </g>
    @endforeach

    {{-- Snow --}}
    @foreach ([[24, 0], [64, 2.4], [110, 1.1], [150, 3.5], [250, 0.6], [292, 2.9], [338, 1.7], [378, 4.2], [190, 4.8], [40, 5.4], [356, 0.3], [226, 3.1], [86, 6.1], [316, 5.2], [170, 1.9], [272, 4.5]] as [$x, $delay])
        <circle class="fs-snow" style="animation-delay: -{{ $delay }}s" cx="{{ $x }}" cy="0" r="{{ 2.2 + ($x % 3) * 0.7 }}" fill="#fff"/>
    @endforeach
</svg>
