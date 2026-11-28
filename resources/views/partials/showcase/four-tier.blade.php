{{-- Drop-in image slot for the 4-Tier System Architecture diagram. --}}
<div class="showcase-slot-card">
    @if (file_exists(public_path('images/showcase/system-architecture.jpg')))
        <figure class="showcase-figure">
            <img src="{{ asset('images/showcase/system-architecture.jpg') }}"
                 alt="4-Tier System Architecture Diagram (Presentation, Application, Data, and Field Tiers)"
                 loading="lazy">
            <figcaption>4-Tier System Architecture Diagram (Presentation, Application, Data &amp; Field Tiers)</figcaption>
        </figure>
    @else
        <div class="showcase-placeholder">
            <p class="showcase-placeholder-title">System architecture slot</p>
            <span class="showcase-placeholder-pill">system-architecture.jpg</span>
            <p class="showcase-placeholder-path">public/images/showcase/system-architecture.jpg</p>
        </div>
    @endif
</div>