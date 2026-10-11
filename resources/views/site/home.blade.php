<x-layouts::site>
    @php
        $heroSlides = $slides->map(fn (\App\Models\HeroSlide $slide): array => [
            'eyebrow' => $slide->eyebrow,
            'title' => $slide->title,
            'subtitle' => $slide->subtitle,
            'image' => $slide->imageUrl(),
            'imageOnRight' => $slide->image_on_right,
            'actions' => $slide->actions(),
        ])->all();

        if ($heroSlides === []) {
            $heroSlides[] = [
                'eyebrow' => $site->string('hero_eyebrow'),
                'title' => $site->string('hero_title'),
                'subtitle' => $site->string('hero_subtitle'),
                'image' => asset('images/site/iso-certificate.jpg'),
                'imageOnRight' => false,
                'actions' => [
                    ['label' => __('Request a quotation'), 'url' => route('iso-requests.create')],
                    ['label' => __('Explore standards'), 'url' => route('iso.index')],
                ],
            ];
        }

        $sectors = $site->list('sectors');
    @endphp

    {{-- Slides are edited in admin, so the page's main heading stays fixed for search engines. --}}
    <h1 class="sr-only">{{ __(':company: ISO certification in Nepal', ['company' => $site->string('company_name')]) }}</h1>

    {{-- Hero carousel --}}
    <section class="relative h-[460px] overflow-hidden bg-ink sm:h-[520px] lg:h-[580px]" data-carousel data-interval="8000" aria-roledescription="carousel" aria-label="{{ __('Highlights') }}">
            @foreach ($heroSlides as $slide)
                <div
                    data-slide
                    @class(['hero-slide absolute inset-0', 'lg:bg-navy-950' => $slide['imageOnRight'], 'is-active' => $loop->first])
                    role="group"
                    aria-roledescription="slide"
                    aria-label="{{ __(':current of :total', ['current' => $loop->iteration, 'total' => $loop->count]) }}"
                >
                    @if ($slide['image'])
                        <img src="{{ $slide['image'] }}" alt="" width="1600" height="900" decoding="async" @if ($loop->first) fetchpriority="high" @else loading="lazy" @endif @class([
                            'absolute inset-0 size-full object-cover',
                            'object-[70%_center] lg:left-auto lg:w-[62%] lg:object-center' => $slide['imageOnRight'],
                            'object-[center_18%]' => ! $slide['imageOnRight'],
                        ])>
                    @endif
                    @if ($slide['imageOnRight'])
                        <div class="absolute inset-0 bg-gradient-to-t from-black/85 via-black/45 to-black/10 lg:hidden" aria-hidden="true"></div>
                        <div class="absolute inset-y-0 left-[38%] hidden w-[34%] bg-gradient-to-r from-navy-950 via-navy-950/70 to-transparent lg:block" aria-hidden="true"></div>
                    @else
                        <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/40 to-black/10 lg:bg-gradient-to-r lg:from-black/70 lg:via-black/35 lg:to-black/0" aria-hidden="true"></div>
                    @endif
                    <div class="relative flex h-full items-end lg:items-center">
                        <div class="container-site pb-14 lg:pb-0">
                            <div class="max-w-xl text-white">
                                <h2>
                                    @if ($slide['eyebrow'])
                                        <span class="block text-[12px] font-semibold tracking-[0.06em] text-white/80 uppercase">{{ $slide['eyebrow'] }}</span>
                                    @endif
                                    <span class="display mt-2 block">{{ $slide['title'] }}</span>
                                </h2>
                                @if ($slide['subtitle'])
                                    <p class="mt-3 line-clamp-3 text-[15px] leading-relaxed text-white/85 sm:text-[17px]">{{ $slide['subtitle'] }}</p>
                                @endif
                                @if ($slide['actions'])
                                    <div class="mt-5 flex flex-wrap gap-2 sm:mt-7">
                                        @foreach ($slide['actions'] as $action)
                                            <a href="{{ url($action['url']) }}" @class(['btn', 'btn-primary' => $loop->first, 'btn-glass' => ! $loop->first])>{{ $action['label'] }}</a>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach

        @if (count($heroSlides) > 1)
            <div class="absolute inset-x-0 bottom-0 z-10" data-carousel-controls>
                <div class="container-site flex h-12 items-center justify-between lg:h-16">
                    <div class="flex items-center gap-1.5">
                        @foreach ($heroSlides as $slide)
                            <button type="button" data-slide-to="{{ $loop->index }}" class="flex h-6 items-center" aria-current="{{ $loop->first ? 'true' : 'false' }}" aria-label="{{ __('Show slide :number', ['number' => $loop->iteration]) }}">
                                <span class="hero-dot block"></span>
                            </button>
                        @endforeach
                    </div>
                    <div class="flex items-center gap-1 text-white">
                        <button type="button" data-carousel-toggle aria-pressed="false" class="group btn-icon size-8 hover:bg-white/15">
                            <span class="sr-only">{{ __('Pause slideshow') }}</span>
                            <x-site.icon name="pause" class="size-4 group-aria-pressed:hidden" />
                            <x-site.icon name="play" class="hidden size-4 group-aria-pressed:block" />
                        </button>
                        <button type="button" data-slide-prev class="btn-icon hidden size-8 hover:bg-white/15 sm:inline-flex">
                            <span class="sr-only">{{ __('Previous slide') }}</span>
                            <x-site.icon name="chevron-left" class="size-4" />
                        </button>
                        <button type="button" data-slide-next class="btn-icon hidden size-8 hover:bg-white/15 sm:inline-flex">
                            <span class="sr-only">{{ __('Next slide') }}</span>
                            <x-site.icon name="chevron-right" class="size-4" />
                        </button>
                    </div>
                </div>
            </div>
        @endif
    </section>

    <x-site.iaf-trust :accreditations="$accreditations" />

    {{-- What we do --}}
    @if ($services->isNotEmpty())
        <section class="section">
            <div class="container-site">
                <div class="flex items-end justify-between gap-4">
                    <x-site.section-heading :eyebrow="__('What we do')" :title="__('Everything your business needs, from one team')" />
                    <a href="{{ route('products.index') }}" class="link-arrow hidden shrink-0 sm:inline-flex">{{ __('All services') }} <x-site.icon name="arrow-right" class="size-4" /></a>
                </div>

                <div class="mt-6 grid grid-cols-2 gap-3 sm:mt-8 sm:gap-4 lg:grid-cols-4">
                    @foreach ($services as $service)
                        <article class="card card-hover group relative flex flex-col overflow-hidden" data-reveal>
                            <div class="aspect-[4/3] overflow-hidden bg-paper">
                                @if ($service->imageUrl())
                                    <img src="{{ $service->imageUrl() }}" alt="" width="800" height="600" loading="lazy" decoding="async" class="size-full object-cover transition-transform duration-500 group-hover:scale-[1.03]">
                                @endif
                            </div>
                            <div class="flex flex-1 flex-col p-3 sm:p-4">
                                <h3 class="text-[15px] leading-snug font-semibold sm:text-[17px]">
                                    @if ($service->url())
                                        <a href="{{ url($service->url()) }}" class="after:absolute after:inset-0">{{ $service->title }}</a>
                                    @else
                                        {{ $service->title }}
                                    @endif
                                </h3>
                                @if ($service->summary)
                                    <p class="mt-1 line-clamp-3 text-[13px] leading-relaxed text-mute max-sm:hidden sm:text-[14px]">{{ $service->summary }}</p>
                                @endif
                                @if ($service->url())
                                    <span class="link-arrow mt-auto pt-2 text-[13px] sm:text-[14px]" aria-hidden="true">
                                        {{ $service->link_label ?: __('Explore more') }}
                                        <x-site.icon name="arrow-right" class="size-3.5" />
                                    </span>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Clients --}}
    @if ($clients->isNotEmpty())
        <section class="border-y border-black/[0.06] bg-paper py-8 sm:py-10" aria-labelledby="clients-strip">
            <div class="container-site flex items-center justify-between gap-4">
                <h2 id="clients-strip" class="text-[14px] font-semibold sm:text-[15px]">{{ __('Trusted by organisations across Nepal') }}</h2>
                <a href="{{ route('clients.index') }}" class="link-arrow shrink-0 text-[13px]">{{ __('View all') }} <x-site.icon name="arrow-right" class="size-3.5" /></a>
            </div>
            <div class="mt-4">
                <x-site.marquee :clients="$clients" />
            </div>
        </section>
    @endif

    {{-- Sectors --}}
    @if ($sectors)
        <section class="section">
            <div class="container-site grid grid-cols-1 gap-5 lg:grid-cols-12 lg:gap-12">
                <div class="lg:col-span-4">
                    <x-site.section-heading
                        :eyebrow="__('Who we work with')"
                        :title="__('Organisations we work with')"
                        :subtitle="__('Schools, hospitals, banks, factories and NGOs across Nepal come to us for ISO audits, software and websites.')"
                    />
                    <a href="{{ route('contact') }}" class="link-arrow mt-5 hidden lg:inline-flex">{{ __('Don’t see yours? Talk to us') }} <x-site.icon name="arrow-right" class="size-4" /></a>
                </div>
                <ul class="grid grid-cols-2 border-t border-black/[0.08] sm:grid-cols-3 lg:col-span-8">
                    @foreach ($sectors as $sector)
                        <li class="flex items-center gap-2.5 border-b border-black/[0.08] py-3 pr-2 sm:gap-3 sm:py-4">
                            <x-site.icon :name="$sector['icon'] ?? 'building'" class="size-[18px] shrink-0 text-black/45 sm:size-5" />
                            <span class="text-[14px] leading-tight text-ink sm:text-[15px]">{{ $sector['label'] ?? '' }}</span>
                        </li>
                    @endforeach
                </ul>
                <a href="{{ route('contact') }}" class="link-arrow lg:hidden">{{ __('Don’t see yours? Talk to us') }} <x-site.icon name="arrow-right" class="size-4" /></a>
            </div>
        </section>
    @endif

    {{-- ISO certification --}}
    <section id="iso-certification" class="section section-alt scroll-mt-16">
        <div class="container-site grid grid-cols-1 items-center gap-6 lg:grid-cols-2 lg:gap-14">
            <div class="relative" data-reveal>
                <img src="{{ asset('images/site/iso-certificate-document.jpg') }}" alt="{{ __('ISO 21001:2018 and ISO 9001:2015 certificates with a gold seal on an office desk') }}" width="1152" height="864" loading="lazy" decoding="async" class="aspect-[16/10] w-full rounded-2xl object-cover lg:aspect-[4/3]">
                <x-site.cert-stamp class="absolute -top-4 -right-1 size-24 -rotate-12 rounded-full shadow-lift sm:size-28 lg:-top-8 lg:-right-8 lg:size-36" />
                @if ($standards->isNotEmpty())
                    <div class="absolute bottom-3 left-3 flex items-center gap-2 rounded-xl bg-white/95 py-2 pr-3 pl-2 shadow-soft">
                        <div class="flex -space-x-2">
                            @foreach ($featuredStandards->take(3) as $standard)
                                <x-site.iso-seal :number="$standard->sealNumber()" :color="$standard->color" class="size-8 rounded-full ring-2 ring-white" />
                            @endforeach
                        </div>
                        <p class="text-[12px] leading-tight font-semibold">{{ trans_choice('{1} :count ISO standard|[2,*] :count ISO standards', $standards->count(), ['count' => $standards->count()]) }}<span class="block font-normal text-mute">{{ __('audited by our team') }}</span></p>
                    </div>
                @endif
            </div>

            <div>
                <x-site.section-heading
                    :eyebrow="__('ISO certification in Nepal')"
                    :title="__('Get ISO certified with a local team')"
                    :subtitle="__('Independent audits with a fixed fee and one contact person, for schools, colleges and every kind of organisation.')"
                />

                @if ($featuredStandards->isNotEmpty())
                    <div class="mt-5 grid gap-3 sm:grid-cols-2" data-reveal>
                        @foreach ($featuredStandards as $standard)
                            <article class="card card-hover group relative flex flex-col p-4">
                                <div class="flex items-center gap-3">
                                    <x-site.iso-seal :number="$standard->sealNumber()" :color="$standard->color" class="size-12 shrink-0" />
                                    <div class="min-w-0">
                                        <p class="text-[12px] font-semibold text-accent-600">{{ $standard->code }}</p>
                                        <h3 class="text-[15px] leading-snug font-semibold sm:text-[16px]">
                                            <a href="{{ route('iso.show', $standard) }}" class="after:absolute after:inset-0">{{ $standard->name }}</a>
                                        </h3>
                                    </div>
                                </div>
                                <p class="mt-2.5 line-clamp-3 text-[13px] leading-relaxed text-mute sm:text-[14px]">{{ $standard->short_description }}</p>
                                <span class="link-arrow mt-auto pt-3 text-[13px] sm:text-[14px]" aria-hidden="true">
                                    {{ __('About :code', ['code' => $standard->shortCode()]) }}
                                    <x-site.icon name="arrow-right" class="size-3.5" />
                                </span>
                            </article>
                        @endforeach
                    </div>
                @endif

                @if ($otherStandards->isNotEmpty())
                    <div class="mt-4 flex flex-wrap items-center gap-1.5">
                        <p class="mr-1 text-[13px] font-medium text-mute">{{ __('We also certify') }}</p>
                        @foreach ($otherStandards as $standard)
                            <a href="{{ route('iso.show', $standard) }}" class="chip h-8 px-2.5" title="{{ $standard->name }}">
                                <x-site.iso-seal :number="$standard->sealNumber()" :color="$standard->color" class="size-5" />
                                {{ $standard->shortCode() }}
                            </a>
                        @endforeach
                    </div>
                @endif

                <div class="mt-5 grid grid-cols-2 gap-2 sm:flex">
                    <a href="{{ route('iso-requests.create') }}" class="btn btn-primary">{{ __('Get a quote') }}</a>
                    <a href="{{ route('iso.index') }}" class="btn btn-secondary">{{ __('How it works') }}</a>
                </div>
            </div>
        </div>
    </section>

    {{-- Our experts --}}
    <x-site.experts :experts="$experts" />

    <x-site.gallery :images="$gallery" class="section-alt" />

    <x-site.cta />
</x-layouts::site>