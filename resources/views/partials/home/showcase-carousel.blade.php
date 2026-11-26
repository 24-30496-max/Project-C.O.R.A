@php $slides = config('greenhouse.carousel'); @endphp
<section class="cx-band" aria-label="Project showcase">
    <div class="container">
        <div class="cx-carousel" data-carousel data-autoplay="6000" role="region" aria-roledescription="carousel" aria-label="Project showcase">
            <div class="cx-track">
                @foreach ($slides as $i => $slide)
                    <article class="cx-slide @if ($i === 0) is-active @endif" data-slide role="group" aria-roledescription="slide" aria-label="{{ $i + 1 }} of {{ count($slides) }}">
                        <div class="cx-slide-media">
                            @if ($slide['image'])
                                @include('partials.home.slot', ['file' => config('greenhouse.showcase.'.$slide['image'].'.file'), 'alt' => config('greenhouse.showcase.'.$slide['image'].'.alt'), 'label' => $slide['title']])
                            @else
                                <div class="cx-mission">
                                    <p class="cx-mission-tag">{{ config('greenhouse.tagline') }}</p>
                                    <p class="cx-mission-sdg">SDG 2: Zero Hunger</p>
                                </div>
                            @endif
                        </div>
                        <div class="cx-slide-copy">
                            <p class="cx-kicker">{{ $slide['kicker'] }}</p>
                            <h2>{{ $slide['title'] }}</h2>
                            <p>{{ $slide['text'] }}</p>
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="cx-controls">
                <button class="cx-arrow" type="button" data-prev aria-label="Previous slide"><svg viewBox="0 0 20 20" width="18" height="18" aria-hidden="true" focusable="false"><path d="M12.5 4.5 7 10l5.5 5.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
                <span class="cx-counter" data-counter aria-live="polite">1 / {{ count($slides) }}</span>
                <div class="cx-dots">
                    @foreach ($slides as $i => $slide)
                        <button class="cx-dot @if ($i === 0) is-active @endif" type="button" data-dot aria-label="Go to slide {{ $i + 1 }}: {{ $slide['title'] }}"></button>
                    @endforeach
                </div>
                <button class="cx-arrow" type="button" data-next aria-label="Next slide"><svg viewBox="0 0 20 20" width="18" height="18" aria-hidden="true" focusable="false"><path d="M7.5 4.5 13 10l-5.5 5.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
            </div>
        </div>
    </div>
</section>
