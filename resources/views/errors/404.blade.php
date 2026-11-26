@extends('errors.layout')
@section('title', 'Page not found')
@section('heading', 'We can’t find that page')
@section('message', 'The link may be old or mistyped. Try the articles or the FAQ instead.')
@section('extra')<a class="btn" href="/articles">Browse articles</a>@endsection
