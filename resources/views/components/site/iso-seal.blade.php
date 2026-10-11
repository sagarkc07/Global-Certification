@props([
    'number' => '9001',
    'color' => 'teal',
])

@php
    $palette = [
        'teal' => '#0f5e58',
        'navy' => '#111e33',
        'gold' => '#7a5a1c',
        'emerald' => '#14532d',
        'sky' => '#0c4a6e',
        'rose' => '#7f1d1d',
    ];
    $fill = $palette[$color] ?? $palette['teal'];
    $id = 'seal-'.\Illuminate\Support\Str::random(8);
@endphp

<svg {{ $attributes->class(['size-16' => ! $attributes->has('class')]) }} viewBox="0 0 120 120" role="img" aria-label="ISO {{ $number }}">
    <defs>
        <path id="{{ $id }}-ring" d="M60,60 m-41,0 a41,41 0 1,1 82,0 a41,41 0 1,1 -82,0" />
    </defs>
    <circle cx="60" cy="60" r="58" fill="{{ $fill }}" />
    <circle cx="60" cy="60" r="52" fill="none" stroke="#d4ad4f" stroke-opacity="0.8" stroke-width="1" />
    <text font-size="7.5" font-weight="600" letter-spacing="2" fill="#fff" fill-opacity="0.75" font-family="-apple-system, BlinkMacSystemFont, Inter, 'Segoe UI', sans-serif">
        <textPath href="#{{ $id }}-ring" textLength="252" lengthAdjust="spacing">CERTIFIED MANAGEMENT SYSTEM &#183; ISO {{ $number }} &#183;</textPath>
    </text>
    <circle cx="60" cy="60" r="29" fill="none" stroke="#fff" stroke-opacity="0.25" />
    <text x="60" y="54" text-anchor="middle" font-size="9" font-weight="600" letter-spacing="3" fill="#d4ad4f" font-family="-apple-system, BlinkMacSystemFont, Inter, 'Segoe UI', sans-serif">ISO</text>
    <text x="60" y="73" text-anchor="middle" font-size="{{ strlen((string) $number) > 4 ? 15 : 18 }}" font-weight="700" fill="#fff" font-family="-apple-system, BlinkMacSystemFont, Inter, 'Segoe UI', sans-serif">{{ $number }}</text>
</svg>
