@props(['data'])

@php
    // Built in PHP: in a Blade echo, "@context" is compiled as the @context directive.
    $json = json_encode(['@context' => 'https://schema.org', ...$data], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
@endphp
<script type="application/ld+json">{!! $json !!}</script>
