@php
    $links = [
        ['route' => 'clients.index', 'match' => ['clients.*'], 'label' => __('Clients')],
        ['route' => 'team.index', 'match' => ['team.*'], 'label' => __('About us')],
        ['route' => 'contact', 'match' => ['contact'], 'label' => __('Contact')],
    ];
    $isoActive = request()->routeIs('iso.*', 'iso-requests.*');
    $productsActive = request()->routeIs('products.*', 'orders.*');
@endphp

<header data-nav class="site-header">
    <div class="container-site nav-bar">
        <x-site.logo />

        <nav class="hidden flex-1 lg:ml-6 lg:block xl:ml-12" aria-label="{{ __('Main') }}">
            <ul class="flex items-center gap-0.5">
                <li>
                    <a href="{{ route('home') }}" class="nav-link" @if (request()->routeIs('home')) aria-current="page" @endif>{{ __('Home') }}</a>
                </li>
                <li class="relative" data-dropdown>
                    <a href="{{ route('iso.index') }}" class="nav-link" data-dropdown-trigger aria-expanded="false" aria-haspopup="true" @if ($isoActive) aria-current="page" @endif>
                        {{ __('ISO Certification') }}
                        <x-site.icon name="chevron-down" class="size-3 opacity-50" />
                    </a>
                    <div class="dropdown-panel">
                        <div class="dropdown-card w-[480px]">
                            <p class="px-3 pt-1.5 pb-1 text-[11px] font-semibold tracking-[0.06em] text-mute uppercase">{{ __('Standards we certify') }}</p>
                            <div class="grid grid-cols-2">
                                @foreach ($menuStandards as $standard)
                                    <a href="{{ route('iso.show', $standard) }}" class="menu-item">
                                        <x-site.iso-seal :number="$standard->sealNumber()" :color="$standard->color" class="size-8 shrink-0" />
                                        <span class="min-w-0">
                                            <span class="block text-[14px] font-semibold">{{ $standard->code }}</span>
                                            <span class="block truncate text-[12px] text-mute">{{ $standard->name }}</span>
                                        </span>
                                    </a>
                                @endforeach
                            </div>
                            <div class="mt-1 flex items-center justify-between border-t border-black/[0.06] px-3 pt-2.5 pb-1">
                                <a href="{{ route('iso.index') }}" class="link-arrow text-[14px]">{{ __('How certification works') }} <x-site.icon name="arrow-right" class="size-4" /></a>
                                <a href="{{ route('iso-requests.create') }}" class="btn btn-primary btn-sm">{{ __('Get a quote') }}</a>
                            </div>
                        </div>
                    </div>
                </li>

                <li class="relative" data-dropdown>
                    <a href="{{ route('products.index') }}" class="nav-link" data-dropdown-trigger aria-expanded="false" aria-haspopup="true" @if ($productsActive) aria-current="page" @endif>
                        {{ __('Products & services') }}
                        <x-site.icon name="chevron-down" class="size-3 opacity-50" />
                    </a>
                    <div class="dropdown-panel">
                        <div class="dropdown-card w-[300px]">
                            @foreach ($menuCategories as $category)
                                <a href="{{ route('products.index', ['category' => $category->slug]) }}" class="menu-item">
                                    <span class="app-icon size-8 rounded-lg">
                                        <x-site.icon :name="$category->icon" class="size-4" />
                                    </span>
                                    <span class="flex-1 text-[14px] font-medium">{{ $category->name }}</span>
                                    <span class="text-[12px] text-mute tabular-nums">{{ $category->products_count }}</span>
                                </a>
                            @endforeach
                            <a href="{{ route('products.index') }}" class="mt-1 flex items-center justify-between border-t border-black/[0.06] px-3 pt-2.5 pb-1.5 text-[14px] font-medium text-accent-600 hover:text-accent-700">
                                {{ __('View all products') }}
                                <x-site.icon name="arrow-right" class="size-4" />
                            </a>
                        </div>
                    </div>
                </li>

                @foreach ($links as $link)
                    <li>
                        <a href="{{ route($link['route']) }}" class="nav-link" @if (request()->routeIs(...$link['match'])) aria-current="page" @endif>{{ $link['label'] }}</a>
                    </li>
                @endforeach
            </ul>
        </nav>

        <div class="flex items-center gap-1">
            <a href="{{ route('iso-requests.create') }}" class="btn btn-primary btn-sm ml-1 h-9 px-3.5 max-[379px]:hidden">{{ __('Get a quote') }}</a>

            <button type="button" data-menu-toggle aria-expanded="false" aria-controls="mobile-menu" class="group btn-icon -mr-2 text-ink hover:bg-black/[0.05] lg:hidden">
                <span class="sr-only">{{ __('Menu') }}</span>
                <x-site.icon name="menu" class="size-6 group-aria-expanded:hidden" />
                <x-site.icon name="x" class="hidden size-6 group-aria-expanded:block" />
            </button>
        </div>
    </div>

    {{-- Mobile menu --}}
    <div id="mobile-menu" data-menu hidden class="max-h-[calc(100dvh-56px)] overflow-y-auto overscroll-contain border-t border-black/[0.06] bg-white lg:hidden">
        <div class="container-site py-2">
            <a href="{{ route('home') }}" class="flex items-center justify-between border-b border-black/[0.06] py-3.5 text-[16px] font-semibold" @if (request()->routeIs('home')) aria-current="page" @endif>
                {{ __('Home') }}
                <x-site.icon name="chevron-right" class="size-4 text-mute" />
            </a>
            <details class="group border-b border-black/[0.06]" @if ($isoActive) open @endif>
                <summary class="flex cursor-pointer list-none items-center justify-between py-3.5 text-[16px] font-semibold [&::-webkit-details-marker]:hidden">
                    {{ __('ISO Certification') }}
                    <x-site.icon name="chevron-down" class="size-4 text-mute transition-transform group-open:rotate-180" />
                </summary>
                <div class="grid grid-cols-2 gap-1 pb-3">
                    @foreach ($menuStandards as $standard)
                        <a href="{{ route('iso.show', $standard) }}" class="flex items-center gap-2 rounded-lg bg-paper px-2.5 py-2 text-[14px] font-medium">
                            <x-site.iso-seal :number="$standard->sealNumber()" :color="$standard->color" class="size-7 shrink-0" />
                            <span class="truncate">{{ $standard->code }}</span>
                        </a>
                    @endforeach
                    <a href="{{ route('iso.index') }}" class="col-span-2 flex items-center gap-1 px-1 pt-2 text-[14px] font-medium text-accent-600">{{ __('How certification works') }} <x-site.icon name="arrow-right" class="size-4" /></a>
                </div>
            </details>
            <details class="group border-b border-black/[0.06]" @if ($productsActive) open @endif>
                <summary class="flex cursor-pointer list-none items-center justify-between py-3.5 text-[16px] font-semibold [&::-webkit-details-marker]:hidden">
                    {{ __('Products & services') }}
                    <x-site.icon name="chevron-down" class="size-4 text-mute transition-transform group-open:rotate-180" />
                </summary>
                <div class="grid gap-0.5 pb-3">
                    @foreach ($menuCategories as $category)
                        <a href="{{ route('products.index', ['category' => $category->slug]) }}" class="flex items-center gap-3 rounded-lg px-1 py-2 text-[15px]">
                            <span class="app-icon size-8 rounded-lg"><x-site.icon :name="$category->icon" class="size-4" /></span>
                            <span class="flex-1">{{ $category->name }}</span>
                            <span class="text-[12px] text-mute">{{ $category->products_count }}</span>
                        </a>
                    @endforeach
                    <a href="{{ route('products.index') }}" class="flex items-center gap-1 px-1 pt-2 text-[14px] font-medium text-accent-600">{{ __('View all products') }} <x-site.icon name="arrow-right" class="size-4" /></a>
                </div>
            </details>
            @foreach ($links as $link)
                <a href="{{ route($link['route']) }}" class="flex items-center justify-between border-b border-black/[0.06] py-3.5 text-[16px] font-semibold" @if (request()->routeIs(...$link['match'])) aria-current="page" @endif>
                    {{ $link['label'] }}
                    <x-site.icon name="chevron-right" class="size-4 text-mute" />
                </a>
            @endforeach

            <div class="py-4">
                <a href="{{ route('iso-requests.create') }}" class="btn btn-primary w-full">{{ __('Get a quote') }}</a>
            </div>
        </div>
    </div>
</header>
