@extends('layouts.app')
@section('title', 'Message')

@section('content')
<div class="page-head"><h1>{{ $message->subject }}</h1>
    <p>From <strong>{{ $message->name }}</strong> (<a href="mailto:{{ $message->email }}">{{ $message->email }}</a>) · {{ $message->created_at->format('M j, Y g:i a') }} · {{ \App\Models\ContactMessage::TYPES[$message->type] ?? $message->type }}
        <span class="chip @if ($message->status === 'new') chip-warn @elseif ($message->status === 'replied') chip-ok @else chip-mute @endif">{{ ucfirst($message->status) }}</span>
        @if (isset($quickTriage))
            <span class="chip {{ $quickTriage['priority'] === 'urgent' ? 'chip-bad' : ($quickTriage['priority'] === 'high' ? 'chip-warn' : 'chip-mute') }}" data-triage-category>{{ $quickTriage['category'] }}</span>
            <span class="chip chip-mute" data-triage-priority>Priority: {{ ucfirst($quickTriage['priority']) }}</span>
        @endif
    </p></div>

<article class="card maxw-m">
    <p class="pre-wrap">{{ $message->message }}</p>
</article>

<section class="card maxw-m mt-2" data-triage-panel>
    <div class="inbox-triage-head">
        <div>
            <h2>AI Triage &amp; Reply Draft</h2>
            <p class="small muted" data-triage-status>Generate a category classification and tailored reply draft.</p>
        </div>
        <button type="button"
                class="btn btn-sm btn-primary"
                data-inbox-triage-btn
                data-triage-url="{{ route('dashboard.inbox.triage', $message) }}">
            Triage &amp; Draft Reply
        </button>
    </div>
    <div class="field mt-1">
        <label for="show-triage-draft" class="visually-hidden">Reply draft</label>
        <textarea id="show-triage-draft" rows="5" class="inbox-triage-textarea" placeholder="Click Triage &amp; Draft Reply to generate an editable response..." data-triage-draft></textarea>
    </div>
    <div class="cluster mt-1">
        <button type="button" class="btn btn-sm" data-triage-copy disabled>Copy Draft</button>
        <a href="mailto:{{ $message->email }}?subject={{ rawurlencode('Re: '.$message->subject) }}" class="btn btn-sm" data-triage-mailto data-email="{{ $message->email }}" data-subject="{{ $message->subject }}">Open Draft in Email App</a>
    </div>
</section>

<div class="cluster mt-2">
    <a class="btn btn-primary" href="mailto:{{ $message->email }}?subject={{ rawurlencode('Re: '.$message->subject) }}">Reply by email</a>
    <form method="post" action="{{ route('admin.messages.update', $message) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="replied"><button class="btn" type="submit">Mark as replied</button></form>
    <form method="post" action="{{ route('admin.messages.update', $message) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="new"><button class="btn" type="submit">Mark as new</button></form>
    <a href="{{ route('admin.messages') }}">Back to messages</a>
</div>
@endsection
