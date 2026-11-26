@extends('layouts.app')
@section('title', 'Error log')

@section('content')
<div class="page-head"><h1>Error log</h1><p>Unexpected server errors. Visitors see a friendly message; the details are kept here for the team.</p></div>

<div class="table-wrap"><table class="data">
    <thead><tr><th>When</th><th>Error</th><th>Where</th><th>Page</th></tr></thead>
    <tbody>
    @forelse ($errorLogs as $e)
        <tr>
            <td class="nowrap">{{ $e->created_at->format('M j, g:i a') }}</td>
            <td><strong>{{ class_basename($e->exception) }}</strong><div class="small muted">{{ \Illuminate\Support\Str::limit($e->message, 160) }}</div></td>
            <td class="small">{{ $e->file }}:{{ $e->line }}</td>
            <td class="small">{{ $e->method }} /{{ ltrim((string) $e->url, '/') }}</td>
        </tr>
    @empty
        <tr><td colspan="4">No errors recorded. That is the goal.</td></tr>
    @endforelse
    </tbody>
</table></div>
{{ $errorLogs->links() }}
@endsection
