@php
    $code = $standard->shortCode();
    $benefits = ! empty($standard->benefits)
        ? $standard->benefits
        : [__('Fixed-fee quotation'), __('Stage 1 and stage 2 audits'), __('Clear, practical audit report'), __('Certificate valid for three years')];
    $faqSchema = [
        '@type' => 'FAQPage',
        'mainEntity' => array_map(fn (array $faq): array => [
            '@type' => 'Question',
            'name' => $faq[0],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq[1]],
        ], $guide['faqs']),
    ];
    $serviceSchema = [
        '@type' => 'Service',
        'name' => __(':code certification in Nepal', ['code' => $code]),
        'serviceType' => "{$standard->code} {$standard->name} certification",
        'description' => $standard->short_description,
        'url' => route('iso.show', $standard),
        'image' => $standard->imageUrl(),
        'provider' => ['@id' => url('/').'#organization'],
        'areaServed' => ['@type' => 'Country', 'name' => 'Nepal'],
    ];
@endphp

<x-layouts::site
    :title="__(':code Certification in Nepal | :name', ['code' => $code, 'name' => $standard->name])"
    :description="__(':code certification in Nepal: :summary Fixed-fee quotation and local auditors in Kathmandu.', ['code' => $code, 'summary' => $standard->short_description])"
    :image="$standard->imageUrl()"
