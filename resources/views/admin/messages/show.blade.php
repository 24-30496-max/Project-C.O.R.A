@extends('layouts.app')
@section('title', 'Message')

@section('content')
<div class="page-head"><h1>{{ $message->subject }}</h1>
    <p>From <strong>{{ $message->name }}</strong> (<a href="mailto:{{ $message->email }}">{{ $message->email }}</a>) · {{ $message->created_at->format('M j, Y g:i a') }} · {{ \App\Models\ContactMessage::TYPES[$message->type] ?? $message->type }}
        <span class="chip @if ($message->status === 'new') chip-warn @elseif ($message->status === 'replied') chip-ok @else chip-mute @endif">{{ ucfirst($message->status) }}</span></p></div>

<article class="card maxw-m">
    <p class="pre-wrap">{{ $message->message }}</p>
</article>

<div class="cluster mt-2">
    <a class="btn btn-primary" href="mailto:{{ $message->email }}?subject={{ rawurlencode('Re: '.$message->subject) }}">Reply by email</a>
    <form method="post" action="{{ route('admin.messages.update', $message) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="replied"><button class="btn" type="submit">Mark as replied</button></form>
    <form method="post" action="{{ route('admin.messages.update', $message) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="new"><button class="btn" type="submit">Mark as new</button></form>
    <a href="{{ route('admin.messages') }}">Back to messages</a>
</div>
@endsection
