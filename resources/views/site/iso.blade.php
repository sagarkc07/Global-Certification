<x-layouts::site
    :title="__('ISO Certification in Nepal: Standards, Process & Cost')"
    :description="__('ISO 21001 certification for schools and colleges and ISO 9001 for every organisation in Nepal, plus ISO 14001, 45001, 27001 and 22000. Fixed-fee quotes and local auditors.')"
>
    @php
        $values = [
            ['icon' => 'shield-check', 'title' => __('Impartial'), 'text' => __('Our auditors never certify a system they helped build.')],
            ['icon' => 'document', 'title' => __('Clear reports'), 'text' => __('Findings written in plain language for managers.')],
            ['icon' => 'clock', 'title' => __('Quick replies'), 'text' => __('One contact person who replies within a working day.')],
        ];
        $faqs = [
            [__('How long does ISO certification take?'), __('Most small and medium organisations are certified within two to four months, depending on how ready the management system is. We agree a realistic timeline with you in the quotation.')],
            [__('How much does certification cost?'), __('Fees depend on the standard, the number of employees and the number of sites. You receive a fixed-fee quotation up front, with no hidden charges for the certification audit.')],
            [__('Will our certificate be accepted by customers and tenders?'), __('Certificates are issued against the published ISO standards and are used by our clients for export customers, bank requirements and public tenders. Ask us for the accreditation details of the standard you need.')],
            [__('Can you also help us prepare for the audit?'), __('To stay impartial, our auditors never consult on a system they certify. We share guidance on what the audit expects and can recommend independent trainers if you need hands-on help.')],
            [__('What happens after we are certified?'), __('Certificates are valid for three years. A short surveillance audit takes place every year, followed by a recertification audit in the third year.')],
        ];
        $faqSchema = [
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn (array $faq): array => [
                '@type' => 'Question',
                'name' => $faq[0],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq[1]],
            ], $faqs),
        ];
    @endphp

    <x-site.breadcrumb-schema :items="[__('ISO certification') => route('iso.index')]" />
    @push('head')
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
                        <li aria-current="page" class="text-ink">{{ __('ISO certification') }}</li>
                    </ol>
                </nav>
                <p class="label sm:mt-5">{{ __('ISO certification') }}</p>
                <h1 class="heading-xl mt-2">{{ __('ISO certification in Nepal') }}</h1>
                <p class="lead mt-3">{{ __('ISO 21001 for schools and colleges and ISO 9001 for every kind of organisation, with independent audits, a fixed fee and one contact person from quotation to certificate.') }}</p>
                <div class="mt-5 grid grid-cols-2 gap-2 sm:flex">
                    <a href="{{ route('iso-requests.create') }}" class="btn btn-primary">{{ __('Get a quote') }}</a>
                    <a href="{{ route('contact', ['service' => 'iso_certification']) }}" class="btn btn-secondary">{{ __('Ask an auditor') }}</a>
                </div>
                <x-site.accreditations :accreditations="$accreditations" class="mt-5" />
            </div>
            <div class="relative">
                <img src="{{ asset('images/site/iso-certificate.jpg') }}" alt="{{ __('Business owner in a Dhaka topi receiving an ISO certificate from an auditor in Kathmandu') }}" width="1280" height="720" fetchpriority="high" decoding="async" class="aspect-[16/9] w-full rounded-2xl object-cover lg:aspect-[4/3]">
                <x-site.cert-stamp class="absolute -bottom-4 -left-2 size-24 rotate-[-10deg] rounded-full shadow-lift sm:size-28 lg:-bottom-8 lg:-left-8 lg:size-36" />
            </div>
        </div>
    </section>

    {{-- Why us --}}
    <section class="py-6 sm:py-10">
        <ul class="container-site grid gap-4 sm:grid-cols-3 sm:gap-6">
            @foreach ($values as $value)
                <li class="flex gap-3">
                    <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-[9px] bg-accent-50 text-accent-600"><x-site.icon :name="$value['icon']" class="size-[18px]" /></span>
                    <span>
                        <span class="block text-[15px] font-semibold">{{ $value['title'] }}</span>
                        <span class="block text-[14px] leading-snug text-mute">{{ $value['text'] }}</span>
                    </span>
                </li>
            @endforeach
        </ul>
    </section>

    {{-- Standards --}}
    <section class="section section-alt">
        <div class="container-site">
            <x-site.section-heading
                :eyebrow="__('Standards we certify')"
                :title="__('Choose the standard that fits your organisation')"
            />

            <div class="mt-5 grid gap-3 sm:mt-6 sm:gap-4 lg:grid-cols-2">
                @forelse ($featuredStandards as $standard)
                    <article id="{{ $standard->slug }}" class="card flex scroll-mt-20 flex-col p-4 sm:p-6" data-reveal>
                        <div class="flex items-center gap-3 sm:gap-4">
                            <x-site.iso-seal :number="$standard->sealNumber()" :color="$standard->color" class="size-12 shrink-0 sm:size-14" />
                            <div class="min-w-0">
                                <p class="text-[12px] font-semibold text-accent-600">{{ $standard->code }}</p>
                                <h2 class="text-[17px] leading-snug font-semibold tracking-[-0.01em] sm:text-[19px]">
                                    <a href="{{ route('iso.show', $standard) }}" class="hover:text-accent-600">{{ $standard->name }}</a>
                                </h2>
                            </div>
                        </div>
                        <p class="mt-3 text-[14px] leading-relaxed text-ink/80 sm:text-[15px]">{{ $standard->short_description }}</p>

                        @php
                            $benefits = ! empty($standard->benefits)
                                ? $standard->benefits
                                : [__('Fixed-fee quotation'), __('Stage 1 and stage 2 audits'), __('Clear, practical audit report'), __('Certificate valid for three years')];
                        @endphp
                        <ul class="mt-3 grid gap-x-4 gap-y-1.5 sm:grid-cols-2">
                            @foreach ($benefits as $benefit)
                                <li class="flex gap-2 text-[13px] leading-snug sm:text-[14px]">
                                    <x-site.icon name="check" class="mt-0.5 size-4 shrink-0 text-accent-600" />
                                    <span>{{ $benefit }}</span>
                                </li>
                            @endforeach
                        </ul>

                        <div class="mt-auto grid grid-cols-2 gap-2 pt-4">
                            <a href="{{ route('iso-requests.create', ['standard' => $standard->slug]) }}" class="btn btn-primary btn-sm">{{ __('Get a quote') }}</a>
                            <a href="{{ route('iso.show', $standard) }}" class="btn btn-secondary btn-sm">
                                {{ __('Learn more') }}
                                <span class="sr-only">{{ __('about :code', ['code' => $standard->shortCode()]) }}</span>
                            </a>
                        </div>
                    </article>
                @empty
                    <div class="card p-8 text-center lg:col-span-2">
                        <p class="text-mute">{{ __('Our certification services will be listed here soon. Please contact us for details.') }}</p>
                    </div>
                @endforelse
            </div>

            @if ($otherStandards->isNotEmpty())
                <h3 class="mt-8 text-[16px] font-semibold sm:text-[17px]">{{ __('Other ISO standards we certify') }}</h3>
                <ul class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-4 sm:gap-3">
                    @foreach ($otherStandards as $standard)
                        <li id="{{ $standard->slug }}" class="scroll-mt-20">
                            <a href="{{ route('iso.show', $standard) }}" class="card card-hover flex h-full items-center gap-2.5 p-3">
                                <x-site.iso-seal :number="$standard->sealNumber()" :color="$standard->color" class="size-9 shrink-0" />
                                <span class="min-w-0">
                                    <span class="block text-[14px] font-semibold">{{ $standard->shortCode() }}</span>
                                    <span class="block truncate text-[12px] text-mute">{{ $standard->name }}</span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>

    {{-- Process --}}
    <section class="section">
        <div class="container-site">
            <x-site.section-heading
                :eyebrow="__('How certification works')"
                :title="__('From first call to certificate')"
                :subtitle="__('You always know what happens next and who to call.')"
            />
            <x-site.process-steps class="mt-6 sm:mt-8" />
        </div>
    </section>

    {{-- FAQ --}}
    <section class="section section-alt">
        <div class="container-site grid grid-cols-1 gap-6 lg:grid-cols-12 lg:gap-12">
            <div class="lg:col-span-4">
                <x-site.section-heading :eyebrow="__('Questions')" :title="__('Frequently asked questions')" />
                <p class="mt-3 text-[15px] text-mute">
                    {{ __('Still unsure?') }}
                    <a href="{{ route('contact', ['service' => 'iso_certification']) }}" class="font-medium text-accent-600 hover:text-accent-700">{{ __('Ask an auditor') }}</a>
                </p>
            </div>
            <div class="card divide-y divide-black/[0.06] lg:col-span-8">
                @foreach ($faqs as [$question, $answer])
                    <details class="faq group">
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

    <x-site.cta />
</x-layouts::site>
