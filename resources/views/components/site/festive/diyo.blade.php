{{-- A clay oil lamp with a flickering flame, standing on (x, y). --}}
@props(['x' => 0, 'y' => 0, 'scale' => 1, 'delay' => 0])
<g transform="translate({{ $x }} {{ $y }}) scale({{ $scale }})">
    <ellipse class="fs-glow" style="animation-delay: -{{ $delay }}s" cx="0" cy="-20" rx="22" ry="24" fill="#ffb000" opacity="0.45" filter="url(#fs-blur-10)"/>
    <path d="M-25-2C-22 13 22 13 25-2Z" fill="url(#fs-bowl)"/>
    <path d="M-25-2C-23 3-20 6-16 8" fill="none" stroke="#f6b26b" stroke-opacity="0.5" stroke-width="1.2"/>
    <ellipse cx="0" cy="-2" rx="25" ry="4.6" fill="#f2a541"/>
    <ellipse cx="0" cy="-2.4" rx="19" ry="2.8" fill="#7a2e12"/>
    <path d="M14-3 Q24-6 27-3" fill="none" stroke="#f2a541" stroke-width="3" stroke-linecap="round"/>
    <g class="fs-flame" style="animation-delay: -{{ $delay }}s">
        <path d="M0-36C9-24 11-13 5-5 3-3-3-3-5-5-11-13-9-24 0-36Z" fill="url(#fs-flame)"/>
        <path d="M0-23C3-17 4-11 1.6-7 .6-6-.6-6-1.6-7-4-11-3-17 0-23Z" fill="#fffdf2"/>
    </g>
</g>
