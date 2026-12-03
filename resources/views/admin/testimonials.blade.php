@extends('layouts.app')
@section('title', 'Testimonials')

@section('content')
<div class="page-head">
    <h1>Testimonials</h1>
    <p>Only publish real words from real people who agreed to share them. Cards marked "Sample" are placeholders and are labelled as such on the public site.</p>
</div>

<div class="stack maxw-m">
@forelse ($testimonials as $t)
    <article class="card">
        <p class="cluster">
            <strong>{{ $t->user_id === null ? ($t->author_name ?: $t->name) : $t->name }}</strong>
            @if ($t->user_id === null && $t->author_email)<span class="muted small">({{ $t->author_email }})</span>@endif
            @if ($t->author_role ?: $t->role_title)<span class="muted">{{ $t->author_role ?: $t->role_title }}</span>@endif
            <span class="chip @if ($t->status === 'pending') chip-warn @elseif ($t->status === 'rejected') chip-bad @else chip-ok @endif">{{ ucfirst($t->status) }}</span>
            @if ($t->is_sample)<span class="chip chip-sample">Sample</span>@endif
            @if (! $t->is_sample)<span class="chip @if ($t->consent_given) chip-ok @else chip-bad @endif">{{ $t->consent_given ? 'Permission given' : 'No permission recorded' }}</span>@endif
        </p>
        <p class="mt-1">{{ $t->body }}</p>
        <div class="cluster mt-2">
            @if ($t->status !== 'approved')
                <form method="post" action="{{ route('admin.testimonials.update', $t) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="approved"><button class="btn btn-sm btn-primary" type="submit">Approve</button></form>
            @endif
            @if ($t->status !== 'rejected')
                <form method="post" action="{{ route('admin.testimonials.update', $t) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="rejected"><button class="btn btn-sm" type="submit">Reject</button></form>
            @endif
            <form method="post" action="{{ route('admin.testimonials.destroy', $t) }}" data-confirm="Delete this testimonial?">@csrf @method('DELETE')<button class="btn btn-sm btn-danger" type="submit">Delete</button></form>
        </div>
    </article>
@empty
    <p class="empty">No testimonials yet.</p>
@endforelse
</div>

<form class="form-card maxw-m mt-4" method="post" action="{{ route('admin.testimonials.store') }}" novalidate>
    @csrf
    <h2>Add a real testimonial</h2>
    <p class="muted mt-1">For example, a quote you collected in person. Do not write quotes on someone's behalf.</p>
    <div class="mt-2">
        @include('partials.field', ['name' => 'name', 'label' => 'Name', 'required' => true, 'max' => 120])
        @include('partials.field', ['name' => 'role_title', 'label' => 'Role (optional)', 'max' => 120])
        <div class="field">
            <label for="t-body">Their words</label>
            <textarea id="t-body" name="body" rows="4" required minlength="20" maxlength="600" @error('body') aria-invalid="true" @enderror>{{ old('body') }}</textarea>
            @error('body')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div class="check mt-2"><input id="t-consent" type="checkbox" name="consent_given" value="1"><label for="t-consent">This person gave permission to publish their words and name.</label></div>
        @error('consent_given')<p class="error">{{ $message }}</p>@enderror
    </div>
    <div class="form-actions"><button class="btn btn-primary" type="submit">Publish testimonial</button></div>
</form>
@endsection
