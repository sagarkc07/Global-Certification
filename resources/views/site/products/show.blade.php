@php
    $images = $product->imageUrls();
    $specs = $product->specificationTable();
    $service = $product->category->enquiryService();
    $phone = $site->string('contact_phone');
    $assurances = $product->isTv() || $service === \App\Enums\EnquiryService::SmartTv
        ? [
            ['truck', __('Delivery and wall mounting'), __('Free inside Kathmandu valley on orders above Rs. 50,000.')],
            ['shield-check', __('Official brand warranty'), __('Genuine stock, serviced by authorised centres.')],
            ['banknotes', __('Pay offline'), __('Bank transfer, eSewa, Khalti or cash on delivery.')],
        ]
        : [
            ['users', __('Free consultation'), __('Talk through your requirements with a specialist.')],
            ['document', __('Written, fixed quotation'), __('Scope, timeline and price agreed before we start.')],
            ['wrench', __('Support after launch'), __('Maintenance and training from the same team.')],
        ];
    $hasOverview = $product->description || ! empty($product->highlights);
    $tabs = array_filter([
        'overview' => $hasOverview ? __('Overview') : null,
        'specs' => $specs ? __('Specifications') : null,
    ]);
    $orderLabel = $product->hasPrice() && $product->stock_status !== \App\Enums\StockStatus::OutOfStock ? __('Order now') : __('Request a quote');
    $whatsapp = $site->whatsappUrl(__('Hello, I am interested in the :product (:url). Could you tell me more about availability and pricing?', [
        'product' => $product->name,
        'url' => route('products.show', $product),
    ]));
    $productSchema = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $product->name,
        'description' => $product->short_description,
        'image' => $images ?: null,
        'sku' => $product->model_number,
        'brand' => $product->brand ? ['@type' => 'Brand', 'name' => $product->brand] : null,
        'offers' => $product->hasPrice() ? [
            '@type' => 'Offer',
            'priceCurrency' => 'NPR',
            'price' => $product->price,
            'availability' => $product->stock_status->isAvailable() ? 'https://schema.org/InStock' : 'https://schema.org/PreOrder',
            'url' => route('products.show', $product),
        ] : null,
    ]);
@endphp

<x-layouts::site
    :title="$product->name"
    :description="$product->short_description"
    :image="$images[0] ?? null"
