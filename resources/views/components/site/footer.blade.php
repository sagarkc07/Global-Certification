@php
    $socials = array_filter([
        'Facebook' => $site->string('social_facebook'),
        'LinkedIn' => $site->string('social_linkedin'),
        'Instagram' => $site->string('social_instagram'),
    ]);
    $socialPaths = [
        'Facebook' => 'M13.5 21v-7.5h2.5l.4-3h-2.9V8.6c0-.87.25-1.46 1.5-1.46h1.55V4.47c-.27-.04-1.19-.12-2.26-.12-2.24 0-3.77 1.37-3.77 3.87v2.28H8v3h2.52V21h2.98Z',
        'LinkedIn' => 'M6.94 8.5H3.56V20h3.38V8.5ZM5.25 3.5a1.97 1.97 0 1 0 0 3.94 1.97 1.97 0 0 0 0-3.94Zm15.19 9.7c0-3.1-1.66-4.95-4.32-4.95-1.6 0-2.62.88-3.07 1.6V8.5H9.7V20h3.38v-6.1c0-1.6.66-2.62 2.04-2.62 1.33 0 1.94.94 1.94 2.62V20h3.38v-6.8Z',
        'Instagram' => 'M12 7.2a4.8 4.8 0 1 0 0 9.6 4.8 4.8 0 0 0 0-9.6Zm0 7.9a3.1 3.1 0 1 1 0-6.2 3.1 3.1 0 0 1 0 6.2Zm6.1-8.1a1.12 1.12 0 1 1-2.24 0 1.12 1.12 0 0 1 2.24 0ZM21.4 8.1c-.06-1.5-.4-2.83-1.5-3.93-1.1-1.1-2.43-1.44-3.93-1.5C14.42 2.6 9.58 2.6 8.03 2.67c-1.5.06-2.83.4-3.93 1.5S2.66 6.6 2.6 8.1c-.08 1.55-.08 6.25 0 7.8.06 1.5.4 2.83 1.5 3.93 1.1 1.1 2.43 1.44 3.93 1.5 1.55.08 6.39.08 7.94 0 1.5-.06 2.83-.4 3.93-1.5 1.1-1.1 1.44-2.43 1.5-3.93.08-1.55.08-6.24 0-7.8Zm-2 9.47a3.2 3.2 0 0 1-1.8 1.8c-1.25.5-4.2.38-5.6.38-1.4 0-4.35.11-5.6-.38a3.2 3.2 0 0 1-1.8-1.8c-.5-1.25-.38-4.2-.38-5.57s-.11-4.33.38-5.57a3.2 3.2 0 0 1 1.8-1.8c1.25-.5 4.2-.38 5.6-.38 1.4 0 4.35-.12 5.6.38a3.2 3.2 0 0 1 1.8 1.8c.5 1.25.38 4.2.38 5.57s.12 4.33-.38 5.57Z',
    ];
    $phone = $site->string('contact_phone');
    $email = $site->string('contact_email');
    $address = $site->string('contact_address');
@endphp