>
    <x-site.breadcrumb-schema :items="[__('ISO certification') => route('iso.index'), $code => route('iso.show', $standard)]" />
    @push('head')
        <x-site.schema :data="$serviceSchema" />
        <x-site.schema :data="$faqSchema" />
    @endpush

    {{-- Hero --}}
    <section class="border-b border-black/[0.06] bg-paper">
        <div class="container-site grid items-center gap-6 py-6 sm:py-10 lg:grid-cols-2 lg:gap-14 lg:py-14">
            <div>
                <nav aria-label="{{ __('Breadcrumb') }}" class="hidden sm:block">
                    <ol class="breadcrumb">
                        <li><a href="{{ route('home') }}" class="hover:text-ink">{{ __('Home') }}</a></li>
                        <li aria-hidden="true"><x-site.icon name="chevron-right" class="size-3 opacity-60" /></li>
                        <li><a href="{{ route('iso.index') }}" class="hover:text-ink">{{ __('ISO certification') }}</a></li>
                        <li aria-hidden="true"><x-site.icon name="chevron-right" class="size-3 opacity-60" /></li>
                        <li aria-current="page" class="text-ink">{{ $code }}</li>
                    </ol>
                </nav>
                <div class="flex items-center gap-3 sm:mt-5">
                    <x-site.iso-seal :number="$standard->sealNumber()" :color="$standard->color" class="size-12 shrink-0 sm:size-14" />
                    <p class="text-[13px] leading-tight font-semibold text-accent-600">{{ $standard->code }}<span class="block font-normal text-mute">{{ $standard->name }}</span></p>
                </div>
                <h1 class="heading-xl mt-4">{{ __(':code certification in Nepal', ['code' => $code]) }}</h1>
                <p class="lead mt-3">{{ $standard->short_description }}</p>
                <div class="mt-5 grid grid-cols-2 gap-2 sm:flex">
                    <a href="{{ route('iso-requests.create', ['standard' => $standard->slug]) }}" class="btn btn-primary">{{ __('Get a quote') }}</a>
                    <a href="{{ route('contact', ['service' => 'iso_certification']) }}" class="btn btn-secondary">{{ __('Ask an auditor') }}</a>
                </div>
            </div>
            <div class="relative">
                <img src="{{ $standard->imageUrl() }}" alt="{{ __(':code audit in progress', ['code' => $code]) }}" width="1280" height="720" fetchpriority="high" decoding="async" class="aspect-[16/9] w-full rounded-2xl object-cover lg:aspect-[4/3]">
                <x-site.cert-stamp :standard="$code" class="absolute -bottom-4 -left-2 size-24 rotate-[-10deg] rounded-full shadow-lift sm:size-28 lg:-bottom-8 lg:-left-8 lg:size-36" />
            </div>
        </div>
    </section>

    {{-- What it is --}}
    <section class="section">
        <div class="container-site grid grid-cols-1 gap-6 lg:grid-cols-12 lg:gap-12">
            <div class="lg:col-span-7">
                <h2 class="heading-lg">{{ __('What is :code?', ['code' => $code]) }}</h2>
                <div class="prose-site mt-3">
                    <p>{{ $standard->description ?: $standard->short_description }}</p>
                </div>

                <h3 class="mt-6 text-[16px] font-semibold">{{ __('Benefits for your organisation') }}</h3>
                <ul class="mt-3 grid gap-2 sm:grid-cols-2">
                    @foreach ($benefits as $benefit)
                        <li class="flex gap-2.5 rounded-xl bg-paper p-3 text-[14px] leading-snug">
                            <x-site.icon name="check" class="mt-0.5 size-4 shrink-0 text-accent-600" />
                            <span>{{ $benefit }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>

            <aside class="lg:col-span-5">
                <div class="rounded-2xl bg-paper p-4 sm:p-5">
                    <h2 class="text-[16px] font-semibold">{{ __('Who needs :code?', ['code' => $code]) }}</h2>
                    <ul class="mt-3 grid grid-cols-2 gap-2">
                        @foreach ($guide['audience'] as $audience)
                            <li class="rounded-lg bg-white px-3 py-2.5 text-[13px] leading-snug font-medium ring-1 ring-black/[0.05]">{{ $audience }}</li>
                        @endforeach
                    </ul>
                </div>
                <x-site.accreditations :accreditations="$accreditations" class="mt-5" />
            </aside>
        </div>
    </section>

    {{-- Process --}}
    <section class="section section-alt">
        <div class="container-site">
            <x-site.section-heading
                :eyebrow="__('How it works')"
                :title="__('How to get :code certified', ['code' => $code])"
                :subtitle="__('You always know what happens next and who to call.')"
            />
            <x-site.process-steps class="mt-6 sm:mt-8" />
        </div>
    </section>

    {{-- FAQ --}}
    <section class="section">
        <div class="container-site grid grid-cols-1 gap-6 lg:grid-cols-12 lg:gap-12">
            <div class="lg:col-span-4">
                <x-site.section-heading :eyebrow="__('Questions')" :title="__(':code questions', ['code' => $code])" />
            </div>
            <div class="card divide-y divide-black/[0.06] lg:col-span-8">
                @foreach ($guide['faqs'] as [$question, $answer])
                    <details class="faq group" @if ($loop->first) open @endif>
                        <summary class="flex cursor-pointer items-center justify-between gap-4 px-4 py-4 text-[15px] font-semibold sm:px-6">
                            {{ $question }}
                            <span class="faq-icon inline-flex size-7 shrink-0 items-center justify-center rounded-lg bg-black/[0.05]"><x-site.icon name="plus" class="size-4" /></span>
                        </summary>
                        <p class="faq-body px-4 pb-4 text-[14px] leading-relaxed text-mute sm:px-6">{{ $answer }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Other standards --}}
    @if ($otherStandards->isNotEmpty())
        <section class="section section-alt">
            <div class="container-site">
                <h2 class="heading-md">{{ __('Other ISO standards we certify') }}</h2>
                <ul class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-4 sm:gap-3">
                    @foreach ($otherStandards as $other)
                        <li>
                            <a href="{{ route('iso.show', $other) }}" class="card card-hover flex h-full items-center gap-2.5 p-3">
                                <x-site.iso-seal :number="$other->sealNumber()" :color="$other->color" class="size-9 shrink-0" />
                                <span class="min-w-0">
                                    <span class="block text-[14px] font-semibold">{{ $other->shortCode() }}</span>
                                    <span class="block truncate text-[12px] text-mute">{{ $other->name }}</span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    <x-site.cta :title="__('Ready to get :code certified?', ['code' => $code])" />
</x-layouts::site>
