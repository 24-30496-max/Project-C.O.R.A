@extends('layouts.site')
@section('title', 'Reset your password')

@section('content')
<div class="narrow section">
    <h1>Reset your password</h1>
    <p class="lede mt-1">Enter your email address and we will send a link to choose a new password.</p>
    <form class="form-card mt-3" method="post" action="{{ route('password.email') }}" novalidate>
        @csrf
        @include('partials.field', ['name' => 'email', 'label' => 'Email address', 'type' => 'email', 'auto' => 'email', 'required' => true])
        <div class="form-actions"><button class="btn btn-primary" type="submit">Send reset link</button><a href="{{ route('login') }}">Back to sign in</a></div>
    </form>
</div>
@endsection
