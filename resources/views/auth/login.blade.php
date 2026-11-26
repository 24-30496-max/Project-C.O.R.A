@extends('layouts.site')
@section('title', 'Sign in')

@section('content')
<div class="narrow section">
    <h1>Sign in</h1>
    <form class="form-card mt-3" method="post" action="{{ route('login') }}" novalidate>
        @csrf
        @include('partials.field', ['name' => 'email', 'label' => 'Email address', 'type' => 'email', 'auto' => 'username', 'required' => true])
        @include('partials.field', ['name' => 'password', 'label' => 'Password', 'type' => 'password', 'auto' => 'current-password', 'required' => true])
        <div class="check mt-2"><input id="remember" type="checkbox" name="remember" value="1"><label for="remember">Keep me signed in on this device</label></div>
        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Sign in</button>
            <a href="{{ route('password.request') }}">Forgot your password?</a>
        </div>
    </form>
    <p class="mt-2">New here? <a href="{{ route('register') }}">Create an account</a>.</p>
</div>
@endsection
