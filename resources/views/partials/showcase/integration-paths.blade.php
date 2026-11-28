{{-- Drop-in image slot for Figure 3: Input-Process-Output (IPO) Conceptual Framework. --}}
<div class="showcase-slot-card">
    @if (file_exists(public_path('images/showcase/ipo-framework.jpg')))
        <figure class="showcase-figure">
            <img src="{{ asset('images/showcase/ipo-framework.jpg') }}"
                 alt="Input-Process-Output (IPO) Conceptual Framework"
                 loading="lazy">
            <figcaption>Figure 3: Input-Process-Output (IPO) Conceptual Framework</figcaption>
        </figure>
    @else
        <div class="showcase-placeholder">
            <p class="showcase-placeholder-title">IPO framework slot</p>
            <span class="showcase-placeholder-pill">ipo-framework.jpg</span>
            <p class="showcase-placeholder-path">public/images/showcase/ipo-framework.jpg</p>
        </div>
    @endif
</div>