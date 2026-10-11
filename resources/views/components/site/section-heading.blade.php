@props([
    'eyebrow' => null,
    'title',
    'subtitle' => null,
    'center' => false,
])

<div {{ $attributes->class(['max-w-2xl', 'mx-auto text-center' => $center]) }} data-reveal>
    @if ($eyebrow)
        <p class="label">{{ $eyebrow }}</p>
    @endif
    <h2 @class(['heading-lg', 'mt-2' => $eyebrow])>{{ $title }}</h2>
    @if ($subtitle)
        <p @class(['lead mt-2.5', 'mx-auto' => $center])>{{ $subtitle }}</p>
    @endif
</div>
