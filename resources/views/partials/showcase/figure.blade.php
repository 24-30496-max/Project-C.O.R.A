{{-- Showcase image slot. Usage: @include('partials.showcase.figure', ['key' => 'noras-farm'])
     Renders the real image when public/images/showcase/<file> exists, otherwise a labelled placeholder. --}}
@php
    $slot = config('greenhouse.showcase.'.$key);
    $relative = trim(config('greenhouse.showcase_dir', 'images/showcase'), '/').'/'.$slot['file'];
    $present = file_exists(public_path($relative));
@endphp
<figure class="article-figure">
    @if ($present)
        <img src="{{ asset($relative) }}" alt="{{ $slot['alt'] }}" loading="lazy">
    @else
        <div class="empty" role="img" aria-label="Image placeholder for {{ $slot['file'] }}">
            <p><strong>Image slot</strong> <span class="chip chip-mute">Not added yet</span></p>
            <p class="mt-1"><code>public/{{ $relative }}</code></p>
            <p class="hint mt-1">Drop the file with this exact name into <code>public/{{ trim(config('greenhouse.showcase_dir', 'images/showcase'), '/') }}/</code> and it appears here.</p>
        </div>
    @endif
    <figcaption class="muted small mt-1">{{ $slot['caption'] }}</figcaption>
</figure>
