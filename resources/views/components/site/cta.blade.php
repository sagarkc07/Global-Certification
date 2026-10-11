@props([
    'title' => null,
    'text' => null,
])

<section class="py-6 sm:py-14 lg:py-16">
    <div class="container-site">
        <div class="relative flex flex-col gap-4 overflow-hidden rounded-2xl bg-accent-50 p-5 ring-1 ring-accent-500/10 sm:gap-5 sm:p-8 lg:flex-row lg:items-center lg:justify-between lg:p-10" data-reveal>
            {{-- Himalaya skyline --}}
            <svg class="pointer-events-none absolute right-0 bottom-0 w-[85%] text-accent-500/[0.09] sm:w-[60%]" viewBox="0 0 600 120" preserveAspectRatio="xMaxYMax meet" fill="currentColor" aria-hidden="true">
                <path d="M0 120 L48 88 L74 98 L118 58 L140 70 L170 40 L196 62 L222 50 L262 14 L286 34 L304 26 L336 60 L362 48 L398 76 L430 44 L452 56 L480 30 L506 52 L540 70 L566 62 L600 80 L600 120 Z" />
                <path d="M262 14 L276 26 L268 30 L258 24 Z M480 30 L492 41 L484 44 L474 38 Z M170 40 L180 49 L172 52 L164 47 Z" fill="#fff" fill-opacity="0.9" />
            </svg>

            <div class="relative max-w-2xl">
                <p class="label">{{ __('Get in touch') }}</p>
                <h2 class="heading-lg mt-1.5">{{ $title ?? $site->string('cta_title') }}</h2>
                <p class="mt-2 text-[15px] leading-relaxed text-mute sm:text-[16px]">{{ $text ?? $site->string('cta_text') }}</p>
            </div>
            <div class="relative grid shrink-0 grid-cols-2 gap-2 sm:flex">
                <a href="{{ route('iso-requests.create') }}" class="btn btn-primary">{{ __('Request a quotation') }}</a>
                @if ($whatsapp = $site->whatsappUrl())
                    <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="btn btn-secondary">
                        <x-site.whatsapp-icon class="size-4 text-[#25D366]" />
                        {{ __('Talk to an expert') }}
                    </a>
                @else
                    <a href="{{ route('contact') }}" class="btn btn-secondary">{{ __('Talk to an expert') }}</a>
                @endif
            </div>
        </div>
    </div>
</section>