>
    @push('head')
        <script type="application/ld+json">{!! json_encode($productSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    @endpush
    <x-site.breadcrumb-schema :items="[
        __('Products') => route('products.index'),
        $product->category->name => route('products.index', ['category' => $product->category->slug]),
        $product->name => route('products.show', $product),
    ]" />

    <div class="container-site hidden pt-6 sm:block">
        <nav aria-label="{{ __('Breadcrumb') }}">
            <ol class="breadcrumb">
                <li><a href="{{ route('home') }}">{{ __('Home') }}</a></li>
                <li aria-hidden="true"><x-site.icon name="chevron-right" class="size-3 opacity-50" /></li>
                <li><a href="{{ route('products.index') }}">{{ __('Products') }}</a></li>
                <li aria-hidden="true"><x-site.icon name="chevron-right" class="size-3 opacity-50" /></li>
                <li><a href="{{ route('products.index', ['category' => $product->category->slug]) }}">{{ $product->category->name }}</a></li>
                <li aria-hidden="true"><x-site.icon name="chevron-right" class="size-3 opacity-50" /></li>
                <li aria-current="page" class="max-w-[220px] truncate text-ink">{{ $product->name }}</li>
            </ol>
        </nav>
    </div>

    <section class="container-site grid grid-cols-1 gap-5 pb-10 sm:pt-5 lg:grid-cols-12 lg:gap-12 lg:pb-14">
        {{-- Gallery --}}
        <div class="-mx-4 sm:mx-0 lg:col-span-7" data-gallery>
            <div class="relative aspect-[4/3] overflow-hidden bg-paper sm:rounded-2xl sm:ring-1 sm:ring-black/[0.05]">
                @if ($images)
                    <img src="{{ $images[0] }}" alt="{{ $product->name }}" width="1024" height="768" decoding="async" fetchpriority="high" class="size-full object-cover" data-gallery-main>
                @else
                    <div class="flex size-full items-center justify-center text-black/20">
                        <x-site.icon :name="$product->category->icon" class="size-16" />
                    </div>
                @endif
                @if ($product->is_featured)
                    <span class="badge absolute top-3 left-3 bg-white/90 font-semibold text-ink">{{ __('Popular') }}</span>
                @endif
            </div>

            @if (count($images) > 1)
                <ul class="swipe-row mt-2 px-4 sm:mx-0 sm:px-0">
                    @foreach ($images as $url)
                        <li>
                            <button
                                type="button"
                                class="block aspect-[4/3] w-20 overflow-hidden rounded-lg bg-paper opacity-60 ring-2 ring-transparent transition-[opacity,box-shadow] duration-200 hover:opacity-100 aria-[current=true]:opacity-100 aria-[current=true]:ring-accent-500 sm:w-24"
                                data-gallery-thumb="{{ $url }}"
                                aria-current="{{ $loop->first ? 'true' : 'false' }}"
                            >
                                <img src="{{ $url }}" alt="" width="200" height="150" loading="lazy" decoding="async" class="size-full object-cover">
                                <span class="sr-only">{{ __('Show image :number', ['number' => $loop->iteration]) }}</span>
                            </button>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        {{-- Summary --}}
        <div class="lg:col-span-5">
            <div class="lg:sticky lg:top-24">
                <p class="text-[12px] font-semibold tracking-[0.04em] text-accent-600 uppercase">{{ $product->brand ?? $product->category->name }}</p>
                <h1 class="mt-1 text-[1.4rem] leading-tight font-semibold tracking-[-0.02em] text-balance sm:text-[1.9rem]">{{ $product->name }}</h1>
                @if ($product->model_number)
                    <p class="mt-1 text-[13px] text-mute">{{ __('Model') }} {{ $product->model_number }}</p>
                @endif

                <div class="mt-3 flex flex-wrap items-center gap-x-3 gap-y-1">
                    <p @class(['font-semibold tracking-[-0.02em]', 'text-[1.6rem]' => $product->hasPrice(), 'text-[1.2rem]' => ! $product->hasPrice()])>{{ $product->formattedPrice() }}</p>
                    @if ($product->isTv() || $product->stock_status !== \App\Enums\StockStatus::InStock)
                        <span class="inline-flex items-center gap-1.5 text-[13px] font-medium {{ $product->stock_status->isAvailable() ? 'text-emerald-700' : 'text-amber-700' }}">
                            <span class="size-1.5 rounded-full {{ $product->stock_status->isAvailable() ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                            {{ $product->stock_status->getLabel() }}
                        </span>
                    @endif
                </div>
                <p class="mt-0.5 text-[13px] text-mute">
                    {{ $product->price_note ?? ($product->hasPrice() ? __('Final price confirmed with your order') : __('Tailored to your requirements')) }}
                </p>

                @if ($product->keySpecs())
                    <ul class="mt-4 flex flex-wrap gap-1.5">
                        @foreach ($product->keySpecs() as $spec)
                            <li class="badge">{{ $spec }}</li>
                        @endforeach
                    </ul>
                @endif

                @if ($product->short_description)
                    <p class="mt-4 text-[15px] leading-relaxed text-ink/80">{{ $product->short_description }}</p>
                @endif

                <div class="mt-5 hidden grid-cols-2 gap-2 lg:grid">
                    <a href="{{ route('orders.create', $product) }}" class="btn btn-primary">{{ $orderLabel }}</a>
                    @if ($whatsapp)
                        <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="btn btn-secondary">
                            <x-site.whatsapp-icon class="size-4 text-[#25D366]" />
                            {{ __('Talk to an expert') }}
                        </a>
                    @else
                        <a href="#expert" class="btn btn-secondary" data-dialog-open="expert">
                            <x-site.icon name="chat" class="size-4" />
                            {{ __('Talk to an expert') }}
                        </a>
                    @endif
                </div>

                <ul class="mt-5 divide-y divide-black/[0.06] border-y border-black/[0.06]">
                    @foreach ($assurances as [$icon, $title, $text])
                        <li class="flex items-start gap-3 py-3">
                            <x-site.icon :name="$icon" class="mt-0.5 size-5 shrink-0 text-accent-600" />
                            <p class="text-[13px] leading-snug">
                                <span class="block font-semibold text-ink">{{ $title }}</span>
                                <span class="text-mute">{{ $text }}</span>
                            </p>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>

    {{-- Overview / specifications --}}
    @if ($tabs)
        <section class="section-alt border-t border-black/[0.06] py-8 sm:py-12">
            <div class="container-site">
                <div data-tabs class="mx-auto max-w-3xl">
                    @if (count($tabs) > 1)
                        <div class="tab-list" role="tablist" aria-label="{{ __('Product details') }}" data-tablist>
                            @foreach ($tabs as $key => $label)
                                <button type="button" role="tab" id="tab-{{ $key }}" aria-controls="panel-{{ $key }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}" class="tab-item">{{ $label }}</button>
                            @endforeach
                        </div>
                    @endif

                    @if (isset($tabs['overview']))
                        <div id="panel-overview" @if (count($tabs) > 1) role="tabpanel" aria-labelledby="tab-overview" data-tab-panel @endif class="is-active pt-5">
                            <h2 @class(['heading-md mb-3', 'sr-only' => count($tabs) > 1])>{{ __('Overview') }}</h2>
                            @if ($product->description)
                                <div class="prose-site">
                                    @foreach (preg_split('/\n\s*\n/', trim($product->description)) ?: [] as $paragraph)
                                        <p>{{ $paragraph }}</p>
                                    @endforeach
                                </div>
                            @endif
                            @if (! empty($product->highlights))
                                <ul class="mt-5 grid gap-2.5 sm:grid-cols-2">
                                    @foreach ($product->highlights as $highlight)
                                        <li class="flex gap-2.5 text-[14px] leading-snug">
                                            <x-site.icon name="check" class="mt-0.5 size-4 shrink-0 text-accent-600" />
                                            <span>{{ $highlight }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    @endif

                    @if (isset($tabs['specs']))
                        <div id="panel-specs" @if (count($tabs) > 1) role="tabpanel" aria-labelledby="tab-specs" data-tab-panel @endif @class(['pt-5', 'is-active' => ! isset($tabs['overview']), '[html:not(.js)_&]:mt-6' => isset($tabs['overview'])])>
                            <h2 @class(['heading-md mb-3', 'sr-only' => count($tabs) > 1])>{{ __('Specifications') }}</h2>
                            <dl class="divide-y divide-black/[0.06] overflow-hidden rounded-xl bg-white ring-1 ring-black/[0.06]">
                                @foreach ($specs as $label => $value)
                                    <div class="grid grid-cols-5 gap-3 px-4 py-3 text-[14px]">
                                        <dt class="col-span-2 text-mute">{{ $label }}</dt>
                                        <dd class="col-span-3 font-medium">{{ $value }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        </div>
                    @endif
                </div>
            </div>
        </section>
    @endif

    {{-- Talk to an expert (a dialog with JavaScript, an inline section without it) --}}
    <dialog id="expert" class="sheet" aria-labelledby="expert-title" @if ($errors->any()) data-open-on-load @endif>
        <div class="max-h-[92dvh] overflow-y-auto rounded-t-2xl bg-white shadow-menu sm:max-h-[calc(100dvh-2rem)] sm:rounded-2xl">
            <div class="flex items-start justify-between gap-4 border-b border-black/[0.06] px-4 pt-4 pb-3 sm:px-6 sm:pt-5">
                <div>
                    <h2 id="expert-title" class="text-[17px] font-semibold">{{ __('Talk to an expert') }}</h2>
                    <p class="text-[13px] text-mute">{{ __('We reply within one working day.') }}</p>
                </div>
                <button type="button" class="btn-icon size-9 bg-black/[0.05] hover:bg-black/[0.1]" data-dialog-close>
                    <span class="sr-only">{{ __('Close') }}</span>
                    <x-site.icon name="x" class="size-4" />
                </button>
            </div>

            <form method="POST" action="{{ route('enquiries.store') }}" class="space-y-4 p-4 sm:p-6" data-submit-once data-confirm-details novalidate>
                @csrf
                <x-site.form.spam-guard />
                <x-site.form.confirm-details
                    :fields="['name' => __('Name'), 'email' => __('Email'), 'phone' => __('Phone')]"
                    :send-label="__('Yes, send question')"
                />
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                <input type="hidden" name="service" value="{{ $service->value }}">

                <div class="flex items-center gap-3 rounded-xl bg-paper p-2.5">
                    @if ($images)
                        <img src="{{ $images[0] }}" alt="" width="64" height="48" class="h-10 w-14 rounded-lg object-cover">
                    @endif
                    <p class="min-w-0 truncate text-[14px] font-medium">{{ $product->name }}</p>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-site.form.input name="name" :label="__('Your name')" autocomplete="name" :value="auth()->user()?->name" required />
                    <x-site.form.input name="phone" type="tel" :label="__('Phone')" autocomplete="tel" />
                    <x-site.form.input name="email" type="email" class="sm:col-span-2" :label="__('Email')" autocomplete="email" :value="auth()->user()?->email" required />
                    <x-site.form.textarea
                        name="message"
                        class="sm:col-span-2"
                        :label="__('Your question')"
                        :value="__('Hello, I am interested in the :product. Could you tell me more about availability and pricing?', ['product' => $product->name])"
                        rows="3"
                        required
                    />
                </div>

                <div class="flex flex-col-reverse gap-3 pt-1 sm:flex-row sm:items-center sm:justify-between">
                    @if ($phone)
                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" class="inline-flex items-center justify-center gap-2 text-[14px] text-mute hover:text-ink">
                            <x-site.icon name="phone" class="size-4" />
                            {{ __('Or call :phone', ['phone' => $phone]) }}
                        </a>
                    @else
                        <span></span>
                    @endif
                    <button type="submit" class="btn btn-primary w-full sm:w-auto" data-loading-text="{{ __('Sending…') }}">{{ __('Send question') }}</button>
                </div>
            </form>
        </div>
    </dialog>

    {{-- Related --}}
    @if ($related->isNotEmpty())
        <section class="section">
            <div class="container-site">
                <div class="flex items-end justify-between gap-4">
                    <h2 class="heading-md">{{ __('You may also like') }}</h2>
                    <a href="{{ route('products.index', ['category' => $product->category->slug]) }}" class="link-arrow shrink-0 text-[13px] sm:text-[15px]">
                        {{ __('View all') }}
                        <x-site.icon name="arrow-right" class="size-4" />
                    </a>
                </div>
                <div class="swipe-row mt-4 lg:mx-0 lg:grid lg:grid-cols-4 lg:gap-4 lg:overflow-visible lg:px-0">
                    @foreach ($related as $item)
                        <x-site.product-card :product="$item" class="w-[46%] sm:w-[240px] lg:w-auto" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Phone action bar --}}
    <div class="buy-bar fixed inset-x-0 bottom-0 z-40 border-t border-black/[0.08] bg-white/95 pb-[env(safe-area-inset-bottom)] backdrop-blur-xl lg:hidden">
        <div class="container-site flex h-[68px] items-center gap-2">
            <div class="min-w-0 flex-1">
                <p class="truncate text-[15px] leading-tight font-semibold">{{ $product->formattedPrice() }}</p>
                <p class="truncate text-[12px] text-mute">{{ $product->isTv() ? $product->stock_status->getLabel() : $product->category->name }}</p>
            </div>
            @if ($whatsapp)
                <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="btn-icon size-11 shrink-0 text-[#25D366] ring-1 ring-black/[0.12] ring-inset">
                    <x-site.whatsapp-icon class="size-5" />
                    <span class="sr-only">{{ __('Talk to an expert on WhatsApp') }}</span>
                </a>
            @else
                <a href="#expert" class="btn-icon size-11 shrink-0 ring-1 ring-black/[0.12] ring-inset" data-dialog-open="expert">
                    <x-site.icon name="chat" class="size-5" />
                    <span class="sr-only">{{ __('Talk to an expert') }}</span>
                </a>
            @endif
            <a href="{{ route('orders.create', $product) }}" class="btn btn-primary shrink-0">{{ $orderLabel }}</a>
        </div>
    </div>
</x-layouts::site>
