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
        <p class="muted mt-1">No account is needed to share feedback. An Owner/Admin reviews every submission before it appears on the site.</p>
        @if (session('status'))
            <p class="flash mt-2" role="status">{{ session('status') }}</p>
        @endif
        <form class="form-card mt-2" method="post" action="{{ route('testimonials.store') }}" novalidate>
            @csrf
            @include('partials.field', ['name' => 'author_name', 'label' => 'Name', 'value' => old('author_name', auth()->user()?->name), 'required' => true, 'max' => 100])
            @include('partials.field', ['name' => 'author_email', 'label' => 'Email', 'type' => 'email', 'value' => old('author_email', auth()->user()?->email), 'required' => true, 'max' => 150, 'hint' => 'Used only for Owner review; never shown publicly.'])
            @include('partials.field', ['name' => 'author_role', 'label' => 'Role / Title (optional)', 'hint' => 'For example: Visitor, farm staff, student, grower.', 'max' => 60])
            <div class="field">
                <label for="quote">Experience</label>
                <textarea id="quote" name="quote" rows="4" minlength="10" maxlength="500" required @error('quote') aria-invalid="true" @enderror>{{ old('quote') }}</textarea>
                @error('quote')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div class="form-actions"><button class="btn btn-primary" type="submit">Send for review</button></div>
        </form>
    </section>
</div>
@endsection
