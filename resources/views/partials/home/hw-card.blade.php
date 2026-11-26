<article class="cx-hw cx-hw-{{ $kind }}" data-hw>
    <button class="cx-hw-head" type="button" aria-expanded="false">
        <span class="cx-hw-text">
            <strong>{{ $name }}</strong>
            <span class="muted small">{{ $sub }}</span>
            <span class="chip chip-mute">{{ $tag }}</span>
        </span>
        <span class="cx-chev" aria-hidden="true"></span>
    </button>
    <div class="cx-hw-more">
        <div class="cx-hw-inner">
            <ul>
                @foreach ($points as $p)<li>{{ $p }}</li>@endforeach
            </ul>
        </div>
    </div>
</article>