<footer class="mt-auto bg-paper text-[13px] text-mute">
    <div class="dhaka-band" aria-hidden="true"></div>
    <div class="container-site grid gap-4 py-5 sm:gap-6 sm:py-7 lg:grid-cols-12 lg:gap-8 lg:py-8">
        <div class="flex items-center justify-between gap-4 sm:block lg:col-span-4">
            <div>
                <x-site.logo compact />
                <p class="mt-1 text-[12.5px] font-medium text-ink/70 sm:mt-1.5">{{ __('Nepal’s trusted certification partner') }}</p>
            </div>
            @if ($socials)
                <ul class="flex gap-2 sm:mt-3">
                    @foreach ($socials as $label => $url)
                        <li>
                            <a href="{{ $url }}" target="_blank" rel="noopener" class="btn-icon size-8 bg-white text-ink/70 ring-1 ring-black/[0.08] hover:text-ink">
                                <span class="sr-only">{{ $label }}</span>
                                <svg viewBox="0 0 24 24" fill="currentColor" class="size-4" aria-hidden="true"><path d="{{ $socialPaths[$label] }}" /></svg>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <nav class="sm:hidden" aria-label="{{ __('Footer') }}">
            <ul class="flex flex-wrap gap-x-4 gap-y-2 text-[13.5px] text-ink/80">
                <li><a href="{{ route('iso.index') }}" class="hover:text-ink">{{ __('ISO certification') }}</a></li>
                <li><a href="{{ route('products.index') }}" class="hover:text-ink">{{ __('Products') }}</a></li>
                <li><a href="{{ route('clients.index') }}" class="hover:text-ink">{{ __('Clients') }}</a></li>
                <li><a href="{{ route('team.index') }}" class="hover:text-ink">{{ __('About us') }}</a></li>
                <li><a href="{{ route('contact') }}" class="hover:text-ink">{{ __('Contact') }}</a></li>
                <li><a href="{{ route('iso-requests.create') }}" class="hover:text-ink">{{ __('Request a quotation') }}</a></li>
            </ul>
        </nav>

        <nav class="hidden grid-cols-3 gap-x-6 sm:grid lg:col-span-5" aria-label="{{ __('Footer links') }}">
            <div>
                <h2 class="text-[12.5px] font-semibold text-ink">{{ __('ISO Certification') }}</h2>
                <ul class="mt-2 space-y-1.5">
                    @foreach ($menuStandards->take(4) as $standard)
                        <li><a href="{{ route('iso.show', $standard) }}" class="hover:text-ink" aria-label="{{ __(':code certification', ['code' => $standard->shortCode()]) }}">{{ $standard->shortCode() }}</a></li>
                    @endforeach
                    <li><a href="{{ route('iso-requests.create') }}" class="hover:text-ink">{{ __('Request a quotation') }}</a></li>
                </ul>
            </div>
            <div>
                <h2 class="text-[12.5px] font-semibold text-ink">{{ __('Products') }}</h2>
                <ul class="mt-2 space-y-1.5">
                    @foreach ($menuCategories as $category)
                        <li><a href="{{ route('products.index', ['category' => $category->slug]) }}" class="hover:text-ink">{{ $category->name }}</a></li>
                    @endforeach
                </ul>
            </div>
            <div>
                <h2 class="text-[12.5px] font-semibold text-ink">{{ __('Company') }}</h2>
                <ul class="mt-2 space-y-1.5">
                    <li><a href="{{ route('clients.index') }}" class="hover:text-ink">{{ __('Clients') }}</a></li>
                    <li><a href="{{ route('team.index') }}" class="hover:text-ink">{{ __('About us') }}</a></li>
                    <li><a href="{{ route('contact') }}" class="hover:text-ink">{{ __('Contact') }}</a></li>
                </ul>
            </div>
        </nav>

        <address class="space-y-1.5 border-t border-black/[0.07] pt-4 not-italic sm:space-y-2 sm:border-0 sm:pt-0 lg:col-span-3">
            <h2 class="text-[12.5px] font-semibold text-ink max-sm:hidden">{{ __('Get in touch') }}</h2>
            @if ($phone)
                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" class="flex items-center gap-2 hover:text-ink"><x-site.icon name="phone" class="size-3.5 shrink-0" />{{ $phone }}</a>
            @endif
            @if ($whatsapp = $site->whatsappUrl())
                <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="flex items-center gap-2 hover:text-ink"><x-site.whatsapp-icon class="size-3.5" />{{ __('Chat on WhatsApp') }}</a>
            @endif
            @if ($email)
                <a href="mailto:{{ $email }}" class="flex items-center gap-2 break-all hover:text-ink"><x-site.icon name="mail" class="size-3.5 shrink-0" />{{ $email }}</a>
            @endif
            @if ($address)
                <p class="flex items-start gap-2"><x-site.icon name="map-pin" class="mt-0.5 size-3.5 shrink-0" />{{ $address }}</p>
            @endif
            @if ($site->string('office_hours'))
                <p class="flex items-start gap-2 max-sm:hidden"><x-site.icon name="clock" class="mt-0.5 size-3.5 shrink-0" />{{ $site->string('office_hours') }}</p>
            @endif
        </address>
    </div>

    <div class="border-t border-black/[0.07]">
        <div class="container-site py-3 text-[12px]">
            <p>&copy; {{ now()->year }} {{ $site->string('company_name') }}. {{ __('All rights reserved.') }}</p>
        </div>
    </div>
</footer>
