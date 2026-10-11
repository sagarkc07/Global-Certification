{{-- A twinkling four-pointed star. --}}
@props(['x' => 0, 'y' => 0, 'size' => 1, 'delay' => 0, 'color' => '#ffd166'])
<g transform="translate({{ $x }} {{ $y }}) scale({{ $size }})">
    <path class="fs-twinkle" style="animation-delay: -{{ $delay }}s" d="M0-8L1.8-1.8 8 0 1.8 1.8 0 8-1.8 1.8-8 0-1.8-1.8Z" fill="{{ $color }}"/>
</g>
