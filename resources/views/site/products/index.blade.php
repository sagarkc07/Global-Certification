@php
    $category = $filters->category;
    $heading = $category?->name ?? __('Products & services');
    $activeChips = $filters->activeFilters();
@endphp

<x-layouts::site
    :title="$heading"
    :description="__('Shop smart TVs from Samsung, LG, Sony, TCL, Hisense and Xiaomi in Nepal, plus software, website and ISO documentation services. Filter by brand, size, resolution and price.')"
>
    <x-site.breadcrumb-schema :items="$category
        ? [__('Products') => route('products.index'), $category->name => route('products.index', ['category' => $category->slug])]
        : [__('Products') => route('products.index')]" />

    {{-- Header --}}
    <section class="border-b border-black/[0.06] bg-paper">
        <div class="container-site py-5 sm:py-8">
            <nav aria-label="{{ __('Breadcrumb') }}" class="hidden sm:block">
                <ol class="breadcrumb">
                    <li><a href="{{ route('home') }}">{{ __('Home') }}</a></li>
                    <li aria-hidden="true"><x-site.icon name="chevron-right" class="size-3 opacity-50" /></li>
                    @if ($category)
                        <li><a href="{{ route('products.index') }}">{{ __('Products') }}</a></li>
                        <li aria-hidden="true"><x-site.icon name="chevron-right" class="size-3 opacity-50" /></li>
                        <li aria-current="page" class="text-ink">{{ $category->name }}</li>
                    @else
                        <li aria-current="page" class="text-ink">{{ __('Products') }}</li>
                    @endif
                </ol>
            </nav>

            <div class="flex items-baseline justify-between gap-4 sm:mt-4">
                <h1 class="heading-xl">{{ $heading }}</h1>
                <p class="shrink-0 text-[14px] text-mute" aria-live="polite">
                    <span class="font-semibold text-ink">{{ $products->total() }}</span>
                    {{ trans_choice('{1} product|[0,*] products', $products->total()) }}
                </p>
            </div>

            @if ($categories->count() > 1)
                <nav class="mt-4" aria-label="{{ __('Product categories') }}">
                    <ul class="swipe-row">
                        @foreach ([null, ...$categories] as $tab)
                            @php($isActive = $tab === null ? $category === null : $category?->is($tab))
                            <li>
                                <a
                                    href="{{ route('products.index', $tab ? ['category' => $tab->slug] : []) }}"
                                    class="chip whitespace-nowrap aria-[current=page]:bg-ink aria-[current=page]:text-white aria-[current=page]:ring-ink"
                                    @if ($isActive) aria-current="page" @endif
                                >
                                    @if ($tab)
                                        <x-site.icon :name="$tab->icon" class="size-4 opacity-70" />
                                    @endif
                                    {{ $tab?->name ?? __('All') }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </nav>
            @endif
        </div>
    </section>

    <section class="container-site grid grid-cols-1 pb-16 lg:grid-cols-12 lg:gap-8 lg:pt-8 lg:pb-24">
        <input type="checkbox" id="filters-toggle" class="sr-only" aria-controls="filters" aria-label="{{ __('Show filters') }}">
        <label for="filters-toggle" class="filter-backdrop" aria-hidden="true"></label>

        {{-- Filters: a bottom sheet on phones, a sticky sidebar on desktop --}}
        <aside class="lg:col-span-3" aria-label="{{ __('Filters') }}">
            <form
                id="filters"
                method="GET"
                action="{{ route('products.index') }}"
                class="filter-sheet lg:sticky lg:rounded-2xl lg:bg-white lg:ring-1 lg:ring-black/[0.07] lg:top-20 lg:max-h-[calc(100vh-100px)] lg:overflow-y-auto lg:overscroll-contain lg:p-2"
                data-auto-submit
                autocomplete="off"
                role="search"
            >
                @if ($category)
                    <input type="hidden" name="category" value="{{ $category->slug }}">
                @endif

                <div class="flex items-center justify-between border-b border-black/[0.06] px-4 py-3 lg:hidden">
                    <p class="text-[16px] font-semibold">{{ __('Filters') }}</p>
                    <label for="filters-toggle" class="btn-icon size-9 cursor-pointer bg-black/[0.05]">
                        <x-site.icon name="x" class="size-5" />
                        <span class="sr-only">{{ __('Close filters') }}</span>
                    </label>
                </div>

                <div class="flex-1 overflow-y-auto overscroll-contain lg:overflow-visible">
                    <div class="p-3 lg:p-2">
                        <label for="filter-q" class="sr-only">{{ __('Search') }}</label>
                        <div class="relative">
                            <x-site.icon name="search" class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-mute" />
                            <input id="filter-q" type="search" name="q" value="{{ $filters->search }}" placeholder="{{ __('Search model or brand') }}" class="field-input bg-paper py-2 pl-10" maxlength="100">
                            <button type="submit" class="sr-only">{{ __('Search') }}</button>
                        </div>
                    </div>

                    @if ($inStockCount > 0 || $filters->inStock)
                        <label class="facet-option mx-2 mb-1 font-medium">
                            <input type="checkbox" name="in_stock" value="1" class="checkbox" @checked($filters->inStock)>
                            <span class="flex-1">{{ __('In stock only') }}</span>
                            <span class="facet-count">{{ $inStockCount }}</span>
                        </label>
                    @endif

                    @foreach ($facets as $key => $facet)
                        <details class="group/facet border-t border-black/[0.06]" @if ($loop->index < 3 || collect($facet['options'])->contains('checked', true)) open @endif>
                            <summary class="flex cursor-pointer list-none items-center justify-between px-4 py-3 text-[14px] font-semibold text-ink [&::-webkit-details-marker]:hidden lg:text-[13px]">
                                <span class="flex items-center gap-2">
                                    {{ $facet['title'] }}
                                    @php($selected = collect($facet['options'])->where('checked', true)->count())
                                    @if ($selected)
                                        <span class="inline-flex size-[18px] items-center justify-center rounded-md bg-accent-500 text-[10px] text-white">{{ $selected }}</span>
                                    @endif
                                </span>
                                <x-site.icon name="chevron-down" class="size-4 text-mute transition-transform duration-200 group-open/facet:rotate-180" />
                            </summary>

                            <fieldset class="px-2 pb-3">
                                <legend class="sr-only">{{ $facet['title'] }}</legend>

                                @if ($key === 'size')
                                    <div class="flex flex-wrap gap-1.5 px-2">
                                        @foreach ($facet['options'] as $option)
                                            <label class="chip">
                                                <input type="checkbox" name="size[]" value="{{ $option['value'] }}" class="sr-only" @checked($option['checked'])>
                                                {{ $option['label'] }}
                                                <span class="text-[11px] opacity-50 tabular-nums">{{ $option['count'] }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="grid grid-cols-2 lg:grid-cols-1">
                                        @if (! $facet['multiple'])
                                            <label class="facet-option">
                                                <input type="radio" name="{{ $facet['name'] }}" value="" class="checkbox rounded-full" @checked(collect($facet['options'])->doesntContain('checked', true))>
                                                <span class="flex-1">{{ __('Any') }}</span>
                                            </label>
                                        @endif
                                        @foreach ($facet['options'] as $option)
                                            <label class="facet-option">
                                                <input
                                                    type="{{ $facet['multiple'] ? 'checkbox' : 'radio' }}"
                                                    name="{{ $facet['name'] }}{{ $facet['multiple'] ? '[]' : '' }}"
                                                    value="{{ $option['value'] }}"
                                                    @class(['checkbox', 'rounded-full' => ! $facet['multiple']])
                                                    @checked($option['checked'])
                                                >
                                                <span class="min-w-0 flex-1 truncate">{{ $option['label'] }}</span>
                                                <span class="facet-count">{{ $option['count'] }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                @endif
                            </fieldset>
                        </details>
                    @endforeach
                </div>

                <div class="grid grid-cols-2 gap-2 border-t border-black/[0.06] p-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] lg:hidden">
                    <a href="{{ route('products.index', $category ? ['category' => $category->slug] : []) }}" class="btn btn-secondary">{{ __('Clear all') }}</a>
                    <button type="submit" class="btn btn-primary">{{ __('Show results') }}</button>
                </div>

                <div class="hidden items-center justify-between gap-3 border-t border-black/[0.06] p-3 lg:flex">
                    <button type="submit" class="btn btn-primary btn-sm" data-submit-fallback>{{ __('Apply filters') }}</button>
                    @if ($filters->hasActiveFilters())
                        <a href="{{ route('products.index', $category ? ['category' => $category->slug] : []) }}" class="text-[13px] font-medium text-accent-600 hover:text-accent-700">{{ __('Clear all filters') }}</a>
                    @endif
                </div>
            </form>
        </aside>

        {{-- Results --}}
        <div class="lg:col-span-9">
            <div class="sticky top-14 z-20 -mx-4 flex items-center justify-between gap-2 border-b border-black/[0.06] bg-white/95 px-4 py-2 sm:-mx-6 sm:px-6 lg:static lg:mx-0 lg:border-0 lg:bg-transparent lg:p-0">
                <label for="filters-toggle" class="btn btn-secondary btn-sm cursor-pointer lg:hidden">
                    <x-site.icon name="filter" class="size-4" />
                    {{ __('Filters') }}
                    @if ($activeChips)
                        <span class="inline-flex min-w-5 items-center justify-center rounded-md bg-accent-500 px-1.5 text-[11px] font-semibold text-white">{{ count($activeChips) }}</span>
                    @endif
                </label>
                <p class="hidden text-[14px] text-mute lg:block">{{ __('Genuine products with official warranty and local support.') }}</p>

                <div class="flex min-w-0 items-center gap-2">
                    <label for="sort" class="hidden text-[13px] text-mute sm:block">{{ __('Sort by') }}</label>
                    <select id="sort" name="sort" form="filters" class="field-input field-select h-9 w-auto min-w-0 py-0 pl-3 font-medium" data-submit-on-change>
                        @foreach (\App\Support\ProductFilters::SORTS as $value => $label)
                            <option value="{{ $value }}" @selected($filters->sort === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <button type="submit" form="filters" class="btn btn-secondary btn-sm" data-submit-fallback>{{ __('Sort') }}</button>
                </div>
            </div>

            @if ($activeChips)
                <ul class="mt-3 flex flex-wrap gap-1.5 lg:mt-4" aria-label="{{ __('Active filters') }}">
                    @foreach ($activeChips as $chip)
                        <li>
                            <a href="{{ $chip['url'] }}" class="inline-flex h-8 items-center gap-1 rounded-md bg-accent-50 pr-2 pl-2.5 text-[13px] font-medium text-accent-700 transition-colors hover:bg-accent-100">
                                {{ $chip['label'] }}
                                <x-site.icon name="x" class="size-3.5" />
                                <span class="sr-only">{{ __('Remove filter') }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif

            @if ($products->isNotEmpty())
                <div class="mt-4 grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-3">
                    @foreach ($products as $product)
                        <x-site.product-card :product="$product" heading-level="h2" />
                    @endforeach
                </div>

                <div class="mt-10">
                    {{ $products->links('site.partials.pagination') }}
                </div>
            @else
                <div class="card mt-4 px-5 py-12 text-center">
                    <span class="mx-auto inline-flex size-12 items-center justify-center rounded-xl bg-accent-50 text-accent-600"><x-site.icon name="search" class="size-6" /></span>
                    <h2 class="heading-md mt-4">{{ __('No products match these filters') }}</h2>
                    <p class="mx-auto mt-2 max-w-md text-[15px] text-mute">{{ __('Try removing a filter, or tell us what you are looking for and we will source it.') }}</p>
                    <div class="mt-6 grid grid-cols-2 gap-2 sm:inline-grid">
                        <a href="{{ route('products.index', $category ? ['category' => $category->slug] : []) }}" class="btn btn-secondary">{{ __('Clear filters') }}</a>
                        <a href="{{ route('contact', ['service' => 'smart_tv']) }}" class="btn btn-primary">{{ __('Ask our team') }}</a>
                    </div>
                </div>
            @endif
        </div>
    </section>
</x-layouts::site>
