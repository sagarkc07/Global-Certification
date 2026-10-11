@props([
    'standard' => 'ISO',
    'place' => 'Kathmandu · Nepal',
])

@php
    $id = 'stamp-'.\Illuminate\Support\Str::random(8);
    $ink = '#b4202e';
    $font = "-apple-system, BlinkMacSystemFont, Inter, 'Segoe UI', sans-serif";
    $company = mb_strtoupper($site->string('company_name'));
@endphp

{{-- Our own rubber-stamp mark. Never draw the ISO or IAF logos here: those marks are trademarks we may not use. --}}
<svg {{ $attributes->class(['size-28' => ! $attributes->has('class')]) }} viewBox="0 0 200 200" role="img" aria-label="{{ __(':company: :standard certified, :place', ['company' => $site->string('company_name'), 'standard' => $standard, 'place' => $place]) }}">
    <defs>
        <path id="{{ $id }}-top" d="M26,100 A74,74 0 0,1 174,100" />
        <path id="{{ $id }}-bottom" d="M14,100 A86,86 0 0,0 186,100" />
        <filter id="{{ $id }}-ink" x="-5%" y="-5%" width="110%" height="110%">
            <feTurbulence type="fractalNoise" baseFrequency="0.9" numOctaves="2" seed="7" result="noise" />
            <feColorMatrix in="noise" type="matrix" values="0 0 0 0 0  0 0 0 0 0  0 0 0 0 0  0 0 0 -2.4 2.05" result="speckle" />
            <feComposite in="SourceGraphic" in2="speckle" operator="in" />
        </filter>
    </defs>

    <circle cx="100" cy="100" r="99" fill="#fffaf0" />
    <g filter="url(#{{ $id }}-ink)" fill="none" stroke="{{ $ink }}">
        <circle cx="100" cy="100" r="95" stroke-width="4" />
        <circle cx="100" cy="100" r="89" stroke-width="1.5" />
        <circle cx="100" cy="100" r="64" stroke-width="1.5" />

        <g fill="{{ $ink }}" stroke="none" font-family="{{ $font }}" font-weight="700">
            <text font-size="{{ mb_strlen($company) > 22 ? 10 : 12 }}" letter-spacing="1.2">
                <textPath href="#{{ $id }}-top" startOffset="50%" text-anchor="middle">{{ $company }}</textPath>
            </text>
            <text font-size="12" letter-spacing="3">
                <textPath href="#{{ $id }}-bottom" startOffset="50%" text-anchor="middle">{{ mb_strtoupper($place) }}</textPath>
            </text>
            <text x="24" y="104" font-size="11">&#9733;</text>
            <text x="166" y="104" font-size="11">&#9733;</text>

            <text x="100" y="80" text-anchor="middle" font-size="{{ mb_strlen($standard) > 8 ? 11 : 14 }}" letter-spacing="1.5">{{ $standard }}</text>
            <rect x="34" y="87" width="132" height="28" rx="2" />
            <text x="100" y="108" text-anchor="middle" font-size="19" letter-spacing="2.5" fill="#fff">{{ __('CERTIFIED') }}</text>
            <text x="100" y="131" text-anchor="middle" font-size="8" font-weight="600" letter-spacing="1.5">{{ __('MANAGEMENT SYSTEM') }}</text>
        </g>
    </g>
</svg>
