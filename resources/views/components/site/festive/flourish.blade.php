{{-- Ornamental scrollwork above (or, flipped, below) a card title. Drawn in the current text colour. --}}
@props(['flip' => false])
<svg {{ $attributes->class(['festive-flourish', 'festive-flourish--flip' => $flip]) }} viewBox="0 0 240 24" aria-hidden="true" focusable="false">
    @foreach (['', 'translate(240 0) scale(-1 1)'] as $side)
        <g @if ($side) transform="{{ $side }}" @endif fill="none" stroke="currentColor" stroke-linecap="round">
            <path d="M129 12C139 3 151 3 159 9C165 14 173 15 177 10C180 6 176 2 172 5" stroke-width="1.8"/>
            <path d="M129 12C139 21 151 21 159 15" stroke-width="1.2"/>
            <path d="M160 12H226" stroke-width="1.4"/>
            <path d="M186 12C192 7 198 7 204 12C198 17 192 17 186 12Z" fill="currentColor" stroke="none"/>
            <circle cx="232" cy="12" r="2.4" fill="currentColor" stroke="none"/>
        </g>
    @endforeach
    <path d="M120 2L127 12 120 22 113 12Z" fill="currentColor"/>
    <circle cx="120" cy="12" r="2.2" fill="#fff" opacity="0.8"/>
</svg>
