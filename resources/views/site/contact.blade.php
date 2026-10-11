<x-layouts::site
    :title="__('Contact Us')"
    :description="__('Contact Global Certification in Kathmandu, Nepal. Call, email or send us a message about ISO certification, software, websites or smart TVs.')"
>
    @php
        $activeForm = old('_form', $activeForm) === 'enquiry' ? 'enquiry' : 'message';
        $phone = $site->string('contact_phone');
        $email = $site->string('contact_email');
        $whatsapp = $site->whatsappUrl();
        $details = array_filter([
            ['icon' => 'map-pin', 'label' => __('Office'), 'value' => $site->string('contact_address'), 'href' => null],
            ['icon' => 'phone', 'label' => __('Phone'), 'value' => $phone, 'href' => 'tel:'.preg_replace('/[^0-9+]/', '', $phone)],
            ['icon' => 'device-phone', 'label' => __('Mobile'), 'value' => $site->string('contact_mobile'), 'href' => 'tel:'.preg_replace('/[^0-9+]/', '', $site->string('contact_mobile'))],
            ['icon' => 'whatsapp', 'label' => __('WhatsApp'), 'value' => $whatsapp ? $site->string('whatsapp_number') : '', 'href' => $whatsapp],
            ['icon' => 'mail', 'label' => __('Email'), 'value' => $email, 'href' => 'mailto:'.$email],
            ['icon' => 'clock', 'label' => __('Office hours'), 'value' => $site->string('office_hours'), 'href' => null],
        ], fn (array $detail): bool => filled($detail['value']));
    @endphp

    <x-site.page-hero
        :eyebrow="__('Contact')"
        :title="__('Talk to our team')"
        :subtitle="__('Send us a note and we will reply within one working day.')"
    >
        @if ($whatsapp || $phone || $email)
            <x-slot:actions>
                @if ($whatsapp)
                    <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="btn btn-secondary btn-sm"><x-site.whatsapp-icon class="size-4 text-[#25D366]" /> {{ __('WhatsApp us') }}</a>
                @endif
                @if ($phone)
                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" class="btn btn-secondary btn-sm"><x-site.icon name="phone" class="size-4" /> {{ __('Call us') }}</a>
                @endif
                @if ($email)
                    <a href="mailto:{{ $email }}" class="btn btn-secondary btn-sm"><x-site.icon name="mail" class="size-4" /> {{ __('Email us') }}</a>
                @endif
            </x-slot:actions>
        @endif
    </x-site.page-hero>

    <section class="container-site grid grid-cols-1 gap-6 py-5 sm:py-10 lg:grid-cols-12 lg:gap-10 lg:py-14">
        {{-- Forms --}}
        <div class="lg:col-span-8">
            <nav class="tab-list" aria-label="{{ __('Choose a form') }}">
                @foreach (['message' => __('General message'), 'enquiry' => __('Product or service enquiry')] as $key => $label)
                    <a
                        href="{{ route('contact', $key === 'enquiry' ? ['form' => 'enquiry'] : []) }}#contact-form"
                        class="tab-item"
                        @if ($activeForm === $key) aria-current="page" @endif
                    >{{ $label }}</a>
                @endforeach
            </nav>

            <div id="contact-form" class="scroll-mt-20 pt-4 sm:pt-5">
                @if ($activeForm === 'enquiry')
                    <p class="text-[14px] text-mute max-sm:hidden">{{ __('Tell us which service or product you are interested in and we will reply with details and pricing.') }}</p>

                    <form method="POST" action="{{ route('enquiries.store') }}" class="relative space-y-4 sm:mt-5" data-submit-once data-confirm-details novalidate>
                        @csrf
                        <input type="hidden" name="_form" value="enquiry">
                        <x-site.form.spam-guard />
                        <x-site.form.confirm-details
                            :fields="['name' => __('Name'), 'email' => __('Email'), 'phone' => __('Phone'), 'company' => __('Company')]"
                            :send-label="__('Yes, send enquiry')"
                        />

                        <div class="grid grid-cols-2 gap-3 sm:gap-4">
                            <x-site.form.input name="name" class="col-span-2 sm:col-span-1" :label="__('Your name')" autocomplete="name" required />
                            <x-site.form.input name="email" type="email" class="col-span-2 sm:col-span-1" :label="__('Email')" autocomplete="email" required />
                            <x-site.form.input name="phone" type="tel" :label="__('Phone')" autocomplete="tel" />
                            <x-site.form.input name="company" :label="__('Company')" autocomplete="organization" />
                            <x-site.form.select
                                name="service"
                                class="col-span-2"
                                :label="__('Service')"
                                :options="$services"
                                :value="$selectedService?->value"
                                :placeholder="__('Choose a service')"
                                required
                            />
                            <x-site.form.textarea name="message" class="col-span-2" :label="__('Your enquiry')" rows="3" required />
                        </div>

                        <div class="flex flex-col gap-3 pt-1 sm:flex-row sm:items-center sm:justify-between">
                            <p class="field-hint mt-0 max-sm:order-2 max-sm:text-center">{{ __('We reply within one working day.') }}</p>
                            <button type="submit" class="btn btn-primary w-full sm:w-auto" data-loading-text="{{ __('Sending…') }}">{{ __('Send enquiry') }}</button>
                        </div>
                    </form>
                @else
                    <p class="text-[14px] text-mute max-sm:hidden">{{ __('Feedback, partnership ideas or anything else, we would like to hear from you.') }}</p>

                    <form method="POST" action="{{ route('contact.store') }}" class="relative space-y-4 sm:mt-5" data-submit-once data-confirm-details novalidate>
                        @csrf
                        <input type="hidden" name="_form" value="message">
                        <x-site.form.spam-guard />
                        <x-site.form.confirm-details
                            :fields="['name' => __('Name'), 'email' => __('Email'), 'phone' => __('Phone')]"
                            :send-label="__('Yes, send message')"
                        />

                        <div class="grid grid-cols-2 gap-3 sm:gap-4">
                            <x-site.form.input name="name" class="col-span-2 sm:col-span-1" :label="__('Your name')" autocomplete="name" required />
                            <x-site.form.input name="email" type="email" class="col-span-2 sm:col-span-1" :label="__('Email')" autocomplete="email" required />
                            <x-site.form.input name="phone" type="tel" :label="__('Phone')" autocomplete="tel" />
                            <x-site.form.input name="subject" :label="__('Subject')" required />
                            <x-site.form.textarea name="message" class="col-span-2" :label="__('Message')" rows="3" required />
                        </div>

                        <div class="flex flex-col gap-3 pt-1 sm:flex-row sm:items-center sm:justify-between">
                            <p class="field-hint mt-0 max-sm:order-2 max-sm:text-center">{{ __('We reply within one working day.') }}</p>
                            <button type="submit" class="btn btn-primary w-full sm:w-auto" data-loading-text="{{ __('Sending…') }}">{{ __('Send message') }}</button>
                        </div>
                    </form>
                @endif
            </div>
        </div>

        {{-- Contact details --}}
        <aside class="space-y-4 lg:col-span-4">
            <div class="rounded-2xl bg-paper p-4 sm:p-5">
                <h2 class="text-[15px] font-semibold">{{ $site->string('company_name') }}</h2>
                <dl class="mt-3 grid grid-cols-2 gap-3 lg:grid-cols-1">
                    @foreach ($details as $detail)
                        <div @class(['flex items-start gap-2.5 sm:gap-3', 'col-span-2 lg:col-span-1' => in_array($detail['icon'], ['map-pin', 'mail'], true)])>
                            @if ($detail['icon'] === 'whatsapp')
                                <x-site.whatsapp-icon class="mt-0.5 size-[18px] shrink-0 text-accent-600" />
                            @else
                                <x-site.icon :name="$detail['icon']" class="mt-0.5 size-[18px] shrink-0 text-accent-600" />
                            @endif
                            <div class="min-w-0">
                                <dt class="text-[12px] text-mute">{{ $detail['label'] }}</dt>
                                <dd class="text-[14px] font-medium break-words">
                                    @if ($detail['href'])
                                        <a href="{{ $detail['href'] }}" @if (str_starts_with($detail['href'], 'https://')) target="_blank" rel="noopener" @endif class="transition-colors hover:text-accent-600">{{ $detail['value'] }}</a>
                                    @else
                                        {{ $detail['value'] }}
                                    @endif
                                </dd>
                            </div>
                        </div>
                    @endforeach
                </dl>
            </div>

            @if (filled($site->string('map_embed_url')))
                <iframe
                    src="{{ $site->string('map_embed_url') }}"
                    title="{{ __('Office location map') }}"
                    class="block h-44 w-full rounded-2xl border-0 sm:h-64"
                    loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade"
                    allowfullscreen
                ></iframe>
            @endif
        </aside>
    </section>
</x-layouts::site>
