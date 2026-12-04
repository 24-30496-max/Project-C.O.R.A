@extends('layouts.app')
@section('title', $article->exists ? 'Edit article' : 'Write an article')

@section('content')
<div class="page-head">
    <h1>{{ $article->exists ? 'Edit article' : 'Write an article' }}</h1>
    <p>Use Markdown for the body: <code>## Heading</code>, <code>**bold**</code>, <code>- list item</code>, <code>[link text](https://example.org)</code>. Raw HTML is removed for safety.</p>
</div>
<form class="form-card maxw-m" method="post" action="{{ $article->exists ? route('admin.articles.update', $article) : route('admin.articles.store') }}" enctype="multipart/form-data" novalidate>
    @csrf
    @if ($article->exists) @method('PUT') @endif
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
