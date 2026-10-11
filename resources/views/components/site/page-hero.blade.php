@props([
    'eyebrow' => null,
    'title',
    'subtitle' => null,
    'breadcrumbs' => [],
])

<x-site.breadcrumb-schema :items="[...$breadcrumbs, ($eyebrow ?? $title) => url()->current()]" />

<section class="border-b border-black/[0.06] bg-paper">
    <div class="container-site py-5 sm:py-10 lg:py-12">
        <nav aria-label="{{ __('Breadcrumb') }}" class="hidden sm:block">
            <ol class="breadcrumb">
                <li><a href="{{ route('home') }}">{{ __('Home') }}</a></li>
                @foreach ($breadcrumbs as $label => $url)
                    <li aria-hidden="true"><x-site.icon name="chevron-right" class="size-3 opacity-50" /></li>
                    <li><a href="{{ $url }}">{{ $label }}</a></li>
                @endforeach
                <li aria-hidden="true"><x-site.icon name="chevron-right" class="size-3 opacity-50" /></li>
                <li aria-current="page" class="text-ink">{{ $eyebrow ?? $title }}</li>
            </ol>
        </nav>

        <div class="max-w-3xl sm:mt-5">
            @if ($eyebrow)
                <p class="label">{{ $eyebrow }}</p>
            @endif
            <h1 @class(['heading-xl', 'mt-2' => $eyebrow])>{{ $title }}</h1>
            @if ($subtitle)
                <p class="lead mt-2 max-w-2xl sm:mt-3">{{ $subtitle }}</p>
            @endif
            @isset($actions)
                <div class="mt-4 flex flex-wrap gap-2 sm:mt-5">{{ $actions }}</div>
            @endisset
        </div>
    </div>
</section>
