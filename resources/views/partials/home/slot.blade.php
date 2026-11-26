{{-- Image slot with placeholder fallback.
     Params: $file (filename in public/images/showcase), $alt, optional $label (placeholder heading). --}}
@php
    $rel = trim(config('greenhouse.showcase_dir', 'images/showcase'), '/').'/'.$file;
    $present = file_exists(public_path($rel));
@endphp
@if ($present)
    <img class="cx-img" src="{{ asset($rel) }}" alt="{{ $alt }}" loading="lazy">
@else
    <div class="cx-slot" role="img" aria-label="Image placeholder for {{ $file }}">
        <span class="cx-slot-label">{{ $label ?? 'Image slot' }}</span>
        <code class="cx-slot-file">{{ $file }}</code>
        <span class="cx-slot-path">public/{{ $rel }}</span>
    </div>
@endif
