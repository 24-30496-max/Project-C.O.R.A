@extends('layouts.site')
@section('title', 'Create an account')

@section('content')
<div class="narrow section">
    <h1>Create an account</h1>
    <p class="lede mt-1">Comment on articles, send a testimonial and personalise your reading. Greenhouse dashboard access is approved separately by the owner.</p>
    <form class="form-card mt-3" method="post" action="{{ route('register') }}" novalidate>
        @csrf
        @include('partials.field', ['name' => 'name', 'label' => 'Full name', 'auto' => 'name', 'required' => true, 'max' => 120])
        @include('partials.field', ['name' => 'email', 'label' => 'Email address', 'type' => 'email', 'auto' => 'email', 'required' => true, 'max' => 255, 'hint' => 'We send a verification link here.'])
        @include('partials.field', ['name' => 'password', 'label' => 'Password', 'type' => 'password', 'auto' => 'new-password', 'required' => true, 'hint' => 'At least 8 characters, with letters and numbers.'])
        @include('partials.field', ['name' => 'password_confirmation', 'label' => 'Repeat password', 'type' => 'password', 'auto' => 'new-password', 'required' => true])
        <div class="check mt-2">
            <input id="terms" type="checkbox" name="terms" value="1" @checked(old('terms'))>
            <label for="terms">I understand that my name, email and activity on this site are stored to run the service. Passwords are stored only as one-way hashes.</label>
        </div>
        @error('terms')<p class="error">{{ $message }}</p>@enderror
        <div class="form-actions"><button class="btn btn-primary" type="submit">Create account</button></div>
    </form>
    <p class="mt-2">Already have an account? <a href="{{ route('login') }}">Sign in</a>.</p>
</div>
@endsection
