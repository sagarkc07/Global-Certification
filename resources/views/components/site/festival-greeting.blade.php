{{-- Festival greeting: an animated, illustrated greeting card over the dimmed page, with confetti (or petals, or colour powder) and fireworks from resources/js/festive.js. Stays hidden without JavaScript. --}}
@if ($greeting)
    @php
        $theme = $greeting->theme;
        [$titleFirst, $titleSecond] = $greeting->titleLines();
        $titleChars = max(8, mb_strlen($titleFirst), mb_strlen($titleSecond ?? ''));
    @endphp
    <div
        class="festive"
        data-festive="{{ $greeting->sessionKey() }}"
        data-festive-colors="{{ implode(',', $theme->colors()) }}"
        data-festive-particles="{{ $theme->particles() }}"
        @if ($isPreview) data-festive-preview @endif
        style="--festive-accent: {{ $theme->accent() }};"
        hidden
    >
        <div class="festive-backdrop"></div>
        <div class="festive-stage" role="dialog" aria-modal="true" aria-labelledby="festive-greeting" @if ($greeting->message) aria-describedby="festive-message" @endif>
            <div class="festive-text">
                @if ($isPreview)
                    <p class="festive-preview-note">{{ __('Preview: only staff see this link') }}</p>
                @endif
                <div class="festive-card festive-card--{{ $theme->value }}">
                    <x-dynamic-component :component="'site.festive.scenes.'.$theme->value"/>
                    <div class="festive-card-body">
                        <x-site.festive.flourish/>
                        <h2 class="festive-title" id="festive-greeting" lang="ne" style="--title-chars: {{ $titleChars }}">
                            <span class="festive-title-line">{{ $titleFirst }}</span>
                            @if ($titleSecond)
                                <span class="festive-title-line festive-title-line--second">{{ $titleSecond }}</span>
                            @endif
                        </h2>
                        <x-site.festive.flourish flip/>
                        @if ($greeting->message)
                            <p class="festive-message" id="festive-message">{{ $greeting->message }}</p>
                        @endif
                    </div>
                </div>
                @if ($greeting->heading)
                    <p class="festive-heading">{{ $greeting->heading }}</p>
                @endif
                <a href="{{ $greeting->linkUrl() }}" class="festive-link" data-festive-link>{{ $greeting->link_label }}<span aria-hidden="true">&rarr;</span></a>
                <button type="button" class="festive-hint" data-festive-close>
                    <span class="festive-hint-pointer">{{ __('Click anywhere or press Esc to continue') }}</span>
                    <span class="festive-hint-touch">{{ __('Tap anywhere to continue') }}</span>
                </button>
            </div>
        </div>
    </div>
@endif
