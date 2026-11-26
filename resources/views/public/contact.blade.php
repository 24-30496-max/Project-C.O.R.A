@extends('layouts.site')
@section('title', 'Contact')
@section('description', 'Send the Project C.O.R.A. team a question, feedback or a problem report.')

@section('content')
<div class="container section grid grid-2">
    <div>
        <div class="page-head">
            <h1>Contact the team</h1>
            <p class="lede">Ask a question, share feedback or report a problem. We read every message and reply by email.</p>
        </div>
        <p class="muted maxw-s">This is a student project, so there is no public phone number or street address. The form is the best way to reach us.</p>
        <p class="mt-2 maxw-s">Looking for quick answers? Try the <a href="{{ route('faq') }}">FAQ</a> first.</p>
    </div>
    <form class="form-card" method="post" action="{{ route('contact.store') }}" novalidate>
        @csrf
        @include('partials.field', ['name' => 'name', 'label' => 'Your name', 'value' => old('name', auth()->user()?->name), 'auto' => 'name', 'required' => true, 'max' => 120])
        @include('partials.field', ['name' => 'email', 'label' => 'Email address', 'type' => 'email', 'value' => old('email', auth()->user()?->email), 'auto' => 'email', 'required' => true, 'max' => 255, 'hint' => 'Only used to reply to you.'])
        <div class="field">
            <label for="type">What is this about?</label>
            <select id="type" name="type">
                @foreach ($types as $value => $label)
                    <option value="{{ $value }}" @selected(old('type', 'question') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            @error('type')<p class="error">{{ $message }}</p>@enderror
        </div>
        @include('partials.field', ['name' => 'subject', 'label' => 'Subject', 'required' => true, 'max' => 160])
        <div class="field">
            <label for="message">Message</label>
            <textarea id="message" name="message" rows="6" maxlength="3000" required @error('message') aria-invalid="true" aria-describedby="message-err" @enderror>{{ old('message') }}</textarea>
            @error('message')<p class="error" id="message-err">{{ $message }}</p>@enderror
        </div>
        <div class="hp" aria-hidden="true">
            <label for="website">Leave this field empty</label>
            <input id="website" type="text" name="website" tabindex="-1" autocomplete="off">
        </div>
        <div class="form-actions"><button class="btn btn-primary" type="submit">Send message</button></div>
    </form>
</div>
@endsection
