@extends('layouts.site')
@section('title', 'Choose a new password')

@section('content')
<div class="narrow section">
    <h1>Choose a new password</h1>
    <form class="form-card mt-3" method="post" action="{{ route('password.update') }}" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        @include('partials.field', ['name' => 'email', 'label' => 'Email address', 'type' => 'email', 'value' => old('email', $email), 'auto' => 'email', 'required' => true])
        @include('partials.field', ['name' => 'password', 'label' => 'New password', 'type' => 'password', 'auto' => 'new-password', 'required' => true, 'hint' => 'At least 8 characters, with letters and numbers.'])
        @include('partials.field', ['name' => 'password_confirmation', 'label' => 'Repeat new password', 'type' => 'password', 'auto' => 'new-password', 'required' => true])
        <div class="form-actions"><button class="btn btn-primary" type="submit">Change password</button></div>
    </form>
</div>
@endsection
