<x-layouts::site :title="__('Thank you')" noindex>
    @php
        $messages = [
            'iso' => [__('Your quotation request has been received'), __('A certification manager will review your details and contact you within one working day.')],
            'order' => [__('Your order has been received'), __('We will call you shortly to confirm the details, delivery and payment. Nothing has been charged online.')],
            'enquiry' => [__('Thank you for your enquiry'), __('A specialist will get back to you within one working day.')],
            'contact' => [__('Your message has been sent'), __('Thank you for getting in touch. We usually reply within one working day.')],
        ];
        [$heading, $text] = $messages[$type] ?? $messages['contact'];
    @endphp

    @push('head')
        <script>window.gtag && gtag('event', 'generate_lead', { form_type: @js(array_key_exists($type, $messages) ? $type : 'contact') });</script>
    @endpush

    <section class="bg-paper">
        <div class="container-site flex justify-center py-10 sm:py-16">
            <div class="card w-full max-w-lg p-5 text-center sm:p-8">
                <span class="mx-auto inline-flex size-14 items-center justify-center rounded-full bg-emerald-500 text-white">
                    <x-site.icon name="check" class="size-7" />
                </span>
                <h1 class="mt-5 text-[1.4rem] leading-tight font-semibold tracking-[-0.02em] text-balance sm:text-[1.7rem]" role="status">{{ $heading }}</h1>
                <p class="mx-auto mt-2 max-w-md text-[15px] leading-relaxed text-mute">{{ $text }}</p>

                <dl class="mt-5 grid gap-2 text-left sm:grid-cols-2">
                    <div class="rounded-xl bg-paper p-3">
                        <dt class="text-[12px] text-mute">{{ __('Reference number') }}</dt>
                        <dd class="mt-0.5 font-mono text-[17px] font-semibold tracking-wide">{{ $reference }}</dd>
                    </div>
                    @if ($email)
                        <div class="rounded-xl bg-paper p-3">
                            <dt class="text-[12px] text-mute">{{ __('We will reply to') }}</dt>
                            <dd class="mt-0.5 text-[14px] font-medium break-all">{{ $email }}</dd>
                        </div>
                    @endif
                </dl>

                <div class="mt-5 grid grid-cols-2 gap-2">
                    <a href="{{ route('home') }}" class="btn btn-primary">{{ __('Back to home') }}</a>
                    <a href="{{ route('products.index') }}" class="btn btn-secondary">{{ __('Browse products') }}</a>
                </div>
            </div>
        </div>
    </section>
</x-layouts::site>
