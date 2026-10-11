@props(['inverted' => false, 'compact' => false])

<a href="{{ route('home') }}" {{ $attributes->merge(['class' => 'inline-flex shrink-0 items-center gap-2']) }}>
    <img src="{{ asset('images/logo-sm.png') }}" alt="" width="240" height="228" @class(['w-auto', 'h-9' => $compact, 'h-11 lg:h-12' => ! $compact])>
    <span @class(['text-[15px] font-semibold tracking-[-0.015em] lg:text-[16px]', 'text-white' => $inverted, 'text-ink' => ! $inverted])>{{ $site->string('company_name') }}</span>
</a>
