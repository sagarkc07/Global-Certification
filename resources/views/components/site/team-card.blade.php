@props(['member'])

<article {{ $attributes->merge(['class' => 'card flex flex-col overflow-hidden']) }} data-reveal>
    @if ($member->photoUrl())
        <img src="{{ $member->photoUrl() }}" alt="{{ $member->name }}" width="600" height="750" loading="lazy" decoding="async" class="aspect-square w-full object-cover object-top sm:aspect-[4/5]">
    @else
        <div class="flex aspect-square items-center justify-center bg-paper sm:aspect-[4/5]">
            <x-site.avatar :name="$member->name" class="size-14 text-base sm:size-20 sm:text-xl" />
        </div>
    @endif

    <div class="flex flex-1 flex-col p-3 sm:p-5">
        <h3 class="text-[14px] leading-snug font-semibold tracking-[-0.01em] sm:text-[16px]">{{ $member->name }}</h3>
        <p class="text-[12.5px] leading-snug text-accent-600 sm:text-[14px]">{{ $member->role }}</p>

        @if ($member->bio)
            <p class="mt-2 line-clamp-3 text-[12.5px] leading-snug text-mute sm:line-clamp-none sm:text-[14px] sm:leading-relaxed">{{ $member->bio }}</p>
        @endif

        @if ($member->message)
            <blockquote class="mt-3 border-l-2 border-accent-500/30 pl-3 text-[14px] leading-relaxed text-[#424245] max-sm:hidden">
                <p>&ldquo;{{ $member->message }}&rdquo;</p>
            </blockquote>
        @endif
    </div>
</article>
