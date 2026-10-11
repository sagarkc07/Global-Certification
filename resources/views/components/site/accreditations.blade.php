@props(['accreditations'])

@if ($accreditations->isNotEmpty())
    <div {{ $attributes->class(['flex flex-wrap items-center gap-x-5 gap-y-3']) }}>
        <p class="w-full text-[12px] font-semibold tracking-[0.06em] text-mute uppercase sm:w-auto">{{ __('Accredited by') }}</p>
        <ul class="flex flex-wrap items-center gap-2">
            @foreach ($accreditations as $accreditation)
                @php
                    $link = $accreditation->link();
                    $tag = $link ? 'a' : 'div';
                @endphp
                <li>
                    <{{ $tag }}
                        @if ($link) href="{{ $link }}" target="_blank" rel="noopener noreferrer" @endif
                        class="flex h-14 items-center gap-2.5 rounded-xl bg-white px-3 ring-1 ring-black/[0.07]"
                    >
                        @if ($accreditation->logoUrl())
                            <img src="{{ $accreditation->logoUrl() }}" alt="{{ $accreditation->name }}" width="120" height="40" loading="lazy" decoding="async" class="max-h-10 w-auto max-w-[110px] object-contain">
                        @else
                            <x-site.icon name="check-badge" class="size-5 shrink-0 text-accent-600" />
                            <span class="max-w-[170px] truncate text-[13px] font-semibold">{{ $accreditation->name }}</span>
                        @endif
                        @if ($accreditation->reference)
                            <span class="border-l border-black/[0.08] pl-2.5 text-[11px] leading-tight text-mute">{{ $accreditation->reference }}</span>
                        @endif
                    </{{ $tag }}>
                </li>
            @endforeach
        </ul>
    </div>
@endif
