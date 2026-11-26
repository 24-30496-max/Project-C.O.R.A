@extends('layouts.app')
@section('title', 'Messages')

@section('content')
<div class="page-head"><h1>Messages</h1><p>Sent through the public contact form. New messages are listed first.</p></div>

<div class="table-wrap"><table class="data">
    <thead><tr><th>From</th><th>Subject</th><th>Type</th><th>Received</th><th>Status</th></tr></thead>
    <tbody>
    @forelse ($messages as $m)
        <tr>
            <td>{{ $m->name }}<div class="muted small">{{ $m->email }}</div></td>
            <td><a href="{{ route('admin.messages.show', $m) }}">{{ \Illuminate\Support\Str::limit($m->subject, 60) }}</a></td>
            <td>{{ \App\Models\ContactMessage::TYPES[$m->type] ?? $m->type }}</td>
            <td class="nowrap">{{ $m->created_at->diffForHumans() }}</td>
            <td><span class="chip @if ($m->status === 'new') chip-warn @elseif ($m->status === 'replied') chip-ok @else chip-mute @endif">{{ ucfirst($m->status) }}</span></td>
        </tr>
    @empty
        <tr><td colspan="5">No messages yet.</td></tr>
    @endforelse
    </tbody>
</table></div>
{{ $messages->links() }}
@endsection
