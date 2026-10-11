{{-- A swaying string of marigolds (sayapatri) hung between (x1, y) and (x2, y). --}}
@use('App\Support\FestiveArt')
@props(['x1', 'x2', 'y' => 8, 'droop' => 30, 'count' => 13, 'delay' => 0, 'size' => 7.5])
<g class="fs-swing" style="animation-delay: {{ $delay }}s">
    <path d="M{{ $x1 }} {{ $y }}Q{{ ($x1 + $x2) / 2 }} {{ $y + 2 * $droop }} {{ $x2 }} {{ $y }}" fill="none" stroke="#3f6212" stroke-width="1.5"/>
    @foreach (FestiveArt::along($x1, $x2, $y, $droop, $count) as $i => $point)
        <g transform="translate({{ $point['x'] }} {{ $point['y'] }})">
            @if ($i % 3 === 1)
                <path d="M0 0C-5-3-12-1-14 4 -8 5-3 3 0 0Z" fill="#4d7c0f"/>
            @endif
            <circle r="{{ $size }}" fill="{{ $i % 2 ? '#ffb703' : '#fb8500' }}"/>
            <circle r="{{ $size * 0.68 }}" fill="{{ $i % 2 ? '#ffd166' : '#ffa62b' }}"/>
            <circle r="{{ $size * 0.3 }}" fill="#b45309"/>
        </g>
    @endforeach
</g>
