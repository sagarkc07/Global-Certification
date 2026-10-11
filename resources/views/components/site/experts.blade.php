@props(['experts'])

@if ($experts->isNotEmpty())
    <section class="py-10 sm:py-14 lg:py-16">
        <div class="container-site" data-carousel data-interval="6000" aria-roledescription="carousel" aria-label="{{ __('Our experts') }}">
            <div class="flex items-end justify-between gap-4">
                <x-site.section-heading :eyebrow="__('Our experts')" :title="__('Meet our experts')" />
                <a href="{{ route('team.index') }}" class="link-arrow shrink-0 text-[13px] sm:text-[15px]">{{ __('Meet the team') }} <x-site.icon name="arrow-right" class="size-4" /></a>
            </div>

            <div class="mt-5 rounded-2xl bg-paper p-4 sm:mt-7 sm:p-6 lg:p-7">
                <div class="fade-stack">
                    {{-- Every slide has the same layout whatever is filled in; quotes are shown on the About us page. --}}
                    @foreach ($experts as $expert)
                        <figure
                            data-slide
                            @class(['grid grid-cols-[5.5rem_minmax(0,1fr)] items-center gap-x-4 gap-y-4 sm:grid-cols-[9rem_minmax(0,1fr)] sm:grid-rows-[auto_1fr] sm:items-start sm:gap-x-7 sm:gap-y-3 lg:grid-cols-[10rem_minmax(0,1fr)]', 'is-active' => $loop->first])
                            role="group"
                            aria-roledescription="slide"
                            aria-label="{{ __(':current of :total', ['current' => $loop->iteration, 'total' => $loop->count]) }}"
                        >
                            @if ($expert->photoUrl())
                                <img src="{{ $expert->photoUrl() }}" alt="{{ $expert->name }}" width="400" height="500" loading="lazy" decoding="async" class="aspect-[4/5] w-full rounded-xl bg-white object-cover object-top sm:row-span-2">
                            @else
                                <div class="flex aspect-[4/5] w-full items-center justify-center rounded-xl bg-white sm:row-span-2">
                                    <x-site.avatar :name="$expert->name" class="size-12 text-[15px] sm:size-16 sm:text-lg" />
                                </div>
                            @endif

                            <figcaption data-slide-copy>
                                <span class="block text-[16px] leading-snug font-semibold tracking-[-0.01em] text-ink sm:text-[19px]">{{ $expert->name }}</span>
                                <span class="mt-1 block text-[13px] leading-snug text-accent-600 sm:text-[14px]">{{ $expert->role }}</span>
                            </figcaption>

                            @if ($about = $expert->bio ?: $expert->message)
                                <div class="col-span-2 sm:col-span-1 sm:col-start-2" data-slide-copy>
                                    <p class="text-[14px] leading-relaxed text-[#424245] sm:text-[15px]">{{ $about }}</p>
                                </div>
                            @endif
                        </figure>
                    @endforeach
                </div>

                @if ($experts->count() > 1)
                    <div class="mt-3 flex items-center justify-end gap-1 sm:mt-1" data-carousel-controls>
                        @foreach ($experts as $expert)
                            <button type="button" data-slide-to="{{ $loop->index }}" class="group flex h-6 items-center px-0.5" aria-current="{{ $loop->first ? 'true' : 'false' }}" aria-label="{{ __('Show expert :number', ['number' => $loop->iteration]) }}">
                                <span class="block h-1.5 w-1.5 rounded-full bg-black/20 transition-[width,background-color] duration-300 group-aria-[current=true]:w-5 group-aria-[current=true]:bg-accent-500"></span>
                            </button>
                        @endforeach
                        <button type="button" data-carousel-toggle aria-pressed="false" class="group btn-icon ml-1 size-7 text-mute hover:bg-black/[0.05] hover:text-ink">
                            <span class="sr-only">{{ __('Pause slideshow') }}</span>
                            <x-site.icon name="pause" class="size-3.5 group-aria-pressed:hidden" />
                            <x-site.icon name="play" class="hidden size-3.5 group-aria-pressed:block" />
                        </button>
                    </div>
                @endif
            </div>
        </div>
    </section>
@endif
