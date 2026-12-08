@extends('layouts.site')
@section('title', $article->title)
@section('description', $article->summary)

@section('content')
<article class="container section reader-shell">
    <header class="reader-head">
        <div class="cluster">
            <a class="btn btn-sm" href="{{ route('articles.index') }}">← Back to Articles</a>
            <a href="{{ route('articles.index', ['category' => $article->category]) }}" class="chip">{{ $article->category }}</a>
        </div>
        <h1>{{ $article->title }}</h1>
        @if ($article->summary)
            <p class="reader-summary">{{ $article->summary }}</p>
        @endif
        <p class="reader-meta">
            C.O.R.A. Project Team · {{ $article->published_at?->format('d M Y') ?? '–' }} · {{ $article->reading_minutes ?? 5 }} min · {{ number_format($views) }} {{ \Illuminate\Support\Str::plural('view', $views) }}
        </p>
    </header>

    @if ($article->cover_image_path)
        <figure class="reader-hero-figure">
            <img src="{{ asset('storage/'.$article->cover_image_path) }}" alt="{{ $article->cover_image_alt ?: $article->title }}">
            @if ($article->cover_image_alt)
                <figcaption class="small muted">{{ $article->cover_image_alt }}</figcaption>
            @endif
        </figure>
    @elseif ($article->image)
        <figure class="reader-hero-figure">
            <img src="{{ asset($article->image) }}" alt="{{ $article->image_alt ?: $article->title }}">
            @if ($article->image_alt)
                <figcaption class="small muted">{{ $article->image_alt }}</figcaption>
            @endif
        </figure>
    @endif

    <div class="reader-grid">
        <div class="reader-main">
            <div class="prose reader-prose">{!! $article->bodyHtml() !!}</div>

            <section class="reader-actions-bar" id="reactions" aria-label="Reactions">
                <div class="cluster">
                    @auth
                        @if (auth()->user()->hasVerifiedEmail() && auth()->user()->canUseDashboard())
                            <form method="post" action="{{ route('articles.like', $article) }}">@csrf
                                <button class="btn btn-sm @if ($liked) btn-primary @endif" type="submit" aria-pressed="{{ $liked ? 'true' : 'false' }}">{{ $liked ? 'Liked' : 'Like' }} · {{ $article->likes_count }}</button>
                            </form>
                        @elseif (! auth()->user()->hasVerifiedEmail())
                            <span class="muted small">{{ $article->likes_count }} {{ \Illuminate\Support\Str::plural('like', $article->likes_count) }}. <a href="{{ route('verification.notice') }}">Verify your email</a> to react.</span>
                        @else
                            <span class="muted small">{{ $article->likes_count }} {{ \Illuminate\Support\Str::plural('like', $article->likes_count) }}. Reactions are restricted to approved Nora's Farm Staff and Owner accounts.</span>
                        @endif
                    @else
                        <span class="muted small">{{ $article->likes_count }} {{ \Illuminate\Support\Str::plural('like', $article->likes_count) }}. <a href="{{ route('login') }}">Sign in</a> to react.</span>
                    @endauth
                    <button class="btn btn-sm" type="button" data-share data-url="{{ route('articles.show', $article) }}" data-count-url="{{ route('articles.share', $article) }}">Share · {{ $article->shares_count }}</button>
                    <a class="btn btn-sm" href="#comments">Comment · {{ $comments->count() }}</a>
                    <span id="share-status" class="small muted" role="status"></span>
                </div>
            </section>

            <section id="comments" class="reader-comments" aria-labelledby="comments-h">
                <h2 id="comments-h">Comments ({{ $comments->count() }})</h2>

                <form class="mt-2" method="post" action="{{ route('articles.comment', $article) }}">
                    @csrf
                    @guest
                        <p class="small muted">Posting as guest · <a href="{{ route('login') }}">Sign in</a> if you have an account.</p>
                        <div class="field mt-1">
                            <label for="author_name">Your Name</label>
                            <input id="author_name" type="text" name="author_name" maxlength="80" value="{{ old('author_name') }}" placeholder="Enter your name" required @error('author_name') aria-invalid="true" @enderror>
                            @error('author_name')<p class="error">{{ $message }}</p>@enderror
                        </div>
                    @else
                        <p class="small muted">Commenting as <strong>{{ auth()->user()->name }}</strong></p>
                    @endguest

                    <div class="field mt-1">
                        <label for="body">Add a comment</label>
                        <textarea id="body" name="body" rows="3" maxlength="1000" required @error('body') aria-invalid="true" @enderror>{{ old('body') }}</textarea>
                        @error('body')<p class="error">{{ $message }}</p>@enderror
                    </div>
                    <div class="form-actions"><button class="btn btn-primary btn-sm" type="submit">Post comment</button></div>
                </form>

                @forelse ($comments as $c)
                    @php
                        $commentAuthor = $c->user?->name ?? $c->author_name ?? 'Guest Reader';
                        $roleBadge = $c->user?->isOwner() ? 'Owner' : ($c->user?->isStaff() ? 'Staff' : 'Reader');
                        $roleClass = $c->user?->isOwner() ? 'chip-ok' : ($c->user?->isStaff() ? 'chip' : 'chip-mute');
                    @endphp
                    <div class="comment">
                        <p class="who">
                            <strong>{{ $commentAuthor }}</strong>
                            <span class="chip {{ $roleClass }}">{{ $roleBadge }}</span>
                            <span class="muted small">{{ $c->created_at->diffForHumans() }}</span>
                        </p>
                        <p class="pre-wrap">{{ $c->body }}</p>
                    </div>
                @empty
                    <p class="empty mt-2">No comments yet. Be the first to share what you have learned.</p>
                @endforelse
            </section>
        </div>

        @if ($related->isNotEmpty())
            <aside class="reader-sidebar" aria-labelledby="related-h">
                <div class="reader-related-card">
                    <p class="profile-eyebrow">Keep Reading</p>
                    <h2 id="related-h">Related articles</h2>
                    <div class="reader-related-list">
                        @foreach ($related as $r)
                            <a class="reader-related-item" href="{{ route('articles.show', $r) }}">
                                @if ($r->cover_image_path)
                                    <img class="reader-related-thumb" src="{{ asset('storage/'.$r->cover_image_path) }}" alt="" loading="lazy">
                                @elseif ($r->image)
                                    <img class="reader-related-thumb" src="{{ asset($r->image) }}" alt="" loading="lazy">
                                @else
                                    <span class="reader-related-thumb reader-related-thumb-empty" aria-hidden="true"></span>
                                @endif
                                <div>
                                    <strong>{{ $r->title }}</strong>
                                    <div class="small muted">{{ $r->reading_minutes ?? 5 }} min · {{ $r->published_at?->format('d M Y') }}</div>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </div>
            </aside>
        @endif
    </div>
</article>
@endsection
