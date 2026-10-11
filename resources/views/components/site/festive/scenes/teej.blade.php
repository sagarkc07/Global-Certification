{{-- Teej: a red hibiscus opening over a mehendi pattern, Lord Shiva's crescent moon, a swinging jhula, red and green bangles and a pote necklace. --}}
@use('App\Support\FestiveArt')
<svg class="festive-scene festive-scene--teej" viewBox="0 0 400 250" aria-hidden="true" focusable="false">
    <x-site.festive.defs/>
    <defs>
        <radialGradient id="teej-petal" cx="50%" cy="100%" r="100%">
            <stop offset="0" stop-color="#6a040f"/>
            <stop offset="0.35" stop-color="#d00000"/>
            <stop offset="1" stop-color="#ff4d6d"/>
        </radialGradient>
    </defs>

    {{-- Lord Shiva's crescent moon --}}
    <g transform="translate(62 50)">
        <circle r="34" fill="#fde68a" opacity="0.3" filter="url(#fs-blur-10)"/>
        <path d="M2-22A22 22 0 1 0 2 22 17 17 0 1 1 2-22Z" fill="#fde68a"/>
    </g>
    <x-site.festive.sparkle :x="118" :y="26" :size="0.6" :delay="0.4" color="#fde68a"/>
    <x-site.festive.sparkle :x="26" :y="104" :size="0.5" :delay="1.5" color="#fde68a"/>
    <x-site.festive.sparkle :x="250" :y="40" :size="0.7" :delay="0.9" color="#ffccd5"/>

    {{-- Mehendi pattern drawing itself --}}
    <g transform="translate(160 122)" fill="none" stroke="#f4a261" stroke-opacity="0.55" stroke-width="1.3">
        <circle class="fs-draw" pathLength="1" r="78"/>
        <circle r="70" stroke-width="2.4" stroke-linecap="round" stroke-dasharray="0.1 7"/>
        @for ($i = 0; $i < 16; $i++)
            <path class="fs-draw" pathLength="1" style="animation-delay: {{ 0.3 + $i * 0.06 }}s" d="{{ FestiveArt::petal(76, 12) }}" transform="rotate({{ $i * 22.5 }})"/>
        @endfor
    </g>

    {{-- Hibiscus --}}
    <g transform="translate(160 122)">
        @foreach ([[-150, 0], [150, 0.2]] as [$angle, $delay])
            <g transform="rotate({{ $angle }})">
                <path class="fs-bloom" style="animation-delay: {{ $delay }}s" d="{{ FestiveArt::petal(78, 22) }}" fill="#2d6a4f"/>
            </g>
        @endforeach
        <g class="fs-bloom" style="animation-delay: 0.4s">
            <g class="fs-spin-slow">
                @for ($i = 0; $i < 5; $i++)
                    <g transform="rotate({{ $i * 72 }})">
                        <path d="{{ FestiveArt::roundPetal(58, 30) }}" fill="url(#teej-petal)"/>
                        <path d="M0-8V-46M0-14L-9-40M0-14L9-40" fill="none" stroke="#ffccd5" stroke-opacity="0.35"/>
                    </g>
                @endfor
                <circle r="9" fill="#7f1d1d"/>
                <path d="M0 0L26-34" stroke="#ffd166" stroke-width="2.6" stroke-linecap="round"/>
                @foreach ([[26, -36], [21, -38], [30, -32], [24, -31], [28, -40]] as [$sx, $sy])
                    <circle cx="{{ $sx }}" cy="{{ $sy }}" r="2.6" fill="#ffd166"/>
                @endforeach
            </g>
        </g>
    </g>

    {{-- Jhula (swing) decorated with marigolds --}}
    <g class="fs-jhula">
        <path d="M300-10V150M352-10V150" stroke="#a16207" stroke-width="2.2"/>
        @for ($y = 6; $y <= 138; $y += 16)
            <circle cx="300" cy="{{ $y }}" r="4.5" fill="{{ $y % 32 ? '#ffb703' : '#fb8500' }}"/>
            <circle cx="352" cy="{{ $y }}" r="4.5" fill="{{ $y % 32 ? '#fb8500' : '#ffb703' }}"/>
        @endfor
        <rect x="290" y="148" width="72" height="9" rx="3" fill="#92400e"/>
        <path d="M292 157h68" stroke="#ffd166" stroke-width="1.5"/>
    </g>

    {{-- Red and green bangles --}}
    <g transform="translate(326 226)" fill="none">
        @foreach ([['#c9184a', 5], ['#ffd166', 1.8], ['#2d6a4f', 5], ['#c9184a', 5], ['#ffd166', 1.8], ['#2d6a4f', 5], ['#c9184a', 5]] as $i => [$color, $width])
            <ellipse @if ($color === '#ffd166') class="fs-shine" style="animation-delay: -{{ $i * 0.3 }}s" @endif cy="{{ -$i * 6 }}" rx="30" ry="9" stroke="{{ $color }}" stroke-width="{{ $width }}"/>
        @endforeach
    </g>

    {{-- Pote necklace with a gold tilhari --}}
    @foreach (FestiveArt::along(40, 260, 204, 34, 30) as $i => $bead)
        <circle class="{{ $i % 4 === 0 ? 'fs-shine' : '' }}" style="animation-delay: -{{ $i * 0.15 }}s" cx="{{ $bead['x'] }}" cy="{{ $bead['y'] }}" r="3.4" fill="{{ $i % 2 ? '#2d6a4f' : '#52b788' }}"/>
    @endforeach
    <rect x="144" y="236" width="12" height="16" rx="5" fill="url(#fs-gold)"/>
</svg>
