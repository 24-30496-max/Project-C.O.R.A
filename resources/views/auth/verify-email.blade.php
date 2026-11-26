@extends('layouts.site')
@section('title', 'Verify your email')

@section('content')
<div class="narrow section">
    <h1>Check your email</h1>
    <p class="lede mt-1">We sent a verification link to <strong>{{ auth()->user()->email }}</strong>. Open it to unlock comments, likes, testimonials and the dashboard.</p>
    <p class="muted mt-2">In the classroom demo, mail is written to the log file at <code>storage/logs/laravel.log</code> instead of being sent.</p>
    <div class="form-actions">
        <form method="post" action="{{ route('verification.send') }}">@csrf <button class="btn btn-primary" type="submit">Send the link again</button></form>
        <form method="post" action="{{ route('logout') }}">@csrf <button class="btn" type="submit">Sign out</button></form>
    </div>
</div>
@endsection
