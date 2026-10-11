<x-layouts::site
    :title="__('Order :product', ['product' => $product->name])"
    :description="$product->short_description"
    :image="$product->imageUrl()"
    noindex
>
    <div class="container-site pt-5 sm:pt-8">
        <nav aria-label="{{ __('Breadcrumb') }}" class="hidden sm:block">
            <ol class="breadcrumb">
                <li><a href="{{ route('products.index') }}">{{ __('Products') }}</a></li>
                <li aria-hidden="true"><x-site.icon name="chevron-right" class="size-3 opacity-50" /></li>
                <li><a href="{{ route('products.show', $product) }}" class="max-w-[220px] truncate">{{ $product->name }}</a></li>
                <li aria-hidden="true"><x-site.icon name="chevron-right" class="size-3 opacity-50" /></li>
                <li aria-current="page" class="text-ink">{{ $product->hasPrice() ? __('Order') : __('Quotation') }}</li>
            </ol>
        </nav>
        <a href="{{ route('products.show', $product) }}" class="inline-flex items-center gap-1 text-[14px] font-medium text-accent-600 sm:hidden">
            <x-site.icon name="chevron-left" class="size-4" />
            {{ __('Back to product') }}
        </a>
        <h1 class="heading-lg mt-3 sm:mt-5">{{ $product->hasPrice() ? __('Place your order') : __('Request a quotation') }}</h1>
    </div>

    <section class="container-site grid grid-cols-1 gap-5 pt-5 pb-16 lg:grid-cols-12 lg:gap-10 lg:pt-8 lg:pb-24">
        <aside class="lg:order-2 lg:col-span-5 xl:col-span-4 xl:col-start-9">
            <div class="flex gap-3 rounded-2xl bg-paper p-3 lg:sticky lg:top-24 lg:block lg:p-0 lg:ring-1 lg:ring-black/[0.06]">
                @if ($product->imageUrl())
                    <img src="{{ $product->imageUrl() }}" alt="" width="1024" height="768" class="aspect-[4/3] w-24 shrink-0 rounded-xl object-cover lg:w-full lg:rounded-t-2xl lg:rounded-b-none">
                @endif
                <div class="min-w-0 flex-1 lg:p-5">
                    <p class="text-[12px] font-medium text-mute">{{ $product->brand ?? $product->category->name }}</p>
                    <h2 class="line-clamp-2 text-[15px] leading-snug font-semibold lg:text-[17px]">{{ $product->name }}</h2>
                    @if ($product->keySpecs())
                        <ul class="mt-3 hidden flex-wrap gap-1.5 lg:flex">
                            @foreach ($product->keySpecs() as $spec)
                                <li class="badge bg-white">{{ $spec }}</li>
                            @endforeach
                        </ul>
                    @endif
                    <div class="mt-1 flex items-baseline justify-between gap-2 lg:mt-4 lg:border-t lg:border-black/[0.06] lg:pt-4">
                        <span class="hidden text-[13px] text-mute lg:inline">{{ __('Unit price') }}</span>
                        <span class="text-[15px] font-semibold lg:text-lg">{{ $product->formattedPrice() }}</span>
                    </div>
                    @if ($product->price_note)
                        <p class="text-[12px] text-mute lg:mt-1 lg:text-right lg:text-[13px]">{{ $product->price_note }}</p>
                    @endif
                </div>
            </div>
        </aside>

        <div class="lg:order-1 lg:col-span-7">
            <div class="flex items-start gap-3 rounded-xl bg-emerald-50 p-3 text-[14px] sm:p-4">
                <x-site.icon name="banknotes" class="mt-0.5 size-5 shrink-0 text-emerald-700" />
                <p>
                    <strong class="block font-semibold">{{ __('No online payment needed.') }}</strong>
                    <span class="text-ink/70">{{ __('We will call to confirm your order. Pay by bank transfer, eSewa, Khalti or cash on delivery.') }}</span>
                </p>
            </div>

            <form method="POST" action="{{ route('orders.store', $product) }}" class="relative mt-5 space-y-4" data-submit-once data-confirm-details novalidate>
                @csrf
                <x-site.form.spam-guard />
                <x-site.form.confirm-details
                    :fields="['name' => __('Name'), 'email' => __('Email'), 'phone' => __('Phone'), 'quantity' => __('Quantity'), 'address' => __('Delivery or office address')]"
                    :note="__('We will call this number to confirm your order and email you the details. Please make sure both are correct.')"
                    :send-label="$product->hasPrice() ? __('Yes, place order') : __('Yes, request quotation')"
                />

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-site.form.input name="name" :label="__('Your name')" autocomplete="name" :value="auth()->user()?->name" required />
                    <x-site.form.input name="phone" type="tel" :label="__('Phone')" autocomplete="tel" required />
                    <x-site.form.input name="email" type="email" :label="__('Email')" autocomplete="email" :value="auth()->user()?->email" required />
                    <x-site.form.input name="quantity" type="number" :label="__('Quantity')" value="1" min="1" max="100" inputmode="numeric" required />
                    <x-site.form.input name="address" class="sm:col-span-2" :label="__('Delivery or office address')" autocomplete="street-address" required />
                    <x-site.form.input name="company" class="sm:col-span-2" :label="__('Company')" autocomplete="organization" />
                    <x-site.form.textarea name="notes" class="sm:col-span-2" :label="__('Notes')" :hint="__('Requirements, preferred delivery time or questions.')" rows="3" />
                </div>

                <div class="border-t border-black/[0.06] pt-5 sm:flex sm:justify-end">
                    <button type="submit" class="btn btn-primary w-full sm:w-auto" data-loading-text="{{ __('Sending…') }}">
                        {{ $product->hasPrice() ? __('Place order') : __('Request quotation') }}
                    </button>
                </div>
            </form>
        </div>
    </section>
</x-layouts::site>
