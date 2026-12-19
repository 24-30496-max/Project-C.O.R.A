@extends('layouts.site')
@section('title', 'Verify your email')

@section('content')
<div class="narrow section">
    <h1>Check your email</h1>
    <p class="lede mt-1">We sent a verification link to <strong>{{ auth()->user()->email }}</strong>. Open it to unlock comments, likes, testimonials and the dashboard.</p>
    <p class="muted mt-2">If you don't see the message in your inbox within a few minutes, check your spam folder or request another link below.</p>
    <div class="form-actions">
        <form method="post" action="{{ route('verification.send') }}">@csrf <button class="btn btn-primary" type="submit">Send the link again</button></form>
        <form method="post" action="{{ route('logout') }}">@csrf <button class="btn" type="submit">Sign out</button></form>
    </div>
</div>
@endsection
