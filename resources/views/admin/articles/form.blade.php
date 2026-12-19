@extends('layouts.app')
@section('title', $article->exists ? 'Edit article' : 'Write an article')

@section('content')
<div class="page-head">
    <h1>{{ $article->exists ? 'Edit article' : 'Write an article' }}</h1>
    <p>Use Markdown for the body: <code>## Heading</code>, <code>**bold**</code>, <code>- list item</code>, <code>[link text](https://example.org)</code>. Raw HTML is removed for safety.</p>
</div>
<form class="form-card maxw-m" method="post" action="{{ $article->exists ? route('admin.articles.update', $article) : route('admin.articles.store') }}" enctype="multipart/form-data" data-article-standalone-form novalidate>
    @csrf
    @if ($article->exists) @method('PUT') @endif
    <div class="cms-ai-draft-bar mb-2" data-cms-draft-bar>
        <div class="cms-ai-draft-controls">
            <input type="text" class="cms-ai-topic-input" placeholder="Optional topic (e.g., Irrigation & Soil Moisture)" maxlength="120" data-draft-topic aria-label="Optional field-note topic">
            <select class="cms-ai-range-select" data-draft-range aria-label="Log date range">
                <option value="24h">Last 24 hours</option>
                <option value="7d" selected>Last 7 days</option>
                <option value="14d">Last 14 days</option>
                <option value="30d">Last 30 days</option>
            </select>
            <button type="button"
                    class="btn btn-sm btn-primary"
                    data-draft-btn
                    data-draft-url="{{ route('dashboard.cms.draft-field-note') }}">
                Draft from Greenhouse Logs
            </button>
        </div>
        <p class="small muted cms-ai-draft-status" data-draft-status hidden></p>
    </div>
    @include('partials.field', ['name' => 'title', 'label' => 'Title', 'value' => old('title', $article->title), 'required' => true, 'max' => 200])
    @include('partials.field', ['name' => 'category', 'label' => 'Topic', 'value' => old('category', $article->category), 'required' => true, 'max' => 40, 'hint' => 'For example: SDG 2, Greenhouse farming, Irrigation, Sensors.'])
    <div class="field">
        <label for="summary">Summary</label>
        <textarea id="summary" name="summary" rows="2" maxlength="300" required @error('summary') aria-invalid="true" @enderror>{{ old('summary', $article->summary) }}</textarea>
        @error('summary')<p class="error">{{ $message }}</p>@enderror
    </div>
    <div class="field">
        <label for="body">Body</label>
        <textarea id="body" name="body" rows="16" required @error('body') aria-invalid="true" @enderror>{{ old('body', $article->body) }}</textarea>
        @error('body')<p class="error">{{ $message }}</p>@enderror
    </div>
    @include('partials.field', ['name' => 'reading_minutes', 'label' => 'Reading time (minutes)', 'type' => 'number', 'value' => old('reading_minutes', $article->reading_minutes), 'required' => true])
    <div class="field mt-2">
        <label for="cover_image">Cover photo</label>
        <input id="cover_image" type="file" name="cover_image" accept="image/jpeg,image/png,image/webp" @error('cover_image') aria-invalid="true" @enderror>
        <p class="hint">JPG, PNG, or WebP up to 5 MB. Uploading a new image replaces the current cover.</p>
        @error('cover_image')<p class="error">{{ $message }}</p>@enderror
    </div>
    <div class="field">
        <label for="cover_image_alt">Cover photo description</label>
        <input id="cover_image_alt" type="text" name="cover_image_alt" maxlength="255" value="{{ old('cover_image_alt', $article->cover_image_alt) }}" placeholder="Describe the photo for screen-reader users">
        @error('cover_image_alt')<p class="error">{{ $message }}</p>@enderror
    </div>
    @if ($article->cover_image_path)
        <img class="article-figure" src="{{ asset('storage/'.$article->cover_image_path) }}" alt="{{ $article->cover_image_alt }}" width="720" loading="lazy">
    @endif
    <input type="hidden" name="is_published" value="0">
    <div class="check mt-2"><input id="pub" type="checkbox" name="is_published" value="1" @checked(old('is_published', $article->is_published))><label for="pub">Published (visible on the public site)</label></div>
    <div class="form-actions"><button class="btn btn-primary" type="submit">Save article</button><a href="{{ route('admin.articles.index') }}">Cancel</a></div>
</form>
@endsection
