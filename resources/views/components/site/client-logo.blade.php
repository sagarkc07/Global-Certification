@props(['client', 'showIndustry' => false])

@php
    $logo = $client->logoUrl();
    $showsName = $client->showsName();
@endphp

{{-- Always presentable: logo, logo + name, or a monogram + name when no logo is uploaded. --}}
<div {{ $attributes->class([
    'flex min-h-16 items-center gap-3 rounded-xl bg-white px-3.5 py-2 ring-1 ring-black/[0.07] sm:px-4',
    'justify-center' => ! $showsName,
]) }}>
    @if ($logo)
        <img
            src="{{ $logo }}"
            alt="{{ $showsName ? '' : $client->name }}"
            width="200"
            height="56"
            loading="lazy"
            decoding="async"
            @class([
                'object-contain',
                'max-h-9 w-auto max-w-[140px]' => ! $showsName,
                'h-11 w-14 shrink-0' => $showsName,
            ])
        >
    @else
        <span
            class="monogram size-9 text-[13px]"
            role="img"
            aria-label="{{ $client->name }}"
        >{{ $client->initials() }}</span>
    @endif

    @if ($showsName)
        <span class="min-w-0">
            <span class="line-clamp-3 text-[13px] leading-tight font-semibold text-ink sm:text-[14px]" @if (! $logo) aria-hidden="true" @endif>{{ $client->name }}</span>
            @if ($showIndustry && $client->industry)
                <span class="mt-0.5 block truncate text-[12px] text-mute">{{ $client->industry }}</span>
            @endif
        </span>
    @endif
</div>
