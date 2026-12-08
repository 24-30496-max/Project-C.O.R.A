@extends('layouts.app')
@section('title', 'FAQ & Testimonials')

@section('content')
@php
    $pendingCount = $testimonials->where('status', 'pending')->count();
    $nextSortOrder = ($faqs->max('sort_order') ?? 0) + 1;
@endphp

<div class="page-head">
    <div>
        <p class="profile-eyebrow">Owner / Public Site Moderation</p>
        <h1>FAQ &amp; Testimonials</h1>
        <p>Maintain greenhouse help content and review community submissions before publishing.</p>
    </div>
</div>

{{-- Top Section: FAQ Manager Card --}}
<section id="faq-manager" class="mod-card" aria-labelledby="faq-manager-h">
    <div class="mod-card-head">
        <div>
            <h2 id="faq-manager-h">FAQ Manager</h2>
            <p class="muted">Set the order in which questions appear on the public site.</p>
        </div>
        <span class="chip">{{ $faqs->count() }} {{ \Illuminate\Support\Str::plural('question', $faqs->count()) }}</span>
    </div>

    <div class="mod-card-body">
        {{-- Inline Add a Question Box --}}
        <form class="mod-inline-box" method="post" action="{{ route('admin.faqs.store') }}">
            @csrf
            <div class="faq-add-grid">
                <div class="field">
                    <label for="faq-q-new">Question</label>
                    <input id="faq-q-new" type="text" name="question" value="{{ old('question') }}" placeholder="Enter a frequently asked question" required>
                </div>
                <div class="field">
                    <label for="faq-a-new">Answer</label>
                    <input id="faq-a-new" type="text" name="answer" value="{{ old('answer') }}" placeholder="Write an answer for site visitors" required>
                </div>
                <div class="field faq-sort-field">
                    <label for="faq-order-new">Sort Order</label>
                    <input id="faq-order-new" type="number" name="sort_order" min="0" max="999" value="{{ old('sort_order', $nextSortOrder) }}" required>
                </div>
            </div>
            <div class="mod-inline-foot">
                <div>
                    <input type="hidden" name="is_published" value="0">
                    <label class="cal-toggle article-publish-toggle" for="faq-pub-new">
                        <input id="faq-pub-new" class="cal-toggle-input" type="checkbox" name="is_published" value="1" @checked(old('is_published', true))>
                        <span class="cal-toggle-track" aria-hidden="true"></span>
                        <span class="cal-toggle-text">Published</span>
                    </label>
                </div>
                <button class="btn btn-primary btn-sm" type="submit">+ Add Question</button>
            </div>
        </form>

        {{-- Ordered FAQ Rows --}}
        <div class="faq-rows">
            @forelse ($faqs as $faq)
                <div class="faq-row">
                    <form id="faq-update-{{ $faq->id }}" class="faq-row-form" method="post" action="{{ route('admin.faqs.update', $faq) }}">
                        @csrf @method('PUT')
                        <div class="faq-row-order">
                            <span class="faq-order-badge" aria-hidden="true">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                            <input type="number" name="sort_order" min="0" max="999" value="{{ $faq->sort_order }}" aria-label="Sort order for {{ $faq->question }}" class="faq-order-input" required>
                        </div>
                        <div class="faq-row-fields">
                            <input type="text" name="question" value="{{ $faq->question }}" aria-label="Question" class="faq-q-input" required>
                            <input type="text" name="answer" value="{{ $faq->answer }}" aria-label="Answer" class="faq-a-input" required>
                        </div>
                        <div class="faq-row-controls">
                            <input type="hidden" name="is_published" value="0">
                            <label class="faq-status-label">
                                <input type="checkbox" name="is_published" value="1" @checked($faq->is_published)>
                                <span class="chip {{ $faq->is_published ? 'chip-ok' : 'chip-mute' }}">
                                    {{ $faq->is_published ? 'Published' : 'Draft' }}
                                </span>
                            </label>
                            <button class="btn btn-sm btn-primary" type="submit">Save</button>
                        </div>
                    </form>
                    <form class="faq-row-delete" method="post" action="{{ route('admin.faqs.destroy', $faq) }}" data-confirm="Delete this question?">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-danger" type="submit">Delete</button>
                    </form>
                </div>
            @empty
                <p class="empty">No FAQ questions yet. Add the first one above.</p>
            @endforelse
        </div>
    </div>
</section>

