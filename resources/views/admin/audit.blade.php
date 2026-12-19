@extends('layouts.app')
@section('title', 'Audit trail')

@section('content')
<div class="page-head"><h1>Audit trail</h1><p>Who did what, and when. Equipment overrides, sign-ins, setting changes and content edits are recorded here.</p></div>

<nav class="filters" aria-label="Filter by type">
    <a href="{{ route('admin.audit') }}" @if ($prefix === '') aria-current="true" @endif>All</a>
    @foreach ($groups as $g)
        <a href="{{ route('admin.audit', ['action' => $g]) }}" @if ($prefix === $g) aria-current="true" @endif>{{ ucfirst($g) }}</a>
    @endforeach
</nav>

<div class="table-wrap"><table class="data">
    <thead><tr><th>When</th><th>Who</th><th>What happened</th><th>Type</th></tr></thead>
    <tbody>
    @forelse ($logs as $log)
        <tr>
            <td class="nowrap">{{ $log->created_at?->timezone('Asia/Manila')->format('M j, g:i:s a') ?? '—' }}</td>
            <td>{{ $log->user?->name ?? 'Visitor or system' }}</td>
            <td>{{ $log->description }}</td>
            <td><span class="chip chip-mute">{{ $log->action }}</span></td>
        </tr>
    @empty
        <tr><td colspan="4">Nothing recorded for this filter yet.</td></tr>
    @endforelse
    </tbody>
</table></div>
{{ $logs->links() }}
@endsection
