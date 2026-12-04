@extends('layouts.site')
@section('title', $article->title)
@section('description', $article->summary)

@section('content')
<article class="container section">
    <header class="article-head">
        <a href="{{ route('articles.index', ['category' => $article->category]) }}" class="chip">{{ $article->category }}</a>
        <h1>{{ $article->title }}</h1>
        <p class="meta">{{ $article->reading_minutes }} min read · {{ $article->published_at?->format('F j, Y') }} · {{ number_format($views) }} {{ \Illuminate\Support\Str::plural('view', $views) }}</p>
    </header>

    @if ($article->cover_image_path)
        <figure class="article-figure">
            <img src="{{ asset('storage/'.$article->cover_image_path) }}" alt="{{ $article->cover_image_alt ?: $article->title }}" width="720" height="300">
        </figure>
    @elseif ($article->image)
        <figure class="article-figure">
            <img src="{{ asset($article->image) }}" alt="{{ $article->image_alt }}" width="720" height="300">
        </figure>
    @endif

    <div class="prose">{!! $article->bodyHtml() !!}</div>

    <section class="reactions" id="reactions" aria-label="Reactions">
        <div class="cluster">
            @auth
                @if (auth()->user()->hasVerifiedEmail() && auth()->user()->canUseDashboard())
                    <form method="post" action="{{ route('articles.like', $article) }}">@csrf
                        <button class="btn btn-sm @if ($liked) btn-primary @endif" type="submit" aria-pressed="{{ $liked ? 'true' : 'false' }}">{{ $liked ? 'Liked' : 'Like' }} · {{ $article->likes_count }}</button>
                    </form>
                @elseif (! auth()->user()->hasVerifiedEmail())
                    <span class="muted">{{ $article->likes_count }} {{ \Illuminate\Support\Str::plural('like', $article->likes_count) }}. <a href="{{ route('verification.notice') }}">Verify your email</a> to react.</span>
                @else
                    <span class="muted">{{ $article->likes_count }} {{ \Illuminate\Support\Str::plural('like', $article->likes_count) }}. Reactions are restricted to approved Nora's Farm Staff and Owner accounts.</span>
                @endif
            @else
                <span class="muted">{{ $article->likes_count }} {{ \Illuminate\Support\Str::plural('like', $article->likes_count) }}. <a href="{{ route('login') }}">Sign in</a> (verified Nora's Farm Staff and Owner accounts only) to react.</span>
            @endauth
            <button class="btn btn-sm" type="button" data-share data-url="{{ route('articles.show', $article) }}" data-count-url="{{ route('articles.share', $article) }}">Share · {{ $article->shares_count }}</button>
            <span id="share-status" class="small muted" role="status"></span>
        </div>
    </section>

    <section id="comments" class="mt-4 maxw-m" aria-labelledby="comments-h">
        <h2 id="comments-h">Comments ({{ $comments->count() }})</h2>

        @auth
            @if (auth()->user()->hasVerifiedEmail() && auth()->user()->canUseDashboard())
                <form class="mt-2" method="post" action="{{ route('articles.comment', $article) }}">@csrf
                    <div class="field">
                        <label for="body">Add a comment</label>
                        <textarea id="body" name="body" rows="3" maxlength="1000" required @error('body') aria-invalid="true" @enderror>{{ old('body') }}</textarea>
                        @error('body')<p class="error">{{ $message }}</p>@enderror
                    </div>
                    <div class="form-actions"><button class="btn btn-primary" type="submit">Post comment</button></div>
                </form>
            @elseif (! auth()->user()->hasVerifiedEmail())
                <p class="flash mt-2"><a href="{{ route('verification.notice') }}">Verify your email address</a> to post comments.</p>
            @else
                <p class="flash mt-2">Article discussions are restricted to approved Nora's Farm Staff and Owner accounts.</p>
            @endif
        @else
            <p class="flash mt-2">Article discussions are restricted to verified Nora's Farm Staff and Owner accounts. <a href="{{ route('login') }}">Sign in</a> if you have a staff or owner account.</p>
        @endauth

        @forelse ($comments as $c)
            <div class="comment">
                <p class="who">{{ $c->user->name }} <span class="muted small">{{ $c->created_at->diffForHumans() }}</span></p>
                <p class="pre-wrap">{{ $c->body }}</p>
            </div>
        @empty
            <p class="empty mt-2">No comments yet. Be the first to share what you have learned.</p>
        @endforelse
    </section>

    @if ($related->isNotEmpty())
        <section class="mt-4" aria-labelledby="related-h">
            <h2 id="related-h">Keep reading</h2>
            <div class="grid grid-3 mt-2">
                @foreach ($related as $r)
                    @include('public.articles.card', ['article' => $r])
                @endforeach
            </div>
        </section>
    @endif
</article>
@endsection
