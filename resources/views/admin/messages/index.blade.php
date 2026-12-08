@extends('layouts.app')
@section('title', 'Contact Messages')

@section('content')
<div class="page-head">
    <div>
        <p class="profile-eyebrow">Owner / Public Site Inbox</p>
        <h1>Contact Messages</h1>
        <p>Read and triage messages submitted through the public Project C.O.R.A. site.</p>
    </div>
</div>

<div class="inbox-grid">
    {{-- Left Column: Inbox List Card --}}
    <div class="inbox-card">
        <div class="inbox-card-head">
            <div>
                <h2>Inbox</h2>
                <p class="muted">{{ $totalCount }} contact {{ \Illuminate\Support\Str::plural('message', $totalCount) }}</p>
            </div>
            <span class="chip {{ $newCount > 0 ? 'chip-warn' : 'chip-ok' }}">{{ $newCount }} new</span>
        </div>

        <div class="inbox-controls">
            <div class="inbox-filter-pills" role="tablist" aria-label="Filter messages">
                <button type="button" class="inbox-filter-pill is-active" data-inbox-filter="all" aria-selected="true">All</button>
                <button type="button" class="inbox-filter-pill" data-inbox-filter="new" aria-selected="false">New</button>
                <button type="button" class="inbox-filter-pill" data-inbox-filter="replied" aria-selected="false">Replied</button>
            </div>
            <label class="visually-hidden" for="inbox-search">Search messages</label>
            <input id="inbox-search" type="search" class="inbox-search-input" placeholder="Search name, email, or subject..." data-inbox-search>
        </div>

        <div class="inbox-list">
            @forelse ($messages as $m)
                @php
                    $categoryLabel = \App\Models\ContactMessage::TYPES[$m->type] ?? ucfirst($m->type ?: 'General');
                    $statusClass = $m->status === 'new' ? 'chip-warn' : ($m->status === 'replied' ? 'chip-ok' : 'chip-mute');
                    $receivedLocal = $m->created_at?->copy()->timezone('Asia/Manila');
                    $payload = [
                        'id' => $m->id,
                        'name' => $m->name,
                        'email' => $m->email,
                        'subject' => $m->subject,
                        'message' => $m->message,
                        'category' => $categoryLabel,
                        'status' => $m->status,
                        'status_label' => ucfirst($m->status),
                        'status_class' => $statusClass,
                        'received_at' => $receivedLocal ? 'UTC+08 · '.$receivedLocal->format('d M Y, H:i') : '–',
                        'update_url' => route('admin.messages.update', $m),
                    ];
                @endphp
                <button type="button"
                        class="inbox-row @if ($selectedMessage && $selectedMessage->id === $m->id) is-active @endif"
                        data-status="{{ $m->status }}"
                        data-search-text="{{ strtolower($m->name.' '.$m->email.' '.$m->subject) }}"
                        data-inbox-item='@json($payload)'>
                    <div class="inbox-row-top">
                        <strong>{{ $m->name }}</strong>
                        <span class="chip {{ $statusClass }}">{{ ucfirst($m->status) }}</span>
                    </div>
                    <div class="inbox-row-subject">{{ \Illuminate\Support\Str::limit($m->subject, 65) }}</div>
                    <div class="small muted">{{ $m->email }}</div>
                    <div class="inbox-row-bottom">
                        <span class="chip chip-mute">{{ $categoryLabel }}</span>
                        <span class="small muted nowrap">{{ $receivedLocal?->format('d M Y · H:i') ?? '–' }}</span>
                    </div>
                </button>
            @empty
                <p class="empty inbox-empty">No contact messages yet.</p>
            @endforelse
            <p class="empty inbox-empty" data-inbox-no-match hidden>No messages match that filter.</p>
        </div>

        @if ($messages->hasPages())
            <div class="inbox-card-foot">
                {{ $messages->links() }}
            </div>
        @endif
    </div>

    {{-- Right Column: Message Reading Pane Card --}}
    <div class="inbox-card inbox-reader" data-inbox-reader>
        @if ($selectedMessage)
            @php
                $selCategory = \App\Models\ContactMessage::TYPES[$selectedMessage->type] ?? ucfirst($selectedMessage->type ?: 'General');
                $selStatusClass = $selectedMessage->status === 'new' ? 'chip-warn' : ($selectedMessage->status === 'replied' ? 'chip-ok' : 'chip-mute');
                $selReceived = $selectedMessage->created_at?->copy()->timezone('Asia/Manila');
                $replyHref = 'mailto:'.$selectedMessage->email
                    .'?subject='.rawurlencode('Re: '.$selectedMessage->subject)
                    .'&body='.rawurlencode("Hi {$selectedMessage->name},\n\nThank you for contacting Project C.O.R.A.\n\n");
            @endphp
            <div class="inbox-reader-body">
                <div class="inbox-reader-top">
                    <div class="cluster">
                        <span class="chip chip-mute" data-reader-category>{{ $selCategory }}</span>
                        <span class="chip {{ $selStatusClass }}" data-reader-status>{{ ucfirst($selectedMessage->status) }}</span>
                    </div>
                    <div class="inbox-nav-btns">
                        <button type="button" class="btn btn-sm" data-inbox-prev aria-label="Previous message">← Prev</button>
                        <button type="button" class="btn btn-sm" data-inbox-next aria-label="Next message">Next →</button>
                    </div>
                </div>

                <h2 class="inbox-reader-subject" data-reader-subject>{{ $selectedMessage->subject }}</h2>

                <div class="inbox-meta-banner">
                    <div>
                        <span class="inbox-meta-label">From</span>
                        <div class="inbox-meta-val inbox-from-row">
                            <span data-reader-name>{{ $selectedMessage->name }}</span>
                            <span aria-hidden="true">·</span>
                            <a href="mailto:{{ $selectedMessage->email }}" class="inbox-email-link" data-reader-email>{{ $selectedMessage->email }}</a>
                            <button type="button" class="inbox-copy-btn" data-reader-copy>Copy</button>
                        </div>
                    </div>
                    <div class="inbox-meta-right">
                        <span class="inbox-meta-label">Received</span>
                        <div class="inbox-meta-val nowrap" data-reader-received>{{ $selReceived ? 'UTC+08 · '.$selReceived->format('d M Y, H:i') : '–' }}</div>
                    </div>
                </div>

                <div class="inbox-reader-content" data-reader-body>{{ $selectedMessage->message }}</div>
            </div>

            <div class="inbox-reader-foot">
                <span class="small muted">Opens your email app to reply. Marking as Replied updates inbox status only.</span>
                <div class="cluster">
                    <a href="{{ $replyHref }}" class="btn btn-sm" data-reader-reply>Reply via Email</a>
                    <form method="post" action="{{ route('admin.messages.update', $selectedMessage) }}" data-reader-form>
                        @csrf @method('PATCH')
                        <input type="hidden" name="status" value="{{ $selectedMessage->status === 'replied' ? 'new' : 'replied' }}" data-reader-next-status>
                        <button type="submit" class="btn btn-sm {{ $selectedMessage->status === 'replied' ? '' : 'btn-primary' }}" data-reader-submit>
                            {{ $selectedMessage->status === 'replied' ? 'Mark as New' : 'Mark as Replied' }}
                        </button>
                    </form>
                </div>
            </div>
        @else
            <div class="inbox-reader-body">
                <p class="empty">Select a message from the inbox to read it.</p>
            </div>
        @endif
    </div>
</div>
@endsection
