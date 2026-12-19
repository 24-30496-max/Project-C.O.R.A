@extends('layouts.app')
@section('title', 'Articles CMS')

@section('content')
@php
    $editingArticle = $editing ?? new \App\Models\Article(['is_published' => true, 'reading_minutes' => 3]);
    $isEditMode = $editingArticle->exists;
    $publishedCount = $articles->where('is_published', true)->count();
    $selectedCategory = old('category', $editingArticle->category ?? ($categories->first() ?? 'Growing Guides'));
@endphp

<div class="page-head">
    <div>
        <p class="profile-eyebrow">Owner / Public Site Content</p>
        <h1>Articles CMS</h1>
        <p>Manage growing guides, project updates, and articles for the public site.</p>
    </div>
</div>

<div class="articles-cms-grid">
    {{-- Left Column: Articles List Card --}}
    <div class="articles-cms-card">
        <div class="articles-cms-card-head">
            <div>
                <h2>Articles</h2>
                <p class="muted">{{ $articles->count() }} {{ \Illuminate\Support\Str::plural('article', $articles->count()) }} · {{ $publishedCount }} published</p>
            </div>
            <button type="button" class="btn btn-sm btn-primary" data-article-new>+ New Article</button>
        </div>

        <div class="articles-cms-table-wrap">
            <table class="data articles-cms-table">
                <thead>
                    <tr>
                        <th>Title / Category</th>
                        <th>Status</th>
                        <th>Published At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($articles as $a)
                    @php
                        $thumbUrl = $a->cover_image_path
                            ? asset('storage/'.$a->cover_image_path)
                            : ($a->image ? asset($a->image) : null);
                        $articlePayload = [
                            'slug' => $a->slug,
                            'title' => $a->title,
                            'category' => $a->category,
                            'summary' => $a->summary,
                            'body' => $a->body,
                            'reading_minutes' => $a->reading_minutes ?? 3,
                            'is_published' => (bool) $a->is_published,
                            'published_label' => $a->is_published && $a->published_at ? $a->published_at->format('d M Y') : 'Draft (not published)',
                            'body_html' => $a->bodyHtml(),
                            'cover_url' => $thumbUrl,
                            'cover_name' => $a->cover_image_path ? basename($a->cover_image_path) : ($a->image ? basename($a->image) : ''),
                            'cover_alt' => $a->cover_image_alt ?? '',
                            'update_url' => route('admin.articles.update', $a),
                        ];
                    @endphp
                    <tr data-article-row="{{ $a->slug }}" @if ($isEditMode && $editingArticle->slug === $a->slug) class="is-editing" @endif>
                        <td>
                            <div class="article-row-title">
                                @if ($thumbUrl)
                                    <img class="article-thumb" src="{{ $thumbUrl }}" alt="" loading="lazy">
                                @else
                                    <span class="article-thumb article-thumb-empty" aria-hidden="true"></span>
                                @endif
                                <div class="article-row-text">
                                    <strong>{{ $a->title }}</strong>
                                    <div class="small muted">{{ $a->category }}</div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="chip @if ($a->is_published) chip-ok @else chip-mute @endif">
                                {{ $a->is_published ? 'Published' : 'Draft' }}
                            </span>
                        </td>
                        <td class="nowrap">
                            {{ $a->is_published && $a->published_at ? $a->published_at->format('d M Y') : '—' }}
                        </td>
                        <td class="nowrap">
                            <div class="article-row-actions">
                                <button type="button" class="btn btn-sm" data-article-preview='@json($articlePayload)'>Preview</button>
                                <button type="button" class="btn btn-sm" data-article-edit='@json($articlePayload)'>Edit</button>
                                <form class="inline" method="post" action="{{ route('admin.articles.destroy', $a) }}" data-confirm="Delete this article and its comments? This cannot be undone.">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-danger" type="submit">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4">No articles yet. Click <strong>+ New Article</strong> to write the first one.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="articles-cms-card-foot">
            <span class="small muted">Drafts are private until published.</span>
            {{ $articles->links() }}
        </div>
    </div>

    {{-- Right Column: Article Editor Card --}}
    <div class="articles-cms-card articles-editor-card">
        <div class="articles-cms-card-head">
            <div>
                <h2>Article Editor</h2>
                <p class="muted" data-editor-subtitle>{{ $isEditMode ? 'Edit selected article' : 'Create a new public article' }}</p>
            </div>
            <span class="chip {{ old('is_published', $editingArticle->is_published) ? 'chip-ok' : 'chip-mute' }}" data-editor-status-pill>
                {{ old('is_published', $editingArticle->is_published) ? 'Published' : 'Draft' }}
            </span>
        </div>

        <div class="cms-ai-draft-bar" data-cms-draft-bar>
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

        <form class="articles-editor-form"
              method="post"
              action="{{ $isEditMode ? route('admin.articles.update', $editingArticle) : route('admin.articles.store') }}"
              data-store-url="{{ route('admin.articles.store') }}"
              enctype="multipart/form-data"
              data-article-editor-form
              novalidate>
            @csrf
            <input type="hidden" name="_method" value="PUT" data-editor-method @unless ($isEditMode) disabled @endunless>

            <div class="field">
                <label for="editor-title">Title</label>
                <input id="editor-title" type="text" name="title" maxlength="200" value="{{ old('title', $editingArticle->title) }}" required @error('title') aria-invalid="true" @enderror>
                @error('title')<p class="error">{{ $message }}</p>@enderror
            </div>

            <div class="profile-fields-2 mt-2">
                <div class="field">
                    <label for="editor-category">Category</label>
                    <select id="editor-category" name="category" required>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat }}" @selected($selectedCategory === $cat)>{{ $cat }}</option>
                        @endforeach
                        @if ($selectedCategory && ! $categories->contains($selectedCategory))
                            <option value="{{ $selectedCategory }}" selected>{{ $selectedCategory }}</option>
                        @endif
                    </select>
                    @error('category')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div class="field">
                    <label for="editor-reading-minutes">Reading minutes</label>
                    <input id="editor-reading-minutes" type="number" name="reading_minutes" min="1" max="60" value="{{ old('reading_minutes', $editingArticle->reading_minutes ?? 3) }}" required @error('reading_minutes') aria-invalid="true" @enderror>
                    @error('reading_minutes')<p class="error">{{ $message }}</p>@enderror
                </div>
            </div>

            @php
                $currentCoverUrl = $editingArticle->cover_image_path
                    ? asset('storage/'.$editingArticle->cover_image_path)
                    : ($editingArticle->image ? asset($editingArticle->image) : null);
                $currentCoverName = $editingArticle->cover_image_path
                    ? basename($editingArticle->cover_image_path)
                    : ($editingArticle->image ? basename($editingArticle->image) : '');
            @endphp
            <div class="field mt-2">
                <label for="editor-cover-image">Cover Photo</label>
                <input type="hidden" name="remove_cover_image" value="0" data-remove-cover-input>
                <div class="cover-preview-box" data-cover-preview-box @unless ($currentCoverUrl) hidden @endunless>
                    <img class="cover-preview-thumb" src="{{ $currentCoverUrl ?? '' }}" alt="" data-cover-preview-img>
                    <div class="cover-preview-meta">
                        <strong data-cover-filename>{{ $currentCoverName }}</strong>
                        <span class="small muted">JPG, PNG, or WebP up to 5 MB</span>
                    </div>
                    <div class="cover-preview-actions">
                        <button type="button" class="btn btn-sm" data-cover-replace>Replace Photo</button>
                        <button type="button" class="btn btn-sm btn-danger" data-cover-remove>Remove</button>
                    </div>
                </div>
                <div class="cover-upload-box" data-cover-upload-box @if ($currentCoverUrl) hidden @endif>
                    <input id="editor-cover-image" type="file" name="cover_image" accept="image/jpeg,image/png,image/webp" data-cover-file-input @error('cover_image') aria-invalid="true" @enderror>
                    <p class="hint">JPG, PNG, or WebP up to 5 MB.</p>
                </div>
                @error('cover_image')<p class="error">{{ $message }}</p>@enderror
            </div>

            <div class="field mt-2">
                <label for="editor-cover-alt">Image Caption / Alt Text</label>
                <input id="editor-cover-alt" type="text" name="cover_image_alt" maxlength="255" value="{{ old('cover_image_alt', $editingArticle->cover_image_alt) }}" placeholder="Describe the photo for screen-reader users">
                @error('cover_image_alt')<p class="error">{{ $message }}</p>@enderror
            </div>

            <div class="field mt-2">
                <label for="editor-summary">Summary</label>
                <textarea id="editor-summary" name="summary" rows="2" maxlength="300" required @error('summary') aria-invalid="true" @enderror>{{ old('summary', $editingArticle->summary) }}</textarea>
                @error('summary')<p class="error">{{ $message }}</p>@enderror
            </div>

            <div class="field mt-2">
                <label for="editor-body">Body</label>
                <div class="md-editor">
                    <div class="md-toolbar" role="toolbar" aria-label="Formatting">
                        <button type="button" class="md-tool" data-md-action="paragraph">Paragraph</button>
                        <button type="button" class="md-tool" data-md-action="bold"><strong>B</strong></button>
                        <button type="button" class="md-tool" data-md-action="italic"><em>I</em></button>
                        <button type="button" class="md-tool" data-md-action="ul">• List</button>
                        <button type="button" class="md-tool" data-md-action="ol">1. List</button>
                        <button type="button" class="md-tool" data-md-action="link">Link</button>
                    </div>
                    <textarea id="editor-body" name="body" rows="10" required @error('body') aria-invalid="true" @enderror>{{ old('body', $editingArticle->body) }}</textarea>
                </div>
                @error('body')<p class="error">{{ $message }}</p>@enderror
            </div>

            <div class="article-visibility-row mt-2">
                <input type="hidden" name="is_published" value="0">
                <label class="cal-toggle article-publish-toggle" for="editor-is-published">
                    <input id="editor-is-published" class="cal-toggle-input" type="checkbox" name="is_published" value="1" data-editor-publish-toggle @checked(old('is_published', $editingArticle->is_published))>
                    <span class="cal-toggle-track" aria-hidden="true"></span>
                    <span class="cal-toggle-text">Published on public site</span>
                </label>
            </div>

            <div class="article-editor-actions">
                <button type="button" class="btn" data-article-cancel>Cancel</button>
                <button type="submit" class="btn btn-primary">Save Article</button>
            </div>
        </form>
    </div>
</div>

<dialog id="article-preview-dialog" class="article-preview-dialog" aria-labelledby="preview-article-title">
    <div class="article-preview-shell">
        <div class="article-preview-head">
            <div class="cluster">
                <span class="chip" data-preview-category></span>
                <span class="chip" data-preview-status></span>
                <span class="small muted" data-preview-meta></span>
            </div>
            <button type="button" class="flash-close" data-preview-close aria-label="Close preview">&times;</button>
        </div>
        <div class="article-preview-scroll">
            <h2 id="preview-article-title" data-preview-title></h2>
            <p class="article-preview-summary" data-preview-summary></p>
            <figure class="article-preview-figure" data-preview-figure hidden>
                <img src="" alt="" data-preview-img>
                <figcaption class="small muted" data-preview-alt hidden></figcaption>
            </figure>
            <div class="article-preview-body" data-preview-body></div>
        </div>
        <div class="article-preview-foot">
            <button type="button" class="btn" data-preview-close>Close Preview</button>
        </div>
    </div>
</dialog>
@endsection
