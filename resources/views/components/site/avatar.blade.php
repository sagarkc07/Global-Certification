@props([
    'name',
    'src' => null,
])

@php
    $initials = collect(preg_split('/\s+/', trim($name)) ?: [])
        ->filter()
        ->map(fn (string $part): string => mb_substr($part, 0, 1))
        ->take(2)
        ->join('');
@endphp

@if ($src)
    <img src="{{ $src }}" alt="{{ $name }}" loading="lazy" decoding="async" {{ $attributes->merge(['class' => 'size-12 rounded-full object-cover']) }}>
@else
    <span {{ $attributes->merge(['class' => 'inline-flex size-12 items-center justify-center rounded-full bg-paper font-semibold text-ink/60 ring-1 ring-black/[0.06]']) }} aria-hidden="true">
        {{ mb_strtoupper($initials) }}
    </span>
@endif
