@php $keys = config('greenhouse.blueprints'); @endphp
<div class="cx-blueprints" data-carousel>
    <div class="cx-tabs" role="tablist" aria-label="Diagrams">
        @foreach ($keys as $i => $key)
            <button class="cx-tab @if ($i === 0) is-active @endif" type="button" role="tab" data-dot aria-selected="{{ $i === 0 ? 'true' : 'false' }}">{{ ['ipo-framework' => 'IPO', 'system-architecture' => '4-Tier', 'system-integration' => '12-Path', 'dfd-level1' => 'DFD', 'database-erd' => 'ERD'][$key] ?? $key }}</button>
        @endforeach
    </div>
    <div class="cx-track">
        @foreach ($keys as $i => $key)
            @php $d = config('greenhouse.showcase.'.$key); @endphp
            <figure class="cx-slide cx-bp @if ($i === 0) is-active @endif" data-slide role="tabpanel">
                <button class="cx-zoom" type="button" data-zoom aria-label="Zoom in: {{ $d['caption'] }}">
                    @include('partials.home.slot', ['file' => $d['file'], 'alt' => $d['alt'], 'label' => 'Diagram slot'])
                    <span class="cx-zoom-hint" aria-hidden="true">Click to zoom</span>
                </button>
                <figcaption data-caption>{{ $d['caption'] }}</figcaption>
            </figure>
        @endforeach
    </div>
    <div class="cx-controls">
        <button class="cx-arrow" type="button" data-prev aria-label="Previous diagram"><svg viewBox="0 0 20 20" width="18" height="18" aria-hidden="true" focusable="false"><path d="M12.5 4.5 7 10l5.5 5.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
        <span class="cx-counter" data-counter aria-live="polite">1 / {{ count($keys) }}</span>
        <button class="cx-arrow" type="button" data-next aria-label="Next diagram"><svg viewBox="0 0 20 20" width="18" height="18" aria-hidden="true" focusable="false"><path d="M7.5 4.5 13 10l-5.5 5.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
    </div>
</div>
<dialog class="cx-lightbox" data-lightbox aria-label="Diagram viewer">
    <div class="cx-lb-bar">
        <p class="cx-lb-caption" data-lb-caption></p>
        <button class="btn btn-sm" type="button" data-lb-close>Close</button>
    </div>
    <div class="cx-lb-body" data-lb-body></div>
    <p class="cx-lb-hint">Click the image to toggle full size. Press Esc to close.</p>
</dialog>
