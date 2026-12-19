@extends('layouts.site')
@section('title', 'Articles')
@section('description', 'Growing guides, greenhouse research, and a closer look at the technology behind C.O.R.A.')

@section('content')
<section class="journal-hero">
    <div class="container">
        <p class="profile-eyebrow">The C.O.R.A. Journal</p>
        <h1>Field notes for smarter growing.</h1>
        <p class="lede">Growing guides, greenhouse research, and a closer look at the technology behind C.O.R.A.</p>
    </div>
</section>

<div class="container section">
    <div class="journal-toolbar">
        <nav class="journal-filters" aria-label="Article topics">
            <a class="journal-filter-pill @if (! $category) is-active @endif" href="{{ route('articles.index', array_filter(['q' => $search])) }}" @if (! $category) aria-current="true" @endif>All</a>
            @foreach ($categories as $c)
                <a class="journal-filter-pill @if ($category === $c) is-active @endif" href="{{ route('articles.index', array_filter(['category' => $c, 'q' => $search])) }}" @if ($category === $c) aria-current="true" @endif>{{ $c }}</a>
            @endforeach
        </nav>

        <form class="journal-search articles-search-form" method="get" action="{{ route('articles.index') }}" role="search">
            @if ($category)<input type="hidden" name="category" value="{{ $category }}">@endif
            <label class="visually-hidden" for="q">Search articles</label>
            <input id="q" type="search" name="q" value="{{ $search }}" placeholder="Search articles">
            <button class="btn btn-sm btn-primary" type="submit">Search</button>
            @if ($search !== '')
                <a class="btn btn-sm" href="{{ route('articles.index', array_filter(['category' => $category])) }}">Clear</a>
            @endif
        </form>
    </div>

    @if ($articles->isEmpty())
        <p class="empty mt-3">No articles match that search. Try a different word, or <a href="{{ route('articles.index') }}">see all articles</a>.</p>
    @else
        <div class="journal-grid mt-3">
            @foreach ($articles as $article)
                @include('public.articles.card', ['article' => $article])
            @endforeach
        </div>
        <div class="mt-3">
            {{ $articles->links() }}
        </div>
    @endif
</div>
@endsection
