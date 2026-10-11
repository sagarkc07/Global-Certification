@php($steps = $site->list('process_steps'))

<ol {{ $attributes->merge(['class' => 'grid gap-x-8 gap-y-5 sm:grid-cols-2 lg:grid-cols-3']) }}>
    @foreach ($steps as $index => $step)
        <li class="flex gap-3.5" data-reveal>
            <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-full bg-accent-500 text-[13px] font-semibold text-white tabular-nums">{{ $index + 1 }}</span>
            <div>
                <h3 class="text-[15px] font-semibold sm:text-[16px]">{{ $step['title'] ?? '' }}</h3>
                <p class="mt-1 text-[14px] leading-relaxed text-mute">{{ $step['text'] ?? '' }}</p>
            </div>
        </li>
    @endforeach
</ol>
