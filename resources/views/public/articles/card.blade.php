<a class="post-card" href="{{ route('articles.show', $article) }}">
    @if ($article->cover_image_path)
        <img src="{{ asset('storage/'.$article->cover_image_path) }}" alt="{{ $article->cover_image_alt ?: $article->title }}" width="720" height="300" loading="lazy">
    @elseif ($article->image)
        <img src="{{ asset($article->image) }}" alt="" width="720" height="300" loading="lazy">
    @else
        <div class="thumb" aria-hidden="true">{{ $article->category }}</div>
    @endif
    <div class="body">
        <span class="chip">{{ $article->category }}</span>
        <h3>{{ $article->title }}</h3>
        <p class="muted">{{ $article->summary }}</p>
        <p class="meta">{{ $article->reading_minutes }} min read · {{ $article->published_at?->format('M j, Y') }}</p>
    </div>
</a>
