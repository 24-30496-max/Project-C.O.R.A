@extends('layouts.site')
@section('title', 'Frequently asked questions')
@section('description', 'Answers about power cuts, automatic watering, the emergency stop, sensors, accounts and privacy.')

@section('content')
<div class="container section">
    <div class="page-head">
        <h1>Frequently asked questions</h1>
        <p class="lede">Can't find your answer? <a href="{{ route('contact') }}">Send the team a message</a>.</p>
    </div>
    <div class="faq maxw-m">
        @forelse ($faqs as $faq)
            <details @if ($loop->first) open @endif>
                <summary>{{ $faq->question }}</summary>
                <p class="answer">{{ $faq->answer }}</p>
            </details>
        @empty
            <p class="empty">No questions have been published yet.</p>
        @endforelse
    </div>
</div>
@endsection
