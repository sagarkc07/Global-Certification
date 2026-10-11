{{-- Any other occasion: a glowing star over two diyos, under a marigold garland. --}}
@use('App\Support\FestiveArt')
<svg class="festive-scene festive-scene--celebration" viewBox="0 0 400 250" aria-hidden="true" focusable="false">
    <x-site.festive.defs/>

    @foreach ([[48, 96, 0.8, 0], [140, 58, 0.5, 1.2], [268, 60, 0.6, 0.6], [356, 104, 0.8, 1.9], [92, 176, 0.5, 2.4], [312, 180, 0.5, 0.9]] as [$x, $y, $size, $delay])
        <x-site.festive.sparkle :x="$x" :y="$y" :size="$size" :delay="$delay"/>
    @endforeach

    <g transform="translate(200 128)">
        <g class="fs-pulse"><circle r="84" fill="#4f9cf9" opacity="0.35" filter="url(#fs-blur-10)"/></g>
        <g class="fs-spin" stroke="#ffd166" stroke-opacity="0.45" stroke-width="2" stroke-linecap="round">
            @foreach (FestiveArt::rays(28, 52, 84) as $i => $ray)
                <line x1="{{ $ray['x1'] }}" y1="{{ $ray['y1'] }}" x2="{{ $ray['x2'] }}" y2="{{ $ray['y2'] }}" @if ($i % 2) stroke-opacity="0.2" @endif/>
            @endforeach
        </g>
        <g class="fs-bloom">
            <path d="{{ FestiveArt::star(40, 17) }}" fill="url(#fs-gold)" stroke="#fff3c4" stroke-width="1.5" stroke-linejoin="round"/>
        </g>
    </g>

    <x-site.festive.diyo :x="108" :y="226"/>
    <x-site.festive.diyo :x="292" :y="226" :delay="0.8"/>
    <x-site.festive.garland :x1="-6" :x2="406" :y="6" :droop="36" :count="24"/>
</svg>
