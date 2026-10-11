@props(['product', 'headingLevel' => 'h3'])

{{-- Compact enough to sit two per row on a phone. --}}
<article {{ $attributes->merge(['class' => 'card card-hover group relative flex flex-col overflow-hidden']) }} data-reveal>
    <div class="relative aspect-[4/3] overflow-hidden bg-paper">
        @if ($product->imageUrl())
            <img src="{{ $product->imageUrl() }}" alt="" width="1024" height="768" loading="lazy" decoding="async" class="size-full object-cover transition-transform duration-500 group-hover:scale-[1.03]">
        @else
            <div class="flex size-full items-center justify-center text-black/20">
                <x-site.icon :name="$product->category->icon" class="size-10" />
            </div>
        @endif
        @if ($product->is_featured)
            <span class="absolute top-2 left-2 rounded-md bg-white/90 px-1.5 py-0.5 text-[11px] font-semibold text-ink">{{ __('Popular') }}</span>
        @endif
    </div>

    <div class="flex flex-1 flex-col p-3 sm:p-4">
        <p class="truncate text-[11px] text-mute sm:text-[12px]">{{ $product->brand ?? $product->category->name }}</p>
        <{{ $headingLevel }} class="mt-0.5 line-clamp-2 text-[14px] leading-snug font-semibold sm:text-[15px]">
            <a href="{{ route('products.show', $product) }}" class="after:absolute after:inset-0">{{ $product->name }}</a>
        </{{ $headingLevel }}>

        @if ($product->keySpecs())
            <p class="mt-1 line-clamp-1 text-[13px] text-mute max-sm:hidden">{{ implode(' · ', $product->keySpecs()) }}</p>
        @elseif ($product->short_description)
            <p class="mt-1 line-clamp-2 text-[13px] text-mute max-sm:hidden">{{ $product->short_description }}</p>
        @endif

        <div class="mt-auto pt-2.5">
            <p @class(['text-[15px] font-semibold sm:text-[16px]', 'text-[13px] font-medium text-mute sm:text-[14px]' => ! $product->hasPrice()])>{{ $product->formattedPrice() }}</p>
            @if ($product->isTv() || $product->stock_status !== \App\Enums\StockStatus::InStock)
                <p @class(['mt-0.5 flex items-center gap-1.5 text-[12px]', 'text-emerald-700' => $product->stock_status->isAvailable(), 'text-mute' => ! $product->stock_status->isAvailable()])>
                    <span @class(['size-1.5 rounded-full', 'bg-emerald-500' => $product->stock_status->isAvailable(), 'bg-black/30' => ! $product->stock_status->isAvailable()])></span>
                    {{ $product->stock_status->getLabel() }}
                </p>
            @elseif ($product->price_note)
                <p class="mt-0.5 truncate text-[12px] text-mute">{{ $product->price_note }}</p>
            @endif
        </div>
    </div>
</article>
