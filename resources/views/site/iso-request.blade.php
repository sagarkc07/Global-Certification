<x-layouts::site
    :title="$selectedStandard ? __('Request :code certification', ['code' => $selectedStandard->code]) : __('Request ISO Certification')"
    :description="__('Request a free ISO certification quotation in Nepal. Tell us about your organisation and our experts will contact you within one working day.')"
>
    @php
        $standardOptions = $standards->mapWithKeys(fn ($standard) => [$standard->id => "{$standard->code} – {$standard->name}"])->all();
        $employeeOptions = array_combine(\App\Models\IsoRequest::EMPLOYEE_RANGES, \App\Models\IsoRequest::EMPLOYEE_RANGES);
        $phone = $site->string('contact_phone');
    @endphp

    <x-site.page-hero
        :eyebrow="__('Request a quotation')"
        :title="__('Request ISO certification')"
        :subtitle="__('Free and without obligation. We reply within one working day with a fixed-fee quotation.')"
        :breadcrumbs="[__('ISO Certification') => route('iso.index')]"
    />

    <section class="container-site grid grid-cols-1 gap-6 py-6 sm:py-10 lg:grid-cols-12 lg:gap-10 lg:py-14">
        <div class="lg:col-span-8">
            <form method="POST" action="{{ route('iso-requests.store') }}" class="relative space-y-6" data-submit-once data-confirm-details novalidate>
                @csrf
                <x-site.form.spam-guard />
                <x-site.form.confirm-details
                    :fields="['company_name' => __('Organisation'), 'contact_name' => __('Name'), 'email' => __('Email'), 'phone' => __('Phone')]"
                    :note="__('We will send your quotation to this email and may call this number. Please make sure both are correct.')"
                    :send-label="__('Yes, request quotation')"
                />

                @foreach ([
                    1 => __('Certification'),
                    2 => __('Your organisation'),
                    3 => __('Contact person'),
                ] as $number => $title)
                    <fieldset @class(['border-t border-black/[0.06] pt-6' => ! $loop->first])>
                        <legend class="float-left mb-4 flex w-full items-center gap-2.5 text-[16px] font-semibold">
                            <span class="inline-flex size-6 items-center justify-center rounded-full bg-accent-500 text-[12px] text-white">{{ $number }}</span>
                            {{ $title }}
                        </legend>
                        <div class="clear-left grid gap-4 sm:grid-cols-2">
                            @if ($number === 1)
                                <x-site.form.select
                                    name="iso_standard_id"
                                    class="sm:col-span-2"
                                    :label="__('Which standard are you interested in?')"
                                    :options="$standardOptions"
                                    :value="$selectedStandard?->id"
                                    :placeholder="__('Not sure yet, please advise me')"
                                />
                            @elseif ($number === 2)
                                <x-site.form.input name="company_name" class="sm:col-span-2" :label="__('Organisation name')" autocomplete="organization" required />
                                <x-site.form.input name="industry" :label="__('Industry')" :hint="__('e.g. Manufacturing, Healthcare, IT')" />
                                <x-site.form.select name="employees" :label="__('Number of employees')" :options="$employeeOptions" :placeholder="__('Select a range')" />
                                <x-site.form.input name="address" class="sm:col-span-2" :label="__('Address')" autocomplete="street-address" />
                            @else
                                <x-site.form.input name="contact_name" class="sm:col-span-2" :label="__('Your name')" autocomplete="name" :value="auth()->user()?->name" required />
                                <x-site.form.input name="email" type="email" :label="__('Email')" autocomplete="email" :value="auth()->user()?->email" required />
                                <x-site.form.input name="phone" type="tel" :label="__('Phone')" autocomplete="tel" required />
                                <x-site.form.textarea name="message" class="sm:col-span-2" :label="__('Anything else we should know?')" rows="3" />
                            @endif
                        </div>
                    </fieldset>
                @endforeach

                <div class="flex flex-col gap-3 border-t border-black/[0.06] pt-5 sm:flex-row sm:items-center sm:justify-between">
                    <p class="flex items-start gap-2 text-[13px] text-mute max-sm:order-2 sm:max-w-sm">
                        <x-site.icon name="lock" class="mt-0.5 size-4 shrink-0" />
                        {{ __('Your details are only used to prepare your quotation.') }}
                    </p>
                    <button type="submit" class="btn btn-primary w-full sm:w-auto" data-loading-text="{{ __('Sending…') }}">{{ __('Request quotation') }}</button>
                </div>
            </form>
        </div>

        <aside class="lg:col-span-4">
            <div class="space-y-4 lg:sticky lg:top-24">
                <div class="rounded-2xl bg-paper p-4 sm:p-5">
                    <h2 class="text-[15px] font-semibold">{{ __('What happens next') }}</h2>
                    <ol class="mt-3 space-y-3">
                        @foreach ([
                            __('We review your request and may call to clarify scope.'),
                            __('You receive a written, fixed-fee quotation by email.'),
                            __('Once accepted, we agree dates for the Stage 1 and Stage 2 audits.'),
                        ] as $step)
                            <li class="flex gap-3 text-[14px] leading-snug">
                                <span class="inline-flex size-6 shrink-0 items-center justify-center rounded-full bg-white text-[12px] font-semibold ring-1 ring-black/10">{{ $loop->iteration }}</span>
                                <span class="pt-0.5">{{ $step }}</span>
                            </li>
                        @endforeach
                    </ol>
                </div>

                @if ($phone)
                    <div class="flex items-center justify-between gap-3 rounded-2xl bg-accent-50 p-4 sm:p-5">
                        <div>
                            <p class="text-[15px] font-semibold">{{ __('Prefer to talk?') }}</p>
                            <p class="text-[13px] text-mute">{{ __('Call us during office hours.') }}</p>
                        </div>
                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" class="btn btn-primary btn-sm shrink-0">
                            <x-site.icon name="phone" class="size-4" />
                            {{ __('Call') }}
                        </a>
                    </div>
                @endif
            </div>
        </aside>
    </section>
</x-layouts::site>
