@props([
    'images',
    'eyebrow' => null,
    'title' => null,
])

@php
    $photos = $images->filter(fn (\App\Models\GalleryImage $image): bool => $image->imageUrl() !== null)->values();
@endphp

@if ($photos->isNotEmpty())
    <section {{ $attributes->class(['section overflow-hidden']) }}>
        <div class="container-site">
            <x-site.section-heading center :eyebrow="$eyebrow ?? __('Gallery')" :title="$title ?? __('Moments from our audits and projects')" />
        </div>

        <div class="mt-2 sm:mt-4" data-gallery3d>
            <ul class="gallery-3d-track" data-gallery3d-track>
                @foreach ($photos as $photo)
                    @php([$width, $height] = $photo->dimensions())
                    <li class="gallery-3d-card" style="aspect-ratio: {{ $width }} / {{ $height }}">
                        <img src="{{ $photo->imageUrl() }}" alt="{{ $photo->title }}" width="{{ $width }}" height="{{ $height }}" loading="lazy" decoding="async" class="size-full object-cover">
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
@endif
