<a class="journal-card" href="{{ route('articles.show', $article) }}">
    <div class="journal-card-media">
        @if ($article->cover_image_path)
            <img src="{{ asset('storage/'.$article->cover_image_path) }}" alt="{{ $article->cover_image_alt ?: $article->title }}" loading="lazy">
        @elseif ($article->image)
            <img src="{{ asset($article->image) }}" alt="{{ $article->image_alt ?: $article->title }}" loading="lazy">
        @else
            <div class="journal-card-placeholder" aria-hidden="true">
                <svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M10 30 32 14l22 16v22H10V30Z"/>
                    <path d="M22 52V36h20v16"/>
                    <path d="M32 14v38"/>
                    <path d="M10 30h44"/>
                </svg>
            </div>
        @endif
    </div>
    <div class="journal-card-body">
        <div class="journal-card-meta">
            <span class="chip">{{ $article->category }}</span>
            <span class="small muted nowrap">{{ $article->published_at?->format('d M Y') ?? '–' }}</span>
        </div>
        <h3>{{ $article->title }}</h3>
        <p class="journal-card-summary">{{ $article->summary }}</p>
        <div class="journal-card-foot">
            <span>{{ $article->reading_minutes ?? 5 }} min</span>
            <span>{{ $article->likes_count ?? 0 }} {{ \Illuminate\Support\Str::plural('like', $article->likes_count ?? 0) }} · {{ $article->comments_count ?? 0 }} {{ \Illuminate\Support\Str::plural('comment', $article->comments_count ?? 0) }}</span>
        </div>
    </div>
</a>
