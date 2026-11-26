@extends('layouts.site')
@section('title', 'Articles')
@section('description', 'Articles on food security, SDG 2 and growing lettuce in a smart greenhouse.')

@section('content')
<div class="container section">
    <div class="page-head">
        <h1>Articles</h1>
        <p class="lede">Plain-language guides on food security, greenhouse farming and the sensors behind Project C.O.R.A.</p>
    </div>

    <form class="cluster mb-2" method="get" action="{{ route('articles.index') }}" role="search">
        @if ($category)<input type="hidden" name="category" value="{{ $category }}">@endif
        <label class="visually-hidden" for="q">Search articles</label>
        <input id="q" type="search" name="q" value="{{ $search }}" placeholder="Search articles" class="maxw-s">
        <button class="btn btn-primary" type="submit">Search</button>
        @if ($search !== '')<a href="{{ route('articles.index', array_filter(['category' => $category])) }}">Clear search</a>@endif
    </form>

    <nav class="filters" aria-label="Article topics">
        <a href="{{ route('articles.index', array_filter(['q' => $search])) }}" @if (! $category) aria-current="true" @endif>All</a>
        @foreach ($categories as $c)
            <a href="{{ route('articles.index', array_filter(['category' => $c, 'q' => $search])) }}" @if ($category === $c) aria-current="true" @endif>{{ $c }}</a>
        @endforeach
    </nav>

    @if ($articles->isEmpty())
        <p class="empty">No articles match that search. Try a different word, or <a href="{{ route('articles.index') }}">see all articles</a>.</p>
    @else
        <div class="grid grid-3">
            @foreach ($articles as $article)
                @include('public.articles.card', ['article' => $article])
            @endforeach
        </div>
        {{ $articles->links() }}
    @endif
</div>
@endsection