{{-- Bottom Section: Testimonials Moderation Card --}}
<section id="testimonials-moderation" class="mod-card mt-4" aria-labelledby="testimonials-mod-h">
    <div class="mod-card-head">
        <div>
            <h2 id="testimonials-mod-h">Testimonials Moderation</h2>
            <p class="muted">Publish only quotes with consent. Keep sample testimonials clearly labeled.</p>
        </div>
        <span class="chip {{ $pendingCount > 0 ? 'chip-warn' : 'chip-ok' }}">{{ $pendingCount }} pending review</span>
    </div>

    <div class="mod-card-body">
        <div class="testimonials-mod-grid">
            @forelse ($testimonials as $t)
                @php
                    $authorDisplay = $t->user_id === null ? ($t->author_name ?: $t->name) : $t->name;
                    $roleDisplay = $t->author_role ?: $t->role_title;
                    $emailDisplay = $t->user_id === null ? $t->author_email : null;
                    $subParts = array_filter([$emailDisplay, $roleDisplay]);
                @endphp
                <article class="testimonial-mod-card">
                    <div class="testimonial-mod-head">
                        <div>
                            <strong>{{ $authorDisplay }}</strong>
                            @if ($subParts)
                                <div class="small muted">{{ implode(' · ', $subParts) }}</div>
                            @endif
                        </div>
                        @if ($t->status === 'pending')
                            <span class="chip chip-warn">Pending</span>
                        @elseif ($t->is_sample)
                            <span class="chip chip-mute">Sample only</span>
                        @elseif ($t->status === 'approved')
                            <span class="chip chip-ok">Published</span>
                        @else
                            <span class="chip chip-bad">Rejected</span>
                        @endif
                    </div>

                    <blockquote class="testimonial-quote">“{{ $t->body }}”</blockquote>

                    <div class="testimonial-mod-foot">
                        <div class="cluster">
                            <span class="chip {{ $t->is_sample ? 'chip-sample' : 'chip-mute' }}">
                                {{ $t->is_sample ? 'Sample' : 'Real' }}
                            </span>
                            @unless ($t->is_sample)
                                <span class="chip {{ $t->consent_given ? 'chip-ok' : 'chip-bad' }}">
                                    {{ $t->consent_given ? 'Consent given' : 'No consent on file' }}
                                </span>
                            @endunless
                        </div>
                        <div class="testimonial-mod-actions">
                            @if ($t->status !== 'approved')
                                <form method="post" action="{{ route('admin.testimonials.update', $t) }}">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status" value="approved">
                                    <button class="btn btn-sm btn-primary" type="submit">Approve</button>
                                </form>
                            @endif
                            @if ($t->status !== 'rejected')
                                <form method="post" action="{{ route('admin.testimonials.update', $t) }}">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status" value="rejected">
                                    <button class="btn btn-sm" type="submit">Reject</button>
                                </form>
                            @endif
                            <form method="post" action="{{ route('admin.testimonials.destroy', $t) }}" data-confirm="Delete this testimonial?">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-danger" type="submit">Delete</button>
                            </form>
                        </div>
                    </div>
                </article>
            @empty
                <p class="empty">No testimonials yet.</p>
            @endforelse
        </div>

        {{-- Inline Add a Real Testimonial Box --}}
        <form class="mod-inline-box mt-4" method="post" action="{{ route('admin.testimonials.store') }}" novalidate>
            @csrf
            <h3 class="mod-inline-title">Add a real testimonial</h3>
            <div class="testimonial-add-grid">
                <div class="field">
                    <label for="t-name">Author Name</label>
                    <input id="t-name" type="text" name="name" maxlength="120" value="{{ old('name') }}" required @error('name') aria-invalid="true" @enderror>
                    @error('name')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div class="field">
                    <label for="t-email">Email</label>
                    <input id="t-email" type="email" name="author_email" maxlength="190" value="{{ old('author_email') }}" placeholder="optional@example.com" @error('author_email') aria-invalid="true" @enderror>
                    @error('author_email')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div class="field">
                    <label for="t-role">Role Title</label>
                    <input id="t-role" type="text" name="role_title" maxlength="120" value="{{ old('role_title') }}" placeholder="e.g. Farm manager" @error('role_title') aria-invalid="true" @enderror>
                    @error('role_title')<p class="error">{{ $message }}</p>@enderror
                </div>
            </div>
            <div class="field mt-2">
                <label for="t-body">Quote</label>
                <input id="t-body" type="text" name="body" minlength="20" maxlength="600" value="{{ old('body') }}" placeholder="Enter the testimonial as provided by the author." required @error('body') aria-invalid="true" @enderror>
                @error('body')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div class="mod-inline-foot">
                <div>
                    <div class="check">
                        <input id="t-consent" type="checkbox" name="consent_given" value="1" @checked(old('consent_given'))>
                        <label for="t-consent">Author consent confirmed</label>
                    </div>
                    @error('consent_given')<p class="error">{{ $message }}</p>@enderror
                </div>
                <button class="btn btn-primary btn-sm" type="submit">+ Add Real Testimonial</button>
            </div>
        </form>
    </div>
</section>
@endsection
