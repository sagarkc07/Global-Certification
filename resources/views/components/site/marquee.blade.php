@props(['clients'])

@if ($clients->isNotEmpty())
    <div class="marquee overflow-hidden" tabindex="0" aria-label="{{ __('Our clients') }}" style="--marquee-duration: {{ max(30, $clients->count() * 5) }}s">
        <div class="marquee-track">
            @foreach ([false, true] as $duplicate)
                <ul class="flex shrink-0 items-center gap-3 pr-3" @if ($duplicate) aria-hidden="true" inert @endif>
                    @foreach ($clients as $client)
                        <li class="shrink-0"><x-site.client-logo :client="$client" class="w-max max-w-[280px] sm:max-w-[320px]" /></li>
                    @endforeach
                </ul>
            @endforeach
        </div>
    </div>
@endif
