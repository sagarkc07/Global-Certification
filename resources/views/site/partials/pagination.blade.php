@if ($paginator->hasPages())
    <nav class="flex items-center justify-between gap-4" aria-label="{{ __('Product pages') }}">
        @if ($paginator->onFirstPage())
            <span class="btn btn-secondary btn-sm pointer-events-none opacity-40" aria-disabled="true"><x-site.icon name="arrow-left" class="size-4" /> {{ __('Previous') }}</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="btn btn-secondary btn-sm"><x-site.icon name="arrow-left" class="size-4" /> {{ __('Previous') }}</a>
        @endif

        <ul class="hidden items-center gap-1 rounded-full bg-black/[0.04] p-1 sm:flex">
            @foreach ($elements as $element)
                @if (is_string($element))
                    <li class="px-2 text-mute">{{ $element }}</li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        <li>
                            @if ($page == $paginator->currentPage())
                                <span class="inline-flex size-8 items-center justify-center rounded-full bg-white text-[13px] font-semibold text-ink shadow-soft" aria-current="page">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" class="inline-flex size-8 items-center justify-center rounded-full text-[13px] text-mute transition-colors hover:bg-white/70 hover:text-ink" aria-label="{{ __('Go to page :page', ['page' => $page]) }}">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach
        </ul>

        <p class="text-[13px] text-mute sm:hidden">{{ __('Page :current of :last', ['current' => $paginator->currentPage(), 'last' => $paginator->lastPage()]) }}</p>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="btn btn-secondary btn-sm">{{ __('Next') }} <x-site.icon name="arrow-right" class="size-4" /></a>
        @else
            <span class="btn btn-secondary btn-sm pointer-events-none opacity-40" aria-disabled="true">{{ __('Next') }} <x-site.icon name="arrow-right" class="size-4" /></span>
        @endif
    </nav>
@endif
