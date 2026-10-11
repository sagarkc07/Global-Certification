@props(['accreditations'])

@php
    $points = [
        ['icon' => 'shield-check', 'title' => __('Accredited under IAF MLA'), 'text' => __('Accreditation recognised by the IAF arrangement.')],
        ['icon' => 'search', 'title' => __('Verify it online'), 'text' => __('Check certificates on IAF CertSearch.')],
        ['icon' => 'globe', 'title' => __('Accepted worldwide'), 'text' => __('For tenders, banks, INGOs and exports.')],
        ['icon' => 'check-badge', 'title' => __('Impartial audits'), 'text' => __('We never certify what we helped build.')],
    ];
@endphp

<section {{ $attributes->class(['py-5 sm:py-8']) }} aria-labelledby="iaf-trust-heading">
    <div class="container-site">
        <div class="grid items-center gap-5 rounded-2xl bg-gradient-to-br from-accent-50 via-white to-gold-300/15 p-5 ring-1 ring-accent-500/15 sm:p-6 lg:grid-cols-12 lg:gap-8 lg:px-8" data-reveal>
            <div class="flex items-start gap-4 lg:col-span-6">
                <svg class="size-16 shrink-0 rounded-full shadow-soft sm:size-[72px]" viewBox="0 0 120 120" aria-hidden="true">
                    <defs>
                        <path id="iaf-trust-ring" d="M60,60 m-44,0 a44,44 0 1,1 88,0 a44,44 0 1,1 -88,0" />
                    </defs>
                    <circle cx="60" cy="60" r="58" fill="#fff" />
                    <circle cx="60" cy="60" r="55" fill="none" stroke="#b8913a" stroke-width="1.5" />
                    <circle cx="60" cy="60" r="35" fill="none" stroke="#b8913a" stroke-opacity="0.45" />
                    <text font-size="7.2" font-weight="600" letter-spacing="2" fill="#7a5a1c" font-family="-apple-system, BlinkMacSystemFont, Inter, 'Segoe UI', sans-serif">
                        <textPath href="#iaf-trust-ring" textLength="270" lengthAdjust="spacing">ACCREDITED CERTIFICATION &#183; RECOGNISED WORLDWIDE &#183;</textPath>
                    </text>
                    <path d="M60 38 C67 43 74 45 80 45 C80 64 72 76 60 82 C48 76 40 64 40 45 C46 45 53 43 60 38 Z" fill="#d4ad4f" />
                    <path d="m51 60 6 6 12-13" fill="none" stroke="#fff" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
                <div>
                    <p class="text-[11.5px] font-semibold tracking-[0.06em] text-accent-600 uppercase">{{ __('IAF-recognised accreditation') }}</p>
                    <h2 id="iaf-trust-heading" class="mt-1 text-[19px] leading-tight font-semibold tracking-[-0.015em] text-ink sm:text-[22px]">{{ __('Your trusted ISO certification partner in Nepal') }}</h2>
                    <p class="mt-1.5 text-[13.5px] leading-relaxed text-mute sm:text-[14px]">
                        {{ __('We are an authorised agent for ISO certification under accreditation recognised by the International Accreditation Forum (IAF), so customers, banks and tender committees in Nepal and abroad accept your certificate.') }}
                    </p>
                    <a href="https://www.iafcertsearch.org" target="_blank" rel="noopener noreferrer" class="link-arrow mt-2 text-[13.5px] sm:text-[14px]">
                        {{ __('Verify a certificate on IAF CertSearch') }}
                        <x-site.icon name="arrow-right" class="size-4" />
                    </a>
                </div>
            </div>

            <ul class="grid grid-cols-2 gap-x-4 gap-y-4 border-t border-black/[0.07] pt-5 lg:col-span-6 lg:border-t-0 lg:border-l lg:pt-0 lg:pl-8">
                @foreach ($points as $point)
                    <li class="flex gap-2.5">
                        <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-lg bg-white text-accent-600 ring-1 ring-accent-500/15">
                            <x-site.icon :name="$point['icon']" class="size-4" />
                        </span>
                        <span>
                            <span class="block text-[13.5px] leading-snug font-semibold text-ink sm:text-[14px]">{{ $point['title'] }}</span>
                            <span class="mt-0.5 block text-[12.5px] leading-snug text-mute sm:text-[13px]">{{ $point['text'] }}</span>
                        </span>
                    </li>
                @endforeach
            </ul>
        </div>

        <x-site.accreditations :accreditations="$accreditations" class="mt-4" />
    </div>
</section>
