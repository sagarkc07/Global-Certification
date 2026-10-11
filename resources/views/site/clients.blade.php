<x-layouts::site
    :title="__('Our Clients')"
    :description="__('Organisations across Nepal trust Global Certification for ISO certification, software, websites and smart TVs.')"
>
    <x-site.page-hero
        :eyebrow="__('Clients')"
        :title="__('Organisations we work with')"
        :subtitle="__('Schools, Montessori centres and businesses across Nepal rely on our audits, training and services.')"
    />

    @if ($clients->isNotEmpty())
        @php($industries = $clients->pluck('industry')->filter()->unique()->count())
        <section class="container-site py-8 sm:py-12">
            <p class="text-[14px] text-mute">
                <span class="font-semibold text-ink">{{ $clients->count() }}</span> {{ trans_choice('{1} organisation|[0,*] organisations', $clients->count()) }}
                @if ($industries > 1)
                    · {{ __('across :count industries', ['count' => $industries]) }}
                @endif
            </p>
            <ul class="mt-4 grid gap-2 sm:grid-cols-2 sm:gap-3 lg:grid-cols-4">
                @foreach ($clients as $client)
                    <li>
                        <x-site.client-logo :client="$client" show-industry />
                    </li>
                @endforeach
            </ul>
        </section>

        @php($caseStudies = $clients->filter(fn ($client) => filled($client->case_note)))
        @if ($caseStudies->isNotEmpty())
            <section class="section section-alt">
                <div class="container-site">
                    <x-site.section-heading :eyebrow="__('Results')" :title="__('What working with us changed for them')" />

                    <div class="mt-5 grid gap-3 sm:mt-8 sm:gap-4 md:grid-cols-2 lg:grid-cols-3">
                        @foreach ($caseStudies as $client)
                            @php($website = \App\Support\SafeUrl::sanitize($client->website))
                            <article class="card flex flex-col p-4 sm:p-5" data-reveal>
                                <div class="flex items-center gap-3">
                                    @if ($client->logoUrl())
                                        <span class="inline-flex h-10 w-14 shrink-0 items-center justify-center rounded-lg bg-paper p-1.5">
                                            <img src="{{ $client->logoUrl() }}" alt="" width="56" height="36" loading="lazy" class="max-h-full w-auto max-w-full object-contain">
                                        </span>
                                    @else
                                        <span class="monogram size-10 rounded-lg text-[14px]" aria-hidden="true">{{ $client->initials() }}</span>
                                    @endif
                                    <div class="min-w-0">
                                        <h3 class="truncate text-[15px] font-semibold">{{ $client->name }}</h3>
                                        @if ($client->industry)
                                            <p class="text-[13px] text-mute">{{ $client->industry }}</p>
                                        @endif
                                    </div>
                                </div>
                                <p class="mt-3 flex-1 text-[14px] leading-relaxed text-ink/80">{{ $client->case_note }}</p>
                                @if ($website)
                                    <a href="{{ $website }}" target="_blank" rel="noopener noreferrer nofollow" class="link-arrow mt-3 text-[14px]">
                                        {{ __('Visit website') }}
                                        <x-site.icon name="arrow-up-right" class="size-4" />
                                    </a>
                                @endif
                            </article>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif
    @else
        <div class="container-site py-12">
            <div class="card p-8 text-center text-mute">{{ __('Client stories are coming soon.') }}</div>
        </div>
    @endif

    <x-site.gallery :images="$gallery" :title="__('From our work with clients')" />

    <x-site.cta :title="__('Join the organisations that work with us')" />
</x-layouts::site>
