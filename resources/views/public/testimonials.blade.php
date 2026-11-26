@extends('layouts.site')
@section('title', 'Testimonials')
@section('description', 'What people who use the smart greenhouse say about it.')

@section('content')
<div class="container section">
    <div class="page-head">
        <h1>Testimonials</h1>
        <p class="lede">Words from people who have used the greenhouse. Every quote is published with the speaker's permission. Cards marked "Sample" are placeholders, not real people.</p>
    </div>

    <div class="grid grid-2">
        @forelse ($testimonials as $t)
            @include('public.testimonial-card', ['t' => $t])
        @empty
            <p class="empty">No testimonials have been published yet.</p>
        @endforelse
    </div>

    <section class="mt-4 maxw-m" aria-labelledby="share-h">
        <h2 id="share-h">Share your experience</h2>
        @auth
            @if (auth()->user()->hasVerifiedEmail())
                <form class="form-card mt-2" method="post" action="{{ route('testimonials.store') }}" novalidate>
                    @csrf
                    @include('partials.field', ['name' => 'name', 'label' => 'Name to show', 'value' => old('name', auth()->user()->name), 'required' => true, 'max' => 120])
                    @include('partials.field', ['name' => 'role_title', 'label' => 'Your role (optional)', 'hint' => 'For example: farm staff, student, grower.', 'max' => 120])
                    <div class="field">
                        <label for="body">Your words</label>
                        <textarea id="body" name="body" rows="4" minlength="20" maxlength="600" required @error('body') aria-invalid="true" @enderror>{{ old('body') }}</textarea>
                        @error('body')<p class="error">{{ $message }}</p>@enderror
                    </div>
                    <div class="check mt-2">
                        <input id="consent" type="checkbox" name="consent_given" value="1" @checked(old('consent_given'))>
                        <label for="consent">I agree to have these words and the name above shown on this website.</label>
                    </div>
                    @error('consent_given')<p class="error">{{ $message }}</p>@enderror
                    <div class="form-actions"><button class="btn btn-primary" type="submit">Send for review</button></div>
                </form>
            @else
                <p class="flash mt-2"><a href="{{ route('verification.notice') }}">Verify your email address</a> to send a testimonial.</p>
            @endif
        @else
            <p class="flash mt-2"><a href="{{ route('login') }}">Sign in</a> or <a href="{{ route('register') }}">create an account</a> to send a testimonial. An Owner/Admin reviews each one before it appears.</p>
        @endauth
    </section>
</div>
@endsection
